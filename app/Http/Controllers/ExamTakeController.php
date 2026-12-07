<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Models\Exam;
use App\Models\ProctorMessage;
use App\Models\SessionParticipant;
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

        // Attempt yang dikunci proktor: tampilkan halaman terkunci,
        // bukan memulai ulang.
        $lockedAttempt = Attempt::where('user_id', $user->id)
            ->where('exam_id', $exam->id)
            ->where('status', 'locked')
            ->first();

        if ($lockedAttempt) {
            return redirect()->route('take.locked', $lockedAttempt);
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

        // Kehadiran otomatis: peserta sesi aktif ujian ini ditandai hadir.
        SessionParticipant::where('user_id', $user->id)
            ->whereHas('session', function ($q) use ($exam) {
                $q->where('exam_id', $exam->id)->where('status', 'active');
            })
            ->where('attendance', 'belum')
            ->get()
            ->each(fn ($p) => $p->markPresent());

        return redirect()->route('take.show', $attempt)
            ->with('device_warning', $deviceCheck['warning']);
    }

    /**
     * Halaman attempt terkunci proktor (v5 §6.7.2).
     */
    public function locked(Request $request, Attempt $attempt)
    {
        $this->authorizeAttempt($request, $attempt);

        if (! $attempt->isLocked()) {
            return redirect()->route('take.show', $attempt);
        }

        $messages = $attempt->proctorMessages()->with('sender')->limit(10)->get();

        return view('take.locked', compact('attempt', 'messages'));
    }

    /**
     * Pesan proktor yang belum dibaca (dipoll JS di halaman ujian).
     * Pesan ditandai sudah dibaca saat diambil.
     */
    public function messages(Request $request, Attempt $attempt)
    {
        $this->authorizeAttempt($request, $attempt);

        $messages = ProctorMessage::where('attempt_id', $attempt->id)
            ->where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->with('sender')
            ->orderBy('created_at')
            ->get();

        $messages->each(fn ($m) => $m->update(['read_at' => now()]));

        return response()->json([
            'messages' => $messages->map(fn ($m) => [
                'at' => $m->created_at->format('H:i:s'),
                'from' => $m->sender?->name ?? 'Proktor',
                'message' => $m->message,
            ])->all(),
        ]);
    }

    /**
     * Halaman ujian (mengerjakan). Auto-submit bila waktu habis.
     */
    public function show(Request $request, Attempt $attempt)
    {
        $this->authorizeAttempt($request, $attempt);

        // Attempt dikunci proktor: siswa tidak dapat lanjut sampai dibuka.
        if ($attempt->isLocked()) {
            return redirect()->route('take.locked', $attempt);
        }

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

        // Pesan proktor yang belum dibaca — tampil di halaman ujian.
        $messages = ProctorMessage::where('attempt_id', $attempt->id)
            ->where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->with('sender')
            ->orderBy('created_at')
            ->get();
        $messages->each(fn ($m) => $m->update(['read_at' => now()]));

        return view('take.show', compact('attempt', 'exam', 'rows', 'remaining', 'display', 'deviceCheck', 'messages'));
    }

    /**
     * Autosave jawaban (dipanggil JS tiap 20–30 detik + saat pindah soal).
     * Idempotent; menolak bila attempt sudah habis waktunya.
     */
    public function save(Request $request, Attempt $attempt)
    {
        $this->authorizeAttempt($request, $attempt);

        // Attempt dikunci proktor: tolak autosave (HTTP 423).
        if ($attempt->isLocked()) {
            return response()->json(['error' => 'locked', 'message' => 'Attempt dikunci proktor.'], 423);
        }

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

        // Attempt dikunci proktor: tidak bisa dikumpulkan sampai dibuka.
        if ($attempt->isLocked()) {
            return redirect()->route('take.locked', $attempt);
        }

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
