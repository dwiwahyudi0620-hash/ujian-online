<?php

namespace App\Services;

use App\Models\Attempt;
use App\Models\Question;
use App\Models\QuestionAttempt;
use App\Models\QuestionRevision;
use Illuminate\Support\Facades\DB;

/**
 * Mesin re-grade (v5 §3.4): memproses revisi soal terpakai yang
 * menandai needs_regrade. Nilai attempt yang memakai soal tersebut
 * dihitung ulang dengan kunci/bobot soal yang sekarang.
 *
 * - Revisi 'batal' (pembatalan soal): skor soal menjadi 0 dan bobot
 *   maks menjadi 0 — soal dikeluarkan dari nilai akhir.
 * - Revisi 'kunci'/'bobot': jawaban tersimpan dinilai ulang dengan
 *   soal yang sekarang; esai dilewati (nilainya manual dari guru).
 * - Revisi 'redaksi' tidak menandai needs_regrade, jadi tidak diproses.
 */
class RegradeService
{
    public function __construct(
        protected ScoringService $scoring,
        protected ExamEngineService $engine,
    ) {
    }

    /**
     * Jumlah revisi yang menunggu re-grade.
     */
    public function pendingCount(): int
    {
        return QuestionRevision::where('needs_regrade', true)
            ->where('regrade_status', 'pending')
            ->count();
    }

    /**
     * Proses semua revisi yang menunggu re-grade.
     *
     * @return array{revisions: int, attempts: int, rows: int, changed: int, details: array}
     */
    public function processPending(?int $limit = null): array
    {
        $query = QuestionRevision::where('needs_regrade', true)
            ->where('regrade_status', 'pending')
            ->orderBy('created_at');

        if ($limit) {
            $query->limit($limit);
        }

        $revisions = $query->get();
        $summary = [
            'revisions' => 0,
            'attempts' => 0,
            'rows' => 0,
            'changed' => 0,
            'details' => [],
        ];

        foreach ($revisions as $revision) {
            $detail = $this->processRevision($revision);
            $summary['revisions']++;
            $summary['attempts'] += $detail['attempts'];
            $summary['rows'] += $detail['rows'];
            $summary['changed'] += $detail['changed'];
            $summary['details'][] = $detail;
        }

        return $summary;
    }

    /**
     * Proses satu revisi: hitung ulang semua attempt yang memakai soal
     * tersebut (status submitted/graded) dan tandai revisi selesai.
     *
     * @return array{revision_id: int, question_id: int, category: string, attempts: int, rows: int, changed: int}
     */
    public function processRevision(QuestionRevision $revision): array
    {
        return DB::transaction(function () use ($revision) {
            $question = Question::find($revision->question_id);
            $attemptIds = [];
            $rowsChanged = 0;
            $rowsProcessed = 0;

            if ($question) {
                $rows = QuestionAttempt::where('question_id', $question->id)
                    ->whereHas('attempt', fn ($q) => $q->whereIn('status', ['submitted', 'graded']))
                    ->with('attempt')
                    ->get();

                foreach ($rows as $row) {
                    $rowsProcessed++;
                    $attemptIds[$row->attempt_id] = true;

                    // Esai dinilai manual guru — re-grade tidak mengubahnya.
                    if ($question->type === 'esai') {
                        continue;
                    }

                    if ($revision->category === 'batal') {
                        $newScore = 0.0;
                        $newMax = 0.0;
                    } else {
                        $result = $this->scoring->score($question, $row->answer, (float) $row->max_score);
                        $newScore = $result['score'] ?? 0.0;
                        $newMax = (float) $row->max_score;
                        // Bobot berubah: pakai bobot soal yang sekarang.
                        if ($revision->category === 'bobot') {
                            $newMax = (float) $question->weight;
                            $result = $this->scoring->score($question, $row->answer, $newMax);
                            $newScore = $result['score'] ?? 0.0;
                        }
                    }

                    if ((float) $row->score !== (float) $newScore || (float) $row->max_score !== (float) $newMax) {
                        $rowsChanged++;
                    }

                    $row->score = $newScore;
                    $row->max_score = $newMax;
                    $row->graded_at = now();
                    $row->save();
                }

                // Hitung ulang nilai akhir setiap attempt yang terdampak.
                foreach (array_keys($attemptIds) as $attemptId) {
                    $attempt = Attempt::find($attemptId);
                    if ($attempt) {
                        $this->engine->finalizeAttempt($attempt);
                    }
                }
            }

            $revision->regrade_status = 'done';
            $revision->save();

            return [
                'revision_id' => $revision->id,
                'question_id' => $revision->question_id,
                'category' => $revision->category,
                'attempts' => count($attemptIds),
                'rows' => $rowsProcessed,
                'changed' => $rowsChanged,
            ];
        });
    }
}
