<?php

namespace App\Services;

use App\Models\Question;

/**
 * Penilaian otomatis per jenis soal (v5 §3.1, Tabel 3).
 *
 * Format jawaban yang diterima per jenis (sesuai form ujian):
 * - pilihan_ganda: id opsi (int/string)
 * - pg_kompleks: array id opsi
 * - menjodohkan: [indeks_kiri => teks_kanan]
 * - benar_salah: 'true'/'false'/true/false/1/0
 * - isian_singkat: string
 * - esai: string (tidak dinilai otomatis)
 * - numerik: angka (string/int/float)
 * - kategorisasi: [indeks_item_asli => kategori]
 * - mengurutkan: [indeks_item_asli => peringkat (1..n)]
 */
class ScoringService
{
    /**
     * Nilai satu jawaban.
     *
     * @return array{score: float|null, max: float, fraction: float, needs_manual: bool, is_correct: bool|null}
     */
    public function score(Question $question, mixed $answer, ?float $maxScore = null): array
    {
        $max = $maxScore ?? (float) $question->weight;
        $fraction = 0.0;
        $needsManual = false;
        $isCorrect = null;

        switch ($question->type) {
            case 'pilihan_ganda':
                $fraction = $this->scoreSingleChoice($question, $answer) ? 1.0 : 0.0;
                $isCorrect = $fraction === 1.0;
                break;

            case 'pg_kompleks':
                $fraction = $this->scoreMultiChoice($question, $answer);
                $isCorrect = $fraction === 1.0;
                break;

            case 'menjodohkan':
                $fraction = $this->scoreMatching($question, $answer);
                $isCorrect = $fraction === 1.0;
                break;

            case 'benar_salah':
                $correct = (bool) ($question->answer_key['correct'] ?? false);
                $given = $this->toBool($answer);
                $fraction = ($given !== null && $given === $correct) ? 1.0 : 0.0;
                $isCorrect = $fraction === 1.0;
                break;

            case 'isian_singkat':
                $fraction = $this->scoreShortAnswer($question, $answer) ? 1.0 : 0.0;
                $isCorrect = $fraction === 1.0;
                break;

            case 'esai':
                // Esai dinilai manual guru dengan rubrik — masuk antrean.
                return [
                    'score' => null,
                    'max' => $max,
                    'fraction' => 0.0,
                    'needs_manual' => true,
                    'is_correct' => null,
                ];

            case 'numerik':
                $fraction = $this->scoreNumeric($question, $answer) ? 1.0 : 0.0;
                $isCorrect = $fraction === 1.0;
                break;

            case 'kategorisasi':
                $fraction = $this->scoreCategorization($question, $answer);
                $isCorrect = $fraction === 1.0;
                break;

            case 'mengurutkan':
                $fraction = $this->scoreOrdering($question, $answer);
                $isCorrect = $fraction === 1.0;
                break;

            default:
                $fraction = 0.0;
                break;
        }

        return [
            'score' => round($fraction * $max, 2),
            'max' => $max,
            'fraction' => $fraction,
            'needs_manual' => $needsManual,
            'is_correct' => $isCorrect,
        ];
    }

    /**
     * Pilihan ganda: jawaban benar = penuh, salah = 0.
     */
    protected function scoreSingleChoice(Question $question, mixed $answer): bool
    {
        if ($answer === null || $answer === '') {
            return false;
        }

        $option = $question->options->firstWhere('id', (int) $answer);

        return $option !== null && (bool) $option->is_correct;
    }

    /**
     * PG kompleks: nilai parsial per opsi benar; opsi salah mengurangi.
     * fraction = maks(0, (benar dipilih − salah dipilih) / jumlah opsi benar).
     */
    protected function scoreMultiChoice(Question $question, mixed $answer): float
    {
        $correctIds = $question->options->where('is_correct', true)->pluck('id')->map(fn ($id) => (int) $id)->all();

        if ($correctIds === []) {
            return 0.0;
        }

        $selected = array_map('intval', (array) ($answer ?? []));
        $correctSelected = count(array_intersect($selected, $correctIds));
        $wrongSelected = count(array_diff($selected, $correctIds));

        return max(0.0, ($correctSelected - $wrongSelected) / count($correctIds));
    }

    /**
     * Menjodohkan: nilai per pasangan benar.
     * Jawaban: [indeks_kiri => teks_kanan].
     */
    protected function scoreMatching(Question $question, mixed $answer): float
    {
        $pairs = $question->payload['pairs'] ?? [];

        if ($pairs === [] || ! is_array($answer)) {
            return 0.0;
        }

        $correct = 0;
        foreach ($pairs as $i => $pair) {
            $given = $answer[$i] ?? $answer[(string) $i] ?? null;
            if ($given !== null && trim((string) $given) === trim((string) ($pair['right'] ?? ''))) {
                $correct++;
            }
        }

        return $correct / count($pairs);
    }

    /**
     * Isian singkat: cocokkan teks (case-insensitive, toleransi spasi);
     * bisa multi-jawaban (salah satu alternatif diterima).
     */
    protected function scoreShortAnswer(Question $question, mixed $answer): bool
    {
        if ($answer === null || trim((string) $answer) === '') {
            return false;
        }

        $given = $this->normalizeText((string) $answer);
        $accepted = $question->answer_key['answers'] ?? [];

        foreach ((array) $accepted as $alt) {
            if ($given === $this->normalizeText((string) $alt)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Numerik: angka + toleransi; satuan opsional (tidak dinilai).
     */
    protected function scoreNumeric(Question $question, mixed $answer): bool
    {
        if ($answer === null || $answer === '' || ! is_numeric($answer)) {
            return false;
        }

        $value = (float) ($question->answer_key['value'] ?? 0);
        $tolerance = (float) ($question->answer_key['tolerance'] ?? 0);

        return abs((float) $answer - $value) <= $tolerance;
    }

    /**
     * Kategorisasi: nilai per item yang ditempatkan di kategori benar.
     * Jawaban: [indeks_item_asli => kategori].
     */
    protected function scoreCategorization(Question $question, mixed $answer): float
    {
        $items = $question->payload['items'] ?? [];

        if ($items === [] || ! is_array($answer)) {
            return 0.0;
        }

        $correct = 0;
        foreach ($items as $i => $item) {
            $given = $answer[$i] ?? $answer[(string) $i] ?? null;
            if ($given !== null && trim((string) $given) === trim((string) ($item['category'] ?? ''))) {
                $correct++;
            }
        }

        return $correct / count($items);
    }

    /**
     * Mengurutkan: nilai per posisi benar (parsial bila sebagian benar).
     * Jawaban: [indeks_item_asli => peringkat (1..n)]; peringkat benar
     * item ke-i adalah i+1.
     */
    protected function scoreOrdering(Question $question, mixed $answer): float
    {
        $items = $question->payload['items'] ?? [];

        if ($items === [] || ! is_array($answer)) {
            return 0.0;
        }

        $correct = 0;
        foreach ($items as $i => $item) {
            $given = $answer[$i] ?? $answer[(string) $i] ?? null;
            if ($given !== null && (int) $given === $i + 1) {
                $correct++;
            }
        }

        return $correct / count($items);
    }

    /**
     * Normalisasi teks jawaban: huruf kecil, spasi dirapikan.
     */
    public function normalizeText(string $text): string
    {
        $text = mb_strtolower(trim($text));
        $text = preg_replace('/\s+/', ' ', $text);

        return $text ?? '';
    }

    /**
     * Ubah beragam representasi benar/salah menjadi bool (atau null).
     */
    protected function toBool(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value)) {
            return $value === 1;
        }

        if (is_string($value)) {
            $v = mb_strtolower(trim($value));
            if (in_array($v, ['true', '1', 'benar', 'b'], true)) {
                return true;
            }
            if (in_array($v, ['false', '0', 'salah', 's'], true)) {
                return false;
            }
        }

        return null;
    }
}
