<?php

namespace App\Http\Controllers;

use App\Models\GradingQueue;
use App\Services\ExamEngineService;
use App\Services\RegradeService;
use Illuminate\Http\Request;

/**
 * Penilaian esai (v5 §6.2): antrean penilaian, penilaian manual guru
 * dengan rubrik, dan pemicu re-grade soal terpakai (§3.4).
 * Hanya Super Admin, Admin, dan Guru (middleware 'role').
 */
class GradingController extends Controller
{
    public function __construct(
        protected ExamEngineService $engine,
        protected RegradeService $regrade,
    ) {
    }

    /**
     * Antrean penilaian esai (yang menunggu dinilai + yang sudah dinilai).
     */
    public function index(Request $request)
    {
        $status = $request->get('status', 'pending');

        $queue = GradingQueue::with(['attempt.user', 'attempt.exam', 'question'])
            ->when($status !== 'semua', fn ($q) => $q->where('status', $status))
            ->orderBy('created_at')
            ->paginate(20)
            ->withQueryString();

        $pendingCount = GradingQueue::where('status', 'pending')->count();
        $pendingRegrade = $this->regrade->pendingCount();

        return view('grading.index', compact('queue', 'status', 'pendingCount', 'pendingRegrade'));
    }

    /**
     * Form penilaian satu esai: soal + jawaban siswa + rubrik.
     */
    public function show(GradingQueue $queue)
    {
        $queue->load(['attempt.user', 'attempt.exam', 'question', 'essayGrade']);
        $question = $queue->question;
        $rubric = null;

        $rubricId = $question->payload['rubric_id'] ?? null;
        if ($rubricId) {
            $rubric = \App\Models\Rubric::with('criteria')->find($rubricId);
        }

        $answer = $queue->answer_payload['answer'] ?? null;

        return view('grading.show', compact('queue', 'question', 'rubric', 'answer'));
    }

    /**
     * Simpan penilaian esai: skor per kriteria rubrik + komentar.
     * Skor total = jumlah skor kriteria (dibatasi skor maks soal).
     */
    public function store(Request $request, GradingQueue $queue)
    {
        if ($queue->status !== 'pending') {
            return back()->withErrors('Esai ini sudah dinilai.');
        }

        $queue->load('question');
        $question = $queue->question;
        $rubricId = $question->payload['rubric_id'] ?? null;
        $rubric = $rubricId ? \App\Models\Rubric::with('criteria')->find($rubricId) : null;

        $rules = ['comment' => 'nullable|string|max:2000'];
        $criteriaScores = [];

        if ($rubric) {
            foreach ($rubric->criteria as $criterion) {
                $rules["criteria.{$criterion->id}"] = "required|numeric|min:0|max:{$criterion->max_score}";
            }
        } else {
            // Tanpa rubrik: guru memberi skor langsung (0..bobot soal).
            $row = \App\Models\QuestionAttempt::where('attempt_id', $queue->attempt_id)
                ->where('question_id', $queue->question_id)
                ->firstOrFail();
            $rules['score'] = "required|numeric|min:0|max:{$row->max_score}";
        }

        $data = $request->validate($rules);

        if ($rubric) {
            $score = 0.0;
            foreach ($rubric->criteria as $criterion) {
                $criteriaScores[$criterion->id] = (float) $data['criteria'][$criterion->id];
                $score += (float) $data['criteria'][$criterion->id];
            }
        } else {
            $score = (float) $data['score'];
        }

        $row = \App\Models\QuestionAttempt::where('attempt_id', $queue->attempt_id)
            ->where('question_id', $queue->question_id)
            ->firstOrFail();
        $score = min($score, (float) $row->max_score);

        $this->engine->gradeEssay($queue, $request->user(), $criteriaScores, $score, $data['comment'] ?? null);

        return redirect()->route('grading.index')
            ->with('success', "Esai {$queue->attempt->user->name} dinilai: {$score} / {$row->max_score}.");
    }

    /**
     * Jalankan re-grade untuk semua revisi yang menunggu (Admin).
     */
    public function regrade(Request $request)
    {
        $summary = $this->regrade->processPending();

        return back()->with('success', "Re-grade selesai: {$summary['revisions']} revisi, {$summary['attempts']} attempt, {$summary['rows']} jawaban dihitung ulang, {$summary['changed']} nilai berubah.");
    }
}
