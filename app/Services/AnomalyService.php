<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\Attempt;
use App\Models\DeviceEvent;
use Illuminate\Support\Facades\DB;

/**
 * Deteksi anomali attempt (v5 §6.7.2): pindah aplikasi berulang,
 * jawaban sangat cepat, pola jawaban identik, dan login ganda.
 *
 * Semua temuan adalah INDIKASI untuk proktor, BUKAN vonis otomatis —
 * tidak ada nilai yang diubah dan tidak ada attempt yang dikunci
 * otomatis oleh layanan ini.
 */
class AnomalyService
{
    /** Pindah aplikasi ≥ 3 kali dalam satu attempt → waspada. */
    public const SWITCH_WARNING = 3;

    /** Pindah aplikasi ≥ 5 kali dalam satu attempt → kritis. */
    public const SWITCH_CRITICAL = 5;

    /** Jawaban "sangat cepat": median < 5 detik per soal. */
    public const FAST_ANSWER_SECONDS = 5;

    /** Minimal soal terjawab untuk menilai kecepatan jawaban. */
    public const FAST_ANSWER_MIN_COUNT = 5;

    /** Pola identik: ≥ 3 attempt dengan jawaban sama & skor ≥ 80%. */
    public const IDENTICAL_GROUP_MIN = 3;

    public const IDENTICAL_SCORE_MIN = 80.0;

    /**
     * Evaluasi satu attempt; buat peringatan aktif bila ada indikasi.
     * Mengembalikan daftar peringatan yang masih aktif untuk attempt ini.
     */
    public function evaluateAttempt(Attempt $attempt): array
    {
        $raised = [];
        $raised[] = $this->checkAppSwitches($attempt);
        $raised[] = $this->checkFastAnswers($attempt);
        $raised[] = $this->checkDuplicateLogin($attempt);
        $raised[] = $this->checkUnboundDevice($attempt);

        return array_values(array_filter($raised));
    }

    /**
     * Evaluasi pola jawaban identik untuk satu ujian (dijalankan saat
     * attempt dikumpulkan / saat panel diminta — murah untuk skala MVP).
     */
    public function evaluateIdenticalPatterns(int $examId): array
    {
        $attempts = Attempt::where('exam_id', $examId)
            ->whereIn('status', ['submitted', 'graded'])
            ->whereNotNull('score')
            ->with('questionAttempts')
            ->get();

        $groups = [];
        foreach ($attempts as $attempt) {
            $hash = $this->answerHash($attempt);
            if ($hash === null) {
                continue;
            }
            $groups[$hash][] = $attempt;
        }

        $raised = [];
        foreach ($groups as $hash => $group) {
            if (count($group) < self::IDENTICAL_GROUP_MIN) {
                continue;
            }
            $maxScore = $group[0]->max_score ?: 1;
            $high = collect($group)->filter(
                fn ($a) => $a->score !== null && ($a->score / $maxScore) * 100 >= self::IDENTICAL_SCORE_MIN
            );
            if ($high->count() < self::IDENTICAL_GROUP_MIN) {
                continue;
            }
            $names = $high->map(fn ($a) => $a->user?->name ?? ('siswa #'.$a->user_id))->take(5)->implode(', ');
            foreach ($high as $attempt) {
                $raised[] = Alert::raise(
                    'ujian', 'waspada',
                    'Pola jawaban identik dengan '.($high->count() - 1).' siswa lain',
                    'Attempt #'.$attempt->id.' ('.$names.') memiliki pola jawaban yang sama persis dengan skor ≥ '.self::IDENTICAL_SCORE_MIN.'%. Perlu dicek proktor (tempat duduk, pengawasan) — ini indikasi, bukan bukti.',
                    'attempt', $attempt->id
                );
            }
        }

        return $raised;
    }

    /**
     * Pindah aplikasi: hitung peristiwa app_switch / app_background
     * pada perangkat siswa selama attempt berjalan.
     */
    protected function checkAppSwitches(Attempt $attempt): ?Alert
    {
        $count = DeviceEvent::where('user_id', $attempt->user_id)
            ->whereIn('event_type', ['app_switch', 'app_background'])
            ->where('created_at', '>=', $attempt->started_at)
            ->when($attempt->submitted_at, fn ($q) => $q->where('created_at', '<=', $attempt->submitted_at))
            ->count();

        if ($count < self::SWITCH_WARNING) {
            return null;
        }

        $level = $count >= self::SWITCH_CRITICAL ? 'kritis' : 'waspada';

        return Alert::raise(
            'ujian', $level,
            'Pindah aplikasi '.$count.' kali saat ujian',
            'Siswa '.($attempt->user?->name ?? ('#'.$attempt->user_id)).' tercatat pindah aplikasi / aplikasi ke latar sebanyak '.$count.' kali selama attempt #'.$attempt->id.'. Indikasi untuk proktor — bukan vonis otomatis.',
            'attempt', $attempt->id
        );
    }

    /**
     * Jawaban sangat cepat: median waktu jawab per soal di bawah
     * ambang, untuk attempt yang sudah menjawab cukup banyak soal.
     */
    protected function checkFastAnswers(Attempt $attempt): ?Alert
    {
        $rows = $attempt->questionAttempts()
            ->whereNotNull('answered_at')
            ->orderBy('answered_at')
            ->get();

        if ($rows->count() < self::FAST_ANSWER_MIN_COUNT) {
            return null;
        }

        $start = $attempt->started_at;
        $gaps = [];
        $prev = $start;
        foreach ($rows as $row) {
            $gaps[] = $prev->diffInSeconds($row->answered_at, false);
            $prev = $row->answered_at;
        }
        sort($gaps);
        $median = $gaps[(int) floor(count($gaps) / 2)];

        if ($median >= self::FAST_ANSWER_SECONDS) {
            return null;
        }

        return Alert::raise(
            'ujian', 'waspada',
            'Jawaban sangat cepat (median '.$median.' detik/soal)',
            'Siswa '.($attempt->user?->name ?? ('#'.$attempt->user_id)).' menjawab '.$rows->count().' soal dengan median '.$median.' detik per soal pada attempt #'.$attempt->id.'. Indikasi untuk proktor — bukan vonis otomatis.',
            'attempt', $attempt->id
        );
    }

    /**
     * Login ganda: dua attempt aktif siswa yang sama dengan
     * device_token berbeda.
     */
    protected function checkDuplicateLogin(Attempt $attempt): ?Alert
    {
        if ($attempt->status !== 'started' || empty($attempt->device_token)) {
            return null;
        }

        $other = Attempt::where('user_id', $attempt->user_id)
            ->where('id', '!=', $attempt->id)
            ->where('status', 'started')
            ->whereNotNull('device_token')
            ->where('device_token', '!=', $attempt->device_token)
            ->exists();

        if (! $other) {
            return null;
        }

        return Alert::raise(
            'ujian', 'kritis',
            'Login ganda dari perangkat berbeda',
            'Siswa '.($attempt->user?->name ?? ('#'.$attempt->user_id)).' memiliki attempt aktif dari dua perangkat berbeda (attempt #'.$attempt->id.'). Perlu dicek proktor.',
            'attempt', $attempt->id
        );
    }

    /**
     * Percobaan login dari perangkat tidak terikat selama attempt
     * (peristiwa attempt_unbound_device / device_unbound_login).
     */
    protected function checkUnboundDevice(Attempt $attempt): ?Alert
    {
        $found = DeviceEvent::where('user_id', $attempt->user_id)
            ->whereIn('event_type', ['attempt_unbound_device', 'device_unbound_login'])
            ->where('created_at', '>=', $attempt->started_at)
            ->exists();

        if (! $found) {
            return null;
        }

        return Alert::raise(
            'ujian', 'waspada',
            'Login dari perangkat tidak terikat',
            'Siswa '.($attempt->user?->name ?? ('#'.$attempt->user_id)).' tercatat masuk dari perangkat yang tidak terikat selama attempt #'.$attempt->id.'. Perlu dicek proktor.',
            'attempt', $attempt->id
        );
    }

    /**
     * Hash jawaban attempt (hanya soal non-esai yang sudah terjawab).
     */
    protected function answerHash(Attempt $attempt): ?string
    {
        $parts = [];
        foreach ($attempt->questionAttempts as $row) {
            if ($row->answer === null || $row->answer === '') {
                continue;
            }
            $parts[] = $row->question_id.':'.json_encode($row->answer);
        }

        if (count($parts) < 3) {
            return null;
        }

        sort($parts);

        return md5(implode('|', $parts));
    }

    /**
     * Selesaikan peringatan ujian yang kondisinya sudah tidak berlaku
     * (mis. attempt sudah selesai dan tidak ada lagi indikasi baru).
     * Dipanggil berkala dari Pusat Kendali — ringan, hanya menutup
     * peringatan app-switch yang attempt-nya sudah selesai > 30 menit.
     */
    public function resolveStale(): int
    {
        return Alert::where('type', 'ujian')
            ->where('status', 'aktif')
            ->where('created_at', '<', now()->subMinutes(30))
            ->whereHas('relatedAttempt', function ($q) {
                $q->whereIn('status', ['submitted', 'graded']);
            })
            ->update([
                'status' => 'selesai',
                'resolved_at' => now(),
                'action_taken' => 'Ditutup otomatis: attempt sudah selesai.',
            ]);
    }
}
