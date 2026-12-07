<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Models\Exam;
use App\Services\DeviceBindingService;
use App\Services\ExamEngineService;
use Illuminate\Http\Request;

/**
 * Mesin ujian untuk siswa (v5 §6.2): daftar ujian, mulai attempt,
 * mengerjakan (autosave + timer server-side), resume, submit, hasil.
 * Timer dihitung server; klien hanya menampilkan hitung mundur.
 */
class ExamTakeController extends Controller
{
    public function __construct(
        protected ExamEngineService $engine,
        protected DeviceBindingService $devices,
    ) {
    }

    /**
     * Daftar ujian yang bisa dikerjakan siswa ini.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $exams = Exam::where('status', 'published')
            ->withCount('examQuestions')
            ->orderBy('starts_at')
            ->get();

        $attempts = Attempt::where('user_id', $user->id)
            ->get()
            ->groupBy('exam_id');

        return view('take.index', compact('exams', 'attempts'));
    }

    /**
     * Mulai ujian (atau lanjutkan attempt aktif — resume).
     */
    public function start(Request $request, Exam $exam)
    {
        $user = $request->user();

        if (! $exam->isOpenForStudents()) {
            return back()->withErrors('Ujian ini belum dibuka atau sudah ditutup.');
        }

        $activeAttempt = Attempt::where('user_id', $user->id)
            ->where('exam_id', $exam->id)
            ->where('status', 'started')
            ->first();

        if ($activeAttempt) {
            return redirect()->route('take.show', $activeAttempt);
        }

        $usedAttempts = Attempt::where('user_id', $user->id)
            ->where('exam_id', $exam->id)
            ->whereIn('status', ['submitted', 'graded'])
            ->count();

        if ($usedAttempts >= $exam->maxAttempts()) {
            return back()->withErrors('Batas percobaan ujian ini sudah habis.');
        }

        // Device binding (web: peringatan + log, bukan pemblokiran keras).
        $deviceCheck = $this->devices->checkAttemptDevice($user, $request);
        $fingerprint = $this->devices->fingerprintFromRequest($request);

        $attempt = $this->engine->startAttempt($exam, $user, $fingerprint, $request->ip());

        return redirect()->route('take.show', $attempt)
            ->with('device_warning', $deviceCheck['warning']);
    }

    /**
     * Halaman ujian (mengerjakan). Auto-submit bila waktu habis.
     */
    public function show(Request $request, Attempt $attempt)
    {
        $this->authorizeAttempt($request, $attempt);

        if ($attempt->status !== 'started') {
            return redirect()->route('take.result', $attempt);
        }

        if ($this->engine->autoSubmitIfExpired($attempt)) {
            return redirect()->route('take.result', $attempt)
                ->with('info', 'Waktu ujian habis — jawaban Anda dikumpulkan otomatis.');
        }

        $attempt = $attempt->fresh();
        $exam = $attempt->exam;
        $rows = $attempt->questionAttempts()->with('question.options')->get();
        $remaining = $this->engine->remainingSeconds($attempt);

        // Model tampilan per soal (opsi diacak deterministik; tanpa kunci).
        $display = [];
        foreach ($rows as $row) {
            $display[$row->question_id] = $this->engine->displayData($attempt, $row->question);
        }

        $deviceCheck = $this->devices->checkAttemptDevice($request->user(), $request);

        return view('take.show', compact('attempt', 'exam', 'rows', 'remaining', 'display', 'deviceCheck'));
    }

    /**
     * Autosave jawaban (dipanggil JS tiap 20–30 detik + saat pindah soal).
     * Idempotent; menolak bila attempt sudah habis waktunya.
     */
    public function save(Request $request, Attempt $attempt)
    {
        $this->authorizeAttempt($request, $attempt);

        $answers = $request->input('answers', []);
        if (! is_array($answers)) {
            $answers = [];
        }

        $result = $this->engine->saveAnswers($attempt, $answers);

        return response()->json([
            'saved' => $result['saved'],
            'expired' => $result['expired'],
            'remaining_seconds' => $result['remaining'],
        ]);
    }

    /**
     * Kumpulkan attempt (submit). Idempotent — submit ganda diarahkan
     * ke halaman hasil.
     */
    public function submit(Request $request, Attempt $attempt)
    {
        $this->authorizeAttempt($request, $attempt);

        if ($attempt->status !== 'started') {
            return redirect()->route('take.result', $attempt);
        }

        // Simpan dulu jawaban terakhir yang dikirim bersama submit.
        $answers = $request->input('answers', []);
        if (is_array($answers) && $answers !== []) {
            $this->engine->saveAnswers($attempt, $answers);
        }

        $attempt = $this->engine->submitAttempt($attempt->fresh());

        $message = $attempt->status === 'graded'
            ? 'Ujian dikumpulkan. Nilai Anda sudah terhitung.'
            : 'Ujian dikumpulkan. Esai Anda menunggu dinilai guru.';

        return redirect()->route('take.result', $attempt)->with('success', $message);
    }

    /**
     * Hasil attempt (nilai akhir + nilai per soal; kunci tidak ditampilkan).
     */
    public function result(Request $request, Attempt $attempt)
    {
        $this->authorizeAttempt($request, $attempt);

        if ($attempt->status === 'started') {
            return redirect()->route('take.show', $attempt);
        }

        $attempt->load(['exam', 'questionAttempts.question']);
        $pendingEssays = $attempt->gradingQueue()->where('status', 'pending')->count();

        return view('take.result', compact('attempt', 'pendingEssays'));
    }

    /**
     * Attempt hanya boleh diakses pemiliknya (atau guru/admin lewat
     * monitor, bukan lewat rute ini).
     */
    protected function authorizeAttempt(Request $request, Attempt $attempt): void
    {
        if ((int) $attempt->user_id !== (int) $request->user()->id) {
            abort(403, 'Attempt ini bukan milik Anda.');
        }
    }
}
