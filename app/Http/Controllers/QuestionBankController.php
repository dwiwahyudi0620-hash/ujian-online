<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreQuestionRequest;
use App\Models\Question;
use App\Models\QuestionCategory;
use App\Models\QuestionRevision;
use App\Models\QuestionVersion;
use App\Models\Rubric;
use App\Services\QuestionBank\ExcelImporter;
use App\Services\QuestionBank\ExcelTemplate;
use App\Services\QuestionBank\MoodleXmlImporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QuestionBankController extends Controller
{
    /**
     * Daftar soal + pencarian & filter (v5 §6.2).
     */
    public function index(Request $request)
    {
        $query = Question::with('category', 'creator')->orderByDesc('created_at');

        if ($request->filled('q')) {
            $query->where('content', 'like', '%'.$request->q.'%');
        }
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('category_id')) {
            $query->where('question_category_id', $request->category_id);
        }
        if ($request->filled('difficulty')) {
            $query->where('difficulty', $request->difficulty);
        }
        if ($request->filled('tag')) {
            $query->where('tags', 'like', '%'.$request->tag.'%');
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $questions = $query->paginate(15)->withQueryString();

        return view('bank-soal.index', [
            'questions' => $questions,
            'categories' => QuestionCategory::orderBy('name')->get(),
            'types' => Question::TYPE_LABELS,
            'filters' => $request->only(['q', 'type', 'category_id', 'difficulty', 'tag', 'status']),
            'counts' => [
                'total' => Question::count(),
                'active' => Question::where('status', 'active')->count(),
                'archived' => Question::where('status', 'archived')->count(),
                'need_regrade' => QuestionRevision::where('needs_regrade', true)
                    ->where('regrade_status', 'pending')->count(),
            ],
        ]);
    }

    /**
     * Ringkasan bank soal (boleh dibaca Kepsek — hanya angka, tanpa kunci).
     */
    public function summary()
    {
        $byType = Question::selectRaw('type, COUNT(*) as total')
            ->groupBy('type')->pluck('total', 'type');
        $byDifficulty = Question::selectRaw('difficulty, COUNT(*) as total')
            ->whereNotNull('difficulty')->groupBy('difficulty')->pluck('total', 'difficulty');
        $byCategory = QuestionCategory::withCount('questions')->orderByDesc('questions_count')->get();

        return view('bank-soal.summary', [
            'total' => Question::count(),
            'byType' => $byType,
            'byDifficulty' => $byDifficulty,
            'byCategory' => $byCategory,
            'archived' => Question::where('status', 'archived')->count(),
            'pendingRegrade' => QuestionRevision::where('needs_regrade', true)
                ->where('regrade_status', 'pending')->count(),
        ]);
    }

    public function create()
    {
        return view('bank-soal.form', [
            'question' => null,
            'categories' => QuestionCategory::orderBy('name')->get(),
            'rubrics' => Rubric::orderBy('title')->get(),
            'types' => Question::TYPE_LABELS,
            'mvpTypes' => Question::MVP_TYPES,
        ]);
    }

    public function store(StoreQuestionRequest $request)
    {
        $data = $this->buildDataFromRequest($request);

        $question = DB::transaction(function () use ($request, $data) {
            $question = Question::create([
                'type' => $request->type,
                'content' => $request->content,
                'payload' => $data['payload'],
                'answer_key' => $data['answer_key'],
                'weight' => $request->weight,
                'difficulty' => $request->difficulty,
                'status' => 'active',
                'created_by' => $request->user()->id,
                'question_category_id' => $request->question_category_id,
                'tags' => $this->parseTags($request->tags),
            ]);

            $this->applyOptions($question, $data['options']);

            return $question;
        });

        return redirect()->route('bank-soal.show', $question)
            ->with('success', 'Soal baru dibuat ('.Question::TYPE_LABELS[$question->type].'). Silakan periksa pratinjaunya.');
    }

    /**
     * Pratinjau soal persis tampilan ujian (opsi diacak tampilannya).
     */
    public function show(Question $question)
    {
        $question->load('options', 'category', 'creator');

        $displayOptions = $question->options->shuffle()->values();

        return view('bank-soal.show', [
            'question' => $question,
            'displayOptions' => $displayOptions,
            'pendingRevision' => $question->revisions()
                ->where('needs_regrade', true)->where('regrade_status', 'pending')->first(),
        ]);
    }

    public function edit(Question $question)
    {
        $question->load('options');

        return view('bank-soal.form', [
            'question' => $question,
            'categories' => QuestionCategory::orderBy('name')->get(),
            'rubrics' => Rubric::orderBy('title')->get(),
            'types' => Question::TYPE_LABELS,
            'mvpTypes' => Question::MVP_TYPES,
        ]);
    }

    /**
     * Ubah soal dengan kebijakan revisi v5 §3.4: versi lama tersimpan,
     * alasan wajib, perubahan kunci/bobot/pembatalan ditandai perlu re-grade.
     */
    public function update(StoreQuestionRequest $request, Question $question)
    {
        $question->load('options');
        $newData = $this->buildDataFromRequest($request);
        $oldSignature = $this->keySignature($question);
        $newSignature = $this->keySignatureFromData($request->type, $newData);

        $category = 'redaksi';
        if ($request->filled('status') && $request->status === 'archived' && $question->status !== 'archived') {
            $category = 'batal';
        } elseif ($oldSignature !== $newSignature) {
            $category = 'kunci';
        } elseif ((float) $request->weight !== (float) $question->weight) {
            $category = 'bobot';
        }

        $needsRegrade = in_array($category, QuestionRevision::REGRADE_CATEGORIES, true);

        DB::transaction(function () use ($request, $question, $newData, $category, $needsRegrade) {
            // 1. Simpan salinan versi lama (isi lama TIDAK pernah ditimpa).
            QuestionVersion::create([
                'question_id' => $question->id,
                'version' => $question->version,
                'type' => $question->type,
                'content' => $question->content,
                'payload' => $question->payload,
                'answer_key' => $question->answer_key,
                'options' => $question->options->map(fn ($o) => [
                    'label' => $o->label, 'content' => $o->content, 'is_correct' => $o->is_correct,
                ])->values()->all(),
                'weight' => $question->weight,
                'difficulty' => $question->difficulty,
                'status' => $question->status,
                'changed_by' => $request->user()->id,
                'change_reason' => $request->revision_reason,
            ]);

            // 2. Jejak audit revisi.
            QuestionRevision::create([
                'question_id' => $question->id,
                'version_from' => $question->version,
                'version_to' => $question->version + 1,
                'category' => $category,
                'reason' => $request->revision_reason,
                'revised_by' => $request->user()->id,
                'needs_regrade' => $needsRegrade,
                'regrade_status' => $needsRegrade ? 'pending' : 'na',
            ]);

            // 3. Terapkan perubahan sebagai versi baru.
            $question->update([
                'type' => $request->type,
                'content' => $request->content,
                'payload' => $newData['payload'],
                'answer_key' => $newData['answer_key'],
                'weight' => $request->weight,
                'difficulty' => $request->difficulty,
                'status' => $request->status ?? $question->status,
                'question_category_id' => $request->question_category_id,
                'tags' => $this->parseTags($request->tags),
                'version' => $question->version + 1,
            ]);

            $this->applyOptions($question, $newData['options']);
        });

        $message = 'Soal diperbarui menjadi versi '.($question->version + 1).' (kategori revisi: '.$category.').';
        if ($needsRegrade) {
            $message .= ' Perubahan ini DITANDAI perlu re-grade — mesin re-grade otomatis menyusul di minggu 6–8.';
        }

        return redirect()->route('bank-soal.show', $question)->with('success', $message);
    }

    /**
     * Riwayat versi & revisi soal.
     */
    public function versions(Question $question)
    {
        $question->load(['versions.changer', 'revisions.reviser']);

        return view('bank-soal.versions', ['question' => $question]);
    }

    /**
     * Arsipkan soal. Soal TIDAK dapat dihapus (v5 §3.4) — hanya diarsipkan,
     * agar riwayat ujian tetap utuh.
     */
    public function archive(Request $request, Question $question)
    {
        $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);

        DB::transaction(function () use ($request, $question) {
            QuestionVersion::create([
                'question_id' => $question->id,
                'version' => $question->version,
                'type' => $question->type,
                'content' => $question->content,
                'payload' => $question->payload,
                'answer_key' => $question->answer_key,
                'options' => $question->options->map(fn ($o) => [
                    'label' => $o->label, 'content' => $o->content, 'is_correct' => $o->is_correct,
                ])->values()->all(),
                'weight' => $question->weight,
                'difficulty' => $question->difficulty,
                'status' => $question->status,
                'changed_by' => $request->user()->id,
                'change_reason' => $request->reason,
            ]);
            QuestionRevision::create([
                'question_id' => $question->id,
                'version_from' => $question->version,
                'version_to' => $question->version + 1,
                'category' => 'batal',
                'reason' => $request->reason,
                'revised_by' => $request->user()->id,
                'needs_regrade' => true,
                'regrade_status' => 'pending',
            ]);
            $question->update(['status' => 'archived', 'version' => $question->version + 1]);
        });

        return redirect()->route('bank-soal.show', $question)
            ->with('success', 'Soal diarsipkan (versi '.($question->version + 1).'). Soal tidak dihapus agar riwayat ujian tetap utuh.');
    }

    /**
     * Pulihkan soal dari arsip.
     */
    public function restore(Request $request, Question $question)
    {
        $question->update(['status' => 'active']);

        return redirect()->route('bank-soal.show', $question)
            ->with('success', 'Soal dipulihkan ke status aktif.');
    }

    /**
     * Halaman impor (Moodle XML & Excel).
     */
    public function importForm()
    {
        return view('bank-soal.import');
    }

    public function importMoodle(Request $request, MoodleXmlImporter $importer)
    {
        $request->validate([
            'xml_file' => ['required', 'file', 'mimes:xml', 'max:51200'], // maks 50 MB
        ]);

        $content = file_get_contents($request->file('xml_file')->getRealPath());
        $result = $importer->import($content, $request->user()->id);

        return redirect()->route('bank-soal.import')
            ->with('import_result', $result)
            ->with('success', "Impor Moodle XML selesai: {$result['imported']} soal berhasil, {$result['skipped']} dilewati.");
    }

    public function importExcel(Request $request, ExcelImporter $importer)
    {
        $request->validate([
            'excel_file' => ['required', 'file', 'mimes:xlsx', 'max:10240'], // maks 10 MB
        ]);

        $result = $importer->import($request->file('excel_file')->getRealPath(), $request->user()->id);

        return redirect()->route('bank-soal.import')
            ->with('import_result', $result)
            ->with('success', "Impor Excel selesai: {$result['imported']} soal berhasil, {$result['skipped']} dilewati.");
    }

    /**
     * Unduh template Excel kosong untuk impor.
     */
    public function excelTemplate(ExcelTemplate $template)
    {
        $path = $template->saveToTemp();

        return response()->download($path, 'template-impor-bank-soal.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Bangun payload / answer_key / opsi dari input form, per jenis soal.
     *
     * @return array{payload: ?array, answer_key: ?array, options: array}
     */
    protected function buildDataFromRequest(Request $request): array
    {
        $type = $request->type;
        $payload = null;
        $answerKey = null;
        $options = [];

        switch ($type) {
            case 'pilihan_ganda':
            case 'pg_kompleks':
                $labels = ['A', 'B', 'C', 'D', 'E', 'F'];
                $correct = $type === 'pilihan_ganda'
                    ? [(int) $request->correct_option]
                    : array_map('intval', (array) $request->correct_options);
                foreach ((array) $request->options as $i => $opt) {
                    $options[] = [
                        'label' => $labels[$i] ?? (string) ($i + 1),
                        'content' => trim($opt['content'] ?? ''),
                        'is_correct' => in_array($i, $correct, true),
                        'sort_order' => $i,
                    ];
                }
                $payload = ['shuffle' => true];
                break;

            case 'menjodohkan':
                $pairs = [];
                foreach ((array) $request->pairs as $pair) {
                    $pairs[] = ['left' => trim($pair['left'] ?? ''), 'right' => trim($pair['right'] ?? '')];
                }
                $payload = ['pairs' => $pairs];
                break;

            case 'benar_salah':
                $answerKey = ['correct' => in_array($request->correct_bool, ['true', '1', 1, true], true)];
                break;

            case 'isian_singkat':
                $answers = array_values(array_filter(array_map('trim', preg_split('/[\r\n]+/', (string) $request->answers))));
                $answerKey = ['answers' => $answers];
                break;

            case 'esai':
                $payload = ['rubric_id' => $request->rubric_id ?: null];
                break;

            case 'numerik':
                $answerKey = [
                    'value' => (float) $request->numeric_value,
                    'tolerance' => (float) ($request->numeric_tolerance ?? 0),
                    'unit' => $request->numeric_unit ?: null,
                ];
                break;

            case 'kategorisasi':
                $categories = array_values(array_filter(array_map('trim', explode(',', (string) $request->categories))));
                $items = [];
                foreach ((array) $request->cat_items as $item) {
                    $items[] = ['text' => trim($item['text'] ?? ''), 'category' => trim($item['category'] ?? '')];
                }
                $payload = ['categories' => $categories, 'items' => $items];
                break;

            case 'mengurutkan':
                $items = array_values(array_filter(array_map('trim', (array) $request->order_items)));
                $payload = ['items' => $items];
                break;
        }

        return ['payload' => $payload, 'answer_key' => $answerKey, 'options' => $options];
    }

    /**
     * Terapkan opsi jawaban (PG / PG kompleks). Opsi diperbarui DI TEMPAT
     * berdasarkan urutan (sort_order) agar ID opsi STABIL — jawaban ujian
     * tersimpan sebagai ID opsi, sehingga ID yang berubah pada tiap revisi
     * akan merusak penilaian & re-grade (jawaban lama tak lagi cocok dengan
     * opsi baru). Opsi berlebih dihapus, yang kurang dibuat baru.
     */
    protected function applyOptions(Question $question, array $options): void
    {
        $existing = $question->options()->orderBy('sort_order')->get()->values();
        $keptIds = [];

        foreach ($options as $i => $opt) {
            if (($opt['content'] ?? '') === '') {
                continue;
            }
            $data = [
                'label' => $opt['label'],
                'content' => $opt['content'],
                'is_correct' => $opt['is_correct'],
                'sort_order' => $opt['sort_order'] ?? $i,
            ];
            if (isset($existing[$i])) {
                $existing[$i]->update($data);
                $keptIds[] = $existing[$i]->id;
            } else {
                $keptIds[] = $question->options()->create($data)->id;
            }
        }

        // Hapus opsi lama yang tidak lagi dipakai (mis. jumlah opsi berkurang).
        $question->options()->whereNotIn('id', $keptIds)->delete();
    }

    /**
     * Tanda tangan materi kunci soal yang tersimpan (untuk deteksi
     * perubahan kunci pada revisi).
     */
    protected function keySignature(Question $question): string
    {
        return md5(json_encode([
            'type' => $question->type,
            'payload' => $question->payload,
            'answer_key' => $question->answer_key,
            'options' => $question->options->map(fn ($o) => [$o->content, $o->is_correct])->values()->all(),
        ]));
    }

    protected function keySignatureFromData(string $type, array $data): string
    {
        return md5(json_encode([
            'type' => $type,
            'payload' => $data['payload'],
            'answer_key' => $data['answer_key'],
            'options' => array_map(fn ($o) => [$o['content'], $o['is_correct']], $data['options']),
        ]));
    }

    /**
     * Tag dipisah koma menjadi array.
     */
    protected function parseTags(?string $tags): ?array
    {
        if ($tags === null || trim($tags) === '') {
            return null;
        }
        $parsed = array_values(array_filter(array_map('trim', explode(',', $tags))));

        return $parsed === [] ? null : $parsed;
    }
}
