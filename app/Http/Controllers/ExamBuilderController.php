<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Penyusun ujian (v5 §6.2): buat/edit ujian, pilih soal manual dari
 * bank soal dan/atau acak, atur bobot, terbitkan, dan tutup ujian.
 * Hanya Super Admin, Admin, dan Guru (middleware 'role').
 */
class ExamBuilderController extends Controller
{
    /**
     * Daftar ujian yang disusun.
     */
    public function index()
    {
        $exams = Exam::withCount(['examQuestions', 'attempts'])
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('exams.index', compact('exams'));
    }

    /**
     * Form ujian baru.
     */
    public function create()
    {
        return view('exams.form', ['exam' => new Exam()]);
    }

    /**
     * Simpan ujian baru (status draft).
     */
    public function store(Request $request)
    {
        $data = $this->validateExam($request);

        $exam = Exam::create([
            'title' => $data['title'],
            'subject' => $data['subject'],
            'description' => $data['description'] ?? null,
            'duration_minutes' => $data['duration_minutes'],
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
            'token' => $data['token'] ?? null,
            'settings' => [
                'max_attempts' => $data['max_attempts'],
                'shuffle_questions' => (bool) ($data['shuffle_questions'] ?? true),
            ],
            'status' => 'draft',
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('exams.show', $exam)
            ->with('success', "Ujian \"{$exam->title}\" dibuat (draft). Tambahkan soal, lalu terbitkan.");
    }

    /**
     * Detail ujian + daftar soal + pemilih soal dari bank soal.
     */
    public function show(Request $request, Exam $exam)
    {
        $exam->load(['examQuestions.question', 'creator']);
        $usedIds = $exam->examQuestions->pluck('question_id')->all();

        $bankQuery = Question::where('status', 'active')
            ->whereNotIn('id', $usedIds)
            ->with('category')
            ->orderByDesc('updated_at');

        if ($request->filled('q')) {
            $bankQuery->where('content', 'like', '%' . $request->q . '%');
        }
        if ($request->filled('type')) {
            $bankQuery->where('type', $request->type);
        }
        if ($request->filled('category_id')) {
            $bankQuery->where('question_category_id', $request->category_id);
        }

        $bankQuestions = $bankQuery->paginate(15)->withQueryString();

        return view('exams.show', compact('exam', 'bankQuestions', 'usedIds'));
    }

    /**
     * Form ubah metadata ujian.
     */
    public function edit(Exam $exam)
    {
        return view('exams.form', compact('exam'));
    }

    /**
     * Perbarui metadata ujian (tidak mengubah soal).
     */
    public function update(Request $request, Exam $exam)
    {
        $data = $this->validateExam($request);

        $exam->update([
            'title' => $data['title'],
            'subject' => $data['subject'],
            'description' => $data['description'] ?? null,
            'duration_minutes' => $data['duration_minutes'],
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
            'token' => $data['token'] ?? null,
            'settings' => [
                'max_attempts' => $data['max_attempts'],
                'shuffle_questions' => (bool) ($data['shuffle_questions'] ?? true),
            ],
        ]);

        return redirect()->route('exams.show', $exam)
            ->with('success', 'Ujian diperbarui.');
    }

    /**
     * Tambah soal pilihan manual dari bank soal ke ujian.
     */
    public function addQuestions(Request $request, Exam $exam)
    {
        $request->validate([
            'question_ids' => 'required|array|min:1',
            'question_ids.*' => 'exists:questions,id',
        ]);

        if ($exam->status !== 'draft') {
            return back()->withErrors('Soal hanya bisa ditambah saat ujian masih draft.');
        }

        DB::transaction(function () use ($request, $exam) {
            $nextOrder = (int) $exam->examQuestions()->max('sort_order') + 1;

            foreach ($request->question_ids as $questionId) {
                $question = Question::findOrFail($questionId);
                if ($question->status !== 'active') {
                    continue;
                }
                $exam->examQuestions()->firstOrCreate(
                    ['question_id' => $question->id],
                    [
                        'sort_order' => $nextOrder++,
                        'weight' => $question->weight,
                        'question_version' => $question->version,
                    ]
                );
            }
        });

        return back()->with('success', 'Soal ditambahkan ke ujian.');
    }

    /**
     * Tambah soal acak (per kategori / tingkat kesulitan / jumlah).
     */
    public function addRandom(Request $request, Exam $exam)
    {
        $request->validate([
            'count' => 'required|integer|min:1|max:100',
            'category_id' => 'nullable|exists:question_categories,id',
            'difficulty' => 'nullable|in:mudah,sedang,sukar',
            'type' => 'nullable|in:' . implode(',', Question::MVP_TYPES),
        ]);

        if ($exam->status !== 'draft') {
            return back()->withErrors('Soal hanya bisa ditambah saat ujian masih draft.');
        }

        $usedIds = $exam->examQuestions()->pluck('question_id')->all();
        $query = Question::where('status', 'active')
            ->whereIn('type', Question::MVP_TYPES)
            ->whereNotIn('id', $usedIds);

        if ($request->filled('category_id')) {
            $query->where('question_category_id', $request->category_id);
        }
        if ($request->filled('difficulty')) {
            $query->where('difficulty', $request->difficulty);
        }
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        $picked = $query->inRandomOrder()->limit((int) $request->count)->get();

        if ($picked->isEmpty()) {
            return back()->withErrors('Tidak ada soal yang cocok dengan kriteria acak tersebut.');
        }

        DB::transaction(function () use ($exam, $picked) {
            $nextOrder = (int) $exam->examQuestions()->max('sort_order') + 1;
            foreach ($picked as $question) {
                $exam->examQuestions()->firstOrCreate(
                    ['question_id' => $question->id],
                    [
                        'sort_order' => $nextOrder++,
                        'weight' => $question->weight,
                        'question_version' => $question->version,
                    ]
                );
            }
        });

        return back()->with('success', $picked->count() . ' soal acak ditambahkan ke ujian.');
    }

    /**
     * Ubah bobot satu soal pada ujian ini.
     */
    public function updateWeight(Request $request, Exam $exam, int $examQuestionId)
    {
        $request->validate(['weight' => 'required|numeric|min:0.25|max:100']);

        if ($exam->status !== 'draft') {
            return back()->withErrors('Bobot hanya bisa diubah saat ujian masih draft.');
        }

        $eq = $exam->examQuestions()->findOrFail($examQuestionId);
        $eq->weight = $request->weight;
        $eq->save();

        return back()->with('success', 'Bobot soal diperbarui.');
    }

    /**
     * Lepas satu soal dari ujian (hanya saat draft; soal di bank soal
     * tidak dihapus).
     */
    public function removeQuestion(Exam $exam, int $examQuestionId)
    {
        if ($exam->status !== 'draft') {
            return back()->withErrors('Soal hanya bisa dilepas saat ujian masih draft.');
        }

        $exam->examQuestions()->where('id', $examQuestionId)->delete();

        return back()->with('success', 'Soal dilepas dari ujian.');
    }

    /**
     * Terbitkan ujian (draft → published). Minimal 1 soal.
     */
    public function publish(Exam $exam)
    {
        if ($exam->status !== 'draft') {
            return back()->withErrors('Hanya ujian draft yang bisa diterbitkan.');
        }
        if ($exam->examQuestions()->count() === 0) {
            return back()->withErrors('Ujian belum punya soal — tambahkan soal dulu.');
        }

        $exam->status = 'published';
        $exam->save();

        return back()->with('success', "Ujian \"{$exam->title}\" diterbitkan dan bisa dikerjakan siswa.");
    }

    /**
     * Tutup ujian (published → closed).
     */
    public function close(Exam $exam)
    {
        if ($exam->status !== 'published') {
            return back()->withErrors('Hanya ujian yang terbit yang bisa ditutup.');
        }

        $exam->status = 'closed';
        $exam->save();

        return back()->with('success', "Ujian \"{$exam->title}\" ditutup.");
    }

    /**
     * Daftar ujian untuk monitor (baca saja — untuk Pengawas, Kepsek,
     * Guru, Admin). Memilih ujian lalu masuk ke halaman monitornya.
     */
    public function monitorIndex()
    {
        $exams = Exam::withCount(['examQuestions', 'attempts'])
            ->whereIn('status', ['published', 'closed'])
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('exams.monitor-index', compact('exams'));
    }

    /**
     * Monitor attempt ujian (baca saja — untuk Pengawas, Guru, Admin).
     */
    public function monitor(Exam $exam)
    {
        $attempts = $exam->attempts()
            ->with('user')
            ->orderByDesc('started_at')
            ->paginate(25);

        $summary = [
            'total' => $exam->attempts()->count(),
            'started' => $exam->attempts()->where('status', 'started')->count(),
            'submitted' => $exam->attempts()->where('status', 'submitted')->count(),
            'graded' => $exam->attempts()->where('status', 'graded')->count(),
        ];

        return view('exams.monitor', compact('exam', 'attempts', 'summary'));
    }

    /**
     * Validasi metadata ujian.
     */
    protected function validateExam(Request $request): array
    {
        return $request->validate([
            'title' => 'required|string|max:255',
            'subject' => 'required|string|max:255',
            'description' => 'nullable|string',
            'duration_minutes' => 'required|integer|min:1|max:600',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after:starts_at',
            'token' => 'nullable|string|max:64',
            'max_attempts' => 'required|integer|min:1|max:10',
            'shuffle_questions' => 'nullable|boolean',
        ]);
    }
}
