<?php

namespace App\Services;

use App\Models\Attempt;
use App\Models\Exam;
use App\Models\GradingQueue;
use App\Models\Question;
use App\Models\QuestionAttempt;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Mesin ujian (v5 §6.2): mulai attempt, urutan soal per siswa, timer
 * server-side, autosave, resume, submit, kumpul otomatis saat waktu
 * habis, cegah submit ganda, dan penilaian otomatis + esai.
 *
 * Timer SELALU dihitung server (started_at + durasi); JavaScript di
 * klien hanya menampilkan hitung mundur. Setiap simpan/kumpul
 * memverifikasi batas waktu di server.
 */
class ExamEngineService
{
    public function __construct(
        protected ScoringService $scoring,
    ) {
    }

    /**
     * Mulai attempt baru — atau kembalikan attempt aktif yang sudah ada
     * (resume). Urutan soal per siswa diacak (bila ujian mengacak) dengan
     * seed dari attempt, lalu disimpan di server (question_attempts).
     */
    public function startAttempt(Exam $exam, User $user, ?string $deviceToken = null, ?string $ip = null): Attempt
    {
        $existing = Attempt::where('user_id', $user->id)
            ->where('exam_id', $exam->id)
            ->where('status', 'started')
            ->first();

        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($exam, $user, $deviceToken, $ip) {
            $attempt = Attempt::create([
                'user_id' => $user->id,
                'exam_id' => $exam->id,
                'started_at' => now(),
                'status' => 'started',
                'device_token' => $deviceToken,
                'ip_address' => $ip,
            ]);

            $examQuestions = $exam->examQuestions()->with('question')->orderBy('sort_order')->get();
            $ordered = $examQuestions->all();

            if ($exam->shuffleQuestions()) {
                $ordered = $this->seededShuffle($ordered, $this->seedFor($attempt, $exam));
            }

            $maxScore = 0;
            foreach ($ordered as $i => $eq) {
                QuestionAttempt::create([
                    'attempt_id' => $attempt->id,
                    'question_id' => $eq->question_id,
                    'question_version' => $eq->question->version,
                    'sort_order' => $i,
                    'max_score' => $eq->weight,
                ]);
                $maxScore += (float) $eq->weight;
            }

            $attempt->max_score = $maxScore;
            $attempt->save();

            return $attempt;
        });
    }

    /**
     * Sisa waktu attempt dalam detik (dihitung server). Nol bila habis.
     */
    public function remainingSeconds(Attempt $attempt): int
    {
        if (! $attempt->started_at) {
            return $attempt->exam->duration_minutes * 60;
        }

        $deadline = $this->deadline($attempt);
        // diffInSeconds dari sekarang ke deadline: positif bila deadline
        // masih di depan (sisa waktu), negatif bila sudah lewat.
        $remaining = now()->diffInSeconds($deadline, false);

        return max(0, (int) $remaining);
    }

    /**
     * Batas waktu attempt (started_at + durasi ujian).
     */
    public function deadline(Attempt $attempt): Carbon
    {
        return $attempt->started_at->copy()->addMinutes($attempt->exam->duration_minutes);
    }

    /**
     * Apakah waktu attempt sudah habis.
     */
    public function isExpired(Attempt $attempt): bool
    {
        return $attempt->status === 'started' && $this->remainingSeconds($attempt) <= 0;
    }

    /**
     * Bila waktu habis dan attempt masih berjalan, kumpulkan otomatis.
     * Mengembalikan true bila auto-submit dilakukan.
     */
    public function autoSubmitIfExpired(Attempt $attempt): bool
    {
        if (! $this->isExpired($attempt)) {
            return false;
        }

        $this->submitAttempt($attempt->fresh());

        return true;
    }

    /**
     * Simpan jawaban (autosave). Hanya untuk attempt yang masih berjalan
     * dan belum habis waktunya. Mengembalikan ringkasan hasil simpan.
     *
     * @return array{saved: int, expired: bool, remaining: int}
     */
    public function saveAnswers(Attempt $attempt, array $answers): array
    {
        if ($attempt->status !== 'started') {
            return ['saved' => 0, 'expired' => false, 'remaining' => 0];
        }

        if ($this->autoSubmitIfExpired($attempt)) {
            return ['saved' => 0, 'expired' => true, 'remaining' => 0];
        }

        $saved = 0;
        $rows = $attempt->questionAttempts()->get()->keyBy('question_id');

        DB::transaction(function () use ($attempt, $answers, $rows, &$saved) {
            foreach ($answers as $questionId => $answer) {
                $row = $rows->get((int) $questionId);
                if (! $row) {
                    continue;
                }
                $normalized = $this->normalizeAnswer($answer);
                $changed = json_encode($normalized) !== json_encode($row->answer);
                $row->answer = $normalized;
                // Waktu jawab terakhir (dipakai deteksi anomali jawaban
                // sangat cepat — v5 §6.7.2).
                if ($changed && $normalized !== null && $normalized !== '' && $normalized !== []) {
                    $row->answered_at = now();
                }
                $row->save();
                $saved++;
            }
        });

        return [
            'saved' => $saved,
            'expired' => false,
            'remaining' => $this->remainingSeconds($attempt->fresh()),
        ];
    }

    /**
     * Kumpulkan attempt (submit). Idempotent: bila sudah dikumpulkan,
     * kembalikan attempt apa adanya (cegah submit ganda).
     * Menilai soal otomatis, memasukkan esai ke antrean penilaian.
     */
    public function submitAttempt(Attempt $attempt): Attempt
    {
        if ($attempt->status !== 'started') {
            return $attempt;
        }

        return DB::transaction(function () use ($attempt) {
            $attempt = $attempt->fresh();
            $rows = $attempt->questionAttempts()->with('question')->get();
            $total = 0.0;
            $hasPendingEssay = false;

            foreach ($rows as $row) {
                $question = $row->question;
                if (! $question) {
                    continue;
                }

                $result = $this->scoring->score($question, $row->answer, (float) $row->max_score);

                if ($result['needs_manual']) {
                    $hasPendingEssay = true;
                    GradingQueue::firstOrCreate(
                        ['attempt_id' => $attempt->id, 'question_id' => $question->id],
                        [
                            'status' => 'pending',
                            'answer_payload' => ['answer' => $row->answer],
                        ]
                    );
                    $row->score = null;
                } else {
                    $row->score = $result['score'];
                    $total += $result['score'];
                }

                $row->graded_at = now();
                $row->save();
            }

            $attempt->score = $total;
            $attempt->submitted_at = now();
            $attempt->finished_at = now();
            $attempt->status = $hasPendingEssay ? 'submitted' : 'graded';
            $attempt->save();

            return $attempt;
        });
    }

    /**
     * Hitung ulang nilai akhir attempt dari question_attempts (dipakai
     * setelah penilaian esai dan setelah re-grade). Bila tidak ada lagi
     * esai yang menunggu dinilai, status menjadi 'graded'.
     */
    public function finalizeAttempt(Attempt $attempt): Attempt
    {
        return DB::transaction(function () use ($attempt) {
            $attempt = $attempt->fresh();
            $total = (float) $attempt->questionAttempts()->whereNotNull('score')->sum('score');
            $pendingEssays = GradingQueue::where('attempt_id', $attempt->id)
                ->where('status', 'pending')
                ->count();

            $attempt->score = $total;
            if ($pendingEssays === 0 && $attempt->status === 'submitted') {
                $attempt->status = 'graded';
            }
            $attempt->save();

            return $attempt;
        });
    }

    /**
     * Nilai satu esai dari antrean: simpan EssayGrade, tandai antrean
     * selesai, tulis skor ke question_attempts, hitung ulang attempt.
     *
     * @param  array<string, float>  $criteriaScores  skor per kriteria rubrik
     */
    public function gradeEssay(GradingQueue $queue, User $grader, array $criteriaScores, float $score, ?string $comment = null): GradingQueue
    {
        return DB::transaction(function () use ($queue, $grader, $criteriaScores, $score, $comment) {
            $queue = $queue->fresh();

            $row = QuestionAttempt::where('attempt_id', $queue->attempt_id)
                ->where('question_id', $queue->question_id)
                ->firstOrFail();

            $queue->essayGrade()->updateOrCreate(
                ['grading_queue_id' => $queue->id],
                [
                    'grader_id' => $grader->id,
                    'score' => $score,
                    'max_score' => $row->max_score,
                    'criteria_scores' => $criteriaScores,
                    'comment' => $comment,
                ]
            );

            $queue->status = 'graded';
            $queue->graded_by = $grader->id;
            $queue->graded_at = now();
            $queue->save();

            $row->score = $score;
            $row->graded_at = now();
            $row->save();

            $this->finalizeAttempt($queue->attempt);

            return $queue;
        });
    }

    /**
     * Model tampilan satu soal untuk attempt ini: opsi/pasangan/item
     * diacak secara deterministik (seed dari attempt + soal) sehingga
     * tampilannya stabil saat resume. Kunci TIDAK disertakan.
     *
     * @return array{display_options: array, display_pairs: array, display_items: array}
     */
    public function displayData(Attempt $attempt, Question $question): array
    {
        $seed = $this->seedFor($attempt, $question);
        $data = [
            'display_options' => [],
            'display_pairs' => [],
            'display_items' => [],
        ];

        switch ($question->type) {
            case 'pilihan_ganda':
            case 'pg_kompleks':
                $options = $question->options->map(fn ($o) => [
                    'id' => $o->id,
                    'label' => $o->label,
                    'content' => $o->content,
                ])->all();
                $data['display_options'] = $this->seededShuffle($options, $seed);
                break;

            case 'menjodohkan':
                $pairs = $question->payload['pairs'] ?? [];
                $data['display_pairs'] = [
                    'left' => array_map(fn ($p) => $p['left'] ?? '', $pairs),
                    'right' => $this->seededShuffle(array_map(fn ($p) => $p['right'] ?? '', $pairs), $seed),
                ];
                break;

            case 'kategorisasi':
                $items = [];
                foreach (($question->payload['items'] ?? []) as $i => $item) {
                    $items[] = ['index' => $i, 'text' => $item['text'] ?? ''];
                }
                $data['display_items'] = $this->seededShuffle($items, $seed);
                break;

            case 'mengurutkan':
                $items = [];
                foreach (($question->payload['items'] ?? []) as $i => $item) {
                    $items[] = ['index' => $i, 'text' => $item];
                }
                $data['display_items'] = $this->seededShuffle($items, $seed);
                break;
        }

        return $data;
    }

    /**
     * Acak deterministik memakai seed (stabil antar request untuk
     * attempt + soal yang sama).
     */
    public function seededShuffle(array $items, int $seed): array
    {
        if (count($items) < 2) {
            return $items;
        }

        mt_srand($seed);
        $shuffled = $items;
        for ($i = count($shuffled) - 1; $i > 0; $i--) {
            $j = mt_rand(0, $i);
            [$shuffled[$i], $shuffled[$j]] = [$shuffled[$j], $shuffled[$i]];
        }
        mt_srand();

        return $shuffled;
    }

    /**
     * Seed tampilan dari attempt + (ujian atau soal).
     */
    protected function seedFor(Attempt $attempt, Exam|Question $target): int
    {
        return (int) (crc32($attempt->id . ':' . $target->id) & 0x7fffffff);
    }

    /**
     * Normalisasi jawaban dari form: string kosong menjadi null,
     * array dibersihkan dari nilai kosong di ujung (tetap dipertahankan
     * bila ada isi bermakna).
     */
    protected function normalizeAnswer(mixed $answer): mixed
    {
        if (is_string($answer)) {
            $trimmed = trim($answer);
            return $trimmed === '' ? null : $trimmed;
        }

        if (is_array($answer)) {
            $cleaned = [];
            foreach ($answer as $k => $v) {
                if (is_string($v)) {
                    $v = trim($v);
                }
                $cleaned[$k] = $v;
            }

            return $cleaned;
        }

        return $answer;
    }
}
