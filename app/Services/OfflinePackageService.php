<?php

namespace App\Services;

use App\Models\Attempt;
use App\Models\Exam;
use App\Models\ExamPackage;
use App\Models\OfflineAnswer;
use App\Models\QuestionAttempt;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Sinkronisasi soal offline (v5 §3.6).
 *
 * Paket terenkripsi AES-256-CBC berisi soal TANPA kunci. Kunci enkripsi
 * diturunkan dari token paket + sidik perangkat (SHA-256) sehingga
 * klien (web/Flutter) dapat membuka paketnya sendiri, tetapi paket
 * tidak dapat dibuka di perangkat lain. Server adalah sumber kebenaran
 * akhir: waktu dan integritas diverifikasi saat jawaban disinkronkan.
 */
class OfflinePackageService
{
    public function __construct(
        protected ExamEngineService $engine,
        protected ScoringService $scoring,
    ) {
    }

    /**
     * Buat (atau perbarui) paket offline untuk siswa + ujian ini.
     * Mengembalikan token, data terenkripsi, dan hash paket.
     *
     * @return array{token: string, package_data: string, package_hash: string, downloaded_at: string, fingerprint: string}
     */
    public function buildPackage(Exam $exam, User $user, string $fingerprint): array
    {
        $token = Str::random(32);
        $content = $this->buildContent($exam, $user);
        $plaintext = json_encode($content, JSON_UNESCAPED_UNICODE);
        $packageHash = hash('sha256', $plaintext);
        $packageData = $this->encrypt($plaintext, $token, $fingerprint);

        ExamPackage::updateOrCreate(
            ['exam_id' => $exam->id, 'user_id' => $user->id, 'token' => $token],
            [
                'device_fingerprint' => $fingerprint,
                'package_data' => $packageData,
                'package_hash' => $packageHash,
                'downloaded_at' => now(),
                'status' => 'downloaded',
            ]
        );

        return [
            'token' => $token,
            'package_data' => $packageData,
            'package_hash' => $packageHash,
            'downloaded_at' => now()->toIso8601String(),
            'fingerprint' => $fingerprint,
        ];
    }

    /**
     * Isi paket: metadata ujian + soal TANPA kunci jawaban.
     */
    public function buildContent(Exam $exam, User $user): array
    {
        $questions = [];
        $examQuestions = $exam->examQuestions()->with('question')->orderBy('sort_order')->get();

        foreach ($examQuestions as $eq) {
            $q = $eq->question;
            if (! $q || $q->status !== 'active') {
                continue;
            }

            $seed = (int) (crc32($user->id . ':' . $exam->id . ':' . $q->id) & 0x7fffffff);
            $display = $this->displayWithoutKeys($q, $seed);

            $questions[] = [
                'id' => $q->id,
                'type' => $q->type,
                'content' => $q->content,
                'weight' => (float) $eq->weight,
                'display' => $display,
            ];
        }

        return [
            'exam_id' => $exam->id,
            'title' => $exam->title,
            'subject' => $exam->subject,
            'duration_minutes' => $exam->duration_minutes,
            'starts_at' => $exam->starts_at?->toIso8601String(),
            'ends_at' => $exam->ends_at?->toIso8601String(),
            'questions' => $questions,
        ];
    }

    /**
     * Data tampilan soal tanpa kunci (untuk paket offline).
     */
    protected function displayWithoutKeys($question, int $seed): array
    {
        $display = [];

        switch ($question->type) {
            case 'pilihan_ganda':
            case 'pg_kompleks':
                $options = $question->options->map(fn ($o) => [
                    'id' => $o->id,
                    'content' => $o->content,
                ])->all();
                $display['options'] = $this->engine->seededShuffle($options, $seed);
                break;

            case 'menjodohkan':
                $pairs = $question->payload['pairs'] ?? [];
                $display['left'] = array_map(fn ($p) => $p['left'] ?? '', $pairs);
                $display['right'] = $this->engine->seededShuffle(
                    array_map(fn ($p) => $p['right'] ?? '', $pairs),
                    $seed
                );
                break;

            case 'numerik':
                $display['unit'] = $question->answer_key['unit'] ?? null;
                break;

            case 'kategorisasi':
                $items = [];
                foreach (($question->payload['items'] ?? []) as $i => $item) {
                    $items[] = ['index' => $i, 'text' => $item['text'] ?? ''];
                }
                $display['categories'] = $question->payload['categories'] ?? [];
                $display['items'] = $this->engine->seededShuffle($items, $seed);
                break;

            case 'mengurutkan':
                $items = [];
                foreach (($question->payload['items'] ?? []) as $i => $item) {
                    $items[] = ['index' => $i, 'text' => $item];
                }
                $display['items'] = $this->engine->seededShuffle($items, $seed);
                break;

            case 'esai':
                $display['rubric'] = $question->payload['rubric_id'] ?? null;
                break;
        }

        return $display;
    }

    /**
     * Enkripsi plaintext dengan kunci turunan token + sidik perangkat.
     * Format: base64(iv) . '.' . base64(ciphertext).
     */
    public function encrypt(string $plaintext, string $token, string $fingerprint): string
    {
        $key = $this->deriveKey($token, $fingerprint);
        $iv = random_bytes(16);
        $ciphertext = openssl_encrypt($plaintext, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);

        return base64_encode($iv) . '.' . base64_encode($ciphertext);
    }

    /**
     * Dekripsi paket. Mengembalikan plaintext atau null bila gagal.
     */
    public function decrypt(string $packageData, string $token, string $fingerprint): ?string
    {
        $parts = explode('.', $packageData, 2);
        if (count($parts) !== 2) {
            return null;
        }

        $iv = base64_decode($parts[0], true);
        $ciphertext = base64_decode($parts[1], true);
        if ($iv === false || $ciphertext === false) {
            return null;
        }

        $key = $this->deriveKey($token, $fingerprint);
        $plaintext = openssl_decrypt($ciphertext, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);

        return $plaintext === false ? null : $plaintext;
    }

    /**
     * Kunci enkripsi: SHA-256(token + '|' + sidik perangkat), 32 byte.
     * Klien dapat menurunkannya sendiri (tahu token + sidiknya).
     */
    public function deriveKey(string $token, string $fingerprint): string
    {
        return hash('sha256', $token . '|' . $fingerprint, true);
    }

    /**
     * Sinkronkan jawaban offline: verifikasi hash paket, cari/buat
     * attempt, terapkan jawaban secara idempotent, dan (bila diminta)
     * kumpulkan attempt.
     *
     * @param  array<int, array{question_id: int, answer: mixed, client_saved_at: string}>  $answers
     * @return array{ok: bool, error: string|null, applied: int, rejected: int, attempt_id: int|null, submitted: bool, received_late: bool}
     */
    public function syncAnswers(Exam $exam, User $user, string $token, string $fingerprint, array $answers, ?string $clientStartedAt, bool $submit = false): array
    {
        $package = ExamPackage::where('exam_id', $exam->id)
            ->where('user_id', $user->id)
            ->where('token', $token)
            ->first();

        if (! $package) {
            return $this->syncResult(false, 'Token paket tidak ditemukan.', 0, 0, null, false, false);
        }

        // Verifikasi integritas: dekripsi paket tersimpan dan cocokkan hash.
        $plaintext = $this->decrypt($package->package_data, $token, $package->device_fingerprint);
        if ($plaintext === null || hash('sha256', $plaintext) !== $package->package_hash) {
            return $this->syncResult(false, 'Paket tidak lolos verifikasi integritas (hash tidak cocok). Attempt ditandai untuk ditinjau proktor.', 0, 0, null, false, false);
        }

        return DB::transaction(function () use ($exam, $user, $package, $fingerprint, $answers, $clientStartedAt, $submit) {
            // Cari attempt aktif; bila belum ada, buat dari waktu mulai klien.
            $attempt = Attempt::where('user_id', $user->id)
                ->where('exam_id', $exam->id)
                ->where('status', 'started')
                ->first();

            if (! $attempt) {
                $finished = Attempt::where('user_id', $user->id)
                    ->where('exam_id', $exam->id)
                    ->whereIn('status', ['submitted', 'graded'])
                    ->first();
                if ($finished) {
                    return $this->syncResult(false, 'Ujian sudah dikumpulkan; jawaban offline tidak dapat diterima lagi.', 0, 0, $finished->id, false, false);
                }

                $attempt = $this->engine->startAttempt($exam, $user, $fingerprint, request()->ip());
                $startedAt = $this->validateStartedAt($exam, $clientStartedAt);
                $attempt->started_at = $startedAt;
                $attempt->save();
            }

            $deadline = $this->engine->deadline($attempt->fresh());
            $receivedLate = $exam->ends_at && now()->greaterThan($exam->ends_at);
            $applied = 0;
            $rejected = 0;

            $validQuestionIds = $exam->examQuestions()->pluck('question_id')->map(fn ($id) => (int) $id)->all();

            foreach ($answers as $item) {
                $questionId = (int) ($item['question_id'] ?? 0);
                if (! in_array($questionId, $validQuestionIds, true)) {
                    $rejected++;
                    continue;
                }

                $savedAt = isset($item['client_saved_at'])
                    ? Carbon::parse($item['client_saved_at'])
                    : now();

                // Jawaban yang disimpan setelah batas waktu attempt ditolak.
                if ($savedAt->greaterThan($deadline)) {
                    OfflineAnswer::updateOrCreate(
                        ['attempt_id' => $attempt->id, 'question_id' => $questionId],
                        [
                            'answer_payload' => ['answer' => $item['answer'] ?? null],
                            'client_saved_at' => $savedAt,
                            'received_at' => now(),
                            'status' => 'rejected',
                        ]
                    );
                    $rejected++;
                    continue;
                }

                OfflineAnswer::updateOrCreate(
                    ['attempt_id' => $attempt->id, 'question_id' => $questionId],
                    [
                        'answer_payload' => ['answer' => $item['answer'] ?? null],
                        'client_saved_at' => $savedAt,
                        'received_at' => now(),
                        'status' => 'synced',
                    ]
                );

                // Simpan via model Eloquent (bukan query-builder update) agar
                // cast JSON 'answer' diterapkan — jawaban array (mis.
                // menjodohkan/mengurutkan) tidak bisa diikat mentah ke kolom JSON.
                $row = QuestionAttempt::where('attempt_id', $attempt->id)
                    ->where('question_id', $questionId)
                    ->first();
                if ($row) {
                    $row->answer = $item['answer'] ?? null;
                    $row->save();
                }

                $applied++;
            }

            $package->status = 'synced';
            $package->save();

            $submitted = false;
            if ($submit && $attempt->status === 'started') {
                $this->engine->submitAttempt($attempt->fresh());
                $submitted = true;
            }

            return $this->syncResult(true, null, $applied, $rejected, $attempt->id, $submitted, (bool) $receivedLate);
        });
    }

    /**
     * Validasi waktu mulai klien terhadap jadwal ujian (clamp ke
     * jendela yang sah; masa depan di-clamp ke sekarang).
     */
    protected function validateStartedAt(Exam $exam, ?string $clientStartedAt): Carbon
    {
        $startedAt = $clientStartedAt ? Carbon::parse($clientStartedAt) : now();

        if ($exam->starts_at && $startedAt->lessThan($exam->starts_at)) {
            $startedAt = $exam->starts_at->copy();
        }
        if ($startedAt->greaterThan(now())) {
            $startedAt = now();
        }

        return $startedAt;
    }

    protected function syncResult(bool $ok, ?string $error, int $applied, int $rejected, ?int $attemptId, bool $submitted, bool $receivedLate): array
    {
        return [
            'ok' => $ok,
            'error' => $error,
            'applied' => $applied,
            'rejected' => $rejected,
            'attempt_id' => $attemptId,
            'submitted' => $submitted,
            'received_late' => $receivedLate,
        ];
    }
}
