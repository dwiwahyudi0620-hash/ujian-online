<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Models\Attempt;
use App\Models\ProctorMessage;
use App\Services\AnomalyService;
use App\Services\CommandCenterService;
use Illuminate\Http\Request;

/**
 * Pusat Kendali Ujian (v5 §6.7.1): satu layar hari-H dengan tiga
 * panel (ujian, server, perangkat) + daftar peringatan aktif dan
 * tindakan proktor (kunci attempt, kirim pesan, catat kejadian).
 */
class CommandCenterController extends Controller
{
    public function __construct(
        protected CommandCenterService $center,
        protected AnomalyService $anomaly,
    ) {
    }

    /**
     * Halaman Pusat Kendali (panel sesuai peran).
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $data = $this->center->dashboard($user);

        return view('command-center.index', compact('data'));
    }

    /**
     * Data JSON untuk polling (tiap 10–30 detik). Sekaligus memicu
     * evaluasi anomali attempt yang sedang berjalan (murah, MVP).
     */
    public function data(Request $request)
    {
        $user = $request->user();

        $this->anomaly->resolveStale();

        $activeAttempts = Attempt::where('status', 'started')
            ->when($user->role === 'pengawas', function ($q) use ($user) {
                $examIds = $this->center->visibleExamIds($user) ?? [];
                $q->whereIn('exam_id', $examIds);
            })
            ->when($user->role === 'guru', function ($q) use ($user) {
                $examIds = $this->center->visibleExamIds($user) ?? [];
                $q->whereIn('exam_id', $examIds);
            })
            ->limit(50)->get();

        foreach ($activeAttempts as $attempt) {
            $this->anomaly->evaluateAttempt($attempt);
            $this->anomaly->evaluateIdenticalPatterns($attempt->exam_id);
        }

        // Peringatan perangkat offline > 5 menit saat ujian berjalan.
        $this->checkOfflineDevices();

        return response()->json($this->center->dashboard($user));
    }

    /**
     * Detail satu siswa/attempt untuk proktor.
     */
    public function student(Request $request, Attempt $attempt)
    {
        $this->authorizeStudentView($request, $attempt);

        $detail = $this->center->studentDetail($attempt);

        return view('command-center.student', compact('detail', 'attempt'));
    }

    /**
     * Kunci attempt (proktor). Siswa tidak dapat lanjut sampai dibuka.
     */
    public function lockAttempt(Request $request, Attempt $attempt)
    {
        $this->authorizeStudentAction($request, $attempt);

        $data = $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        if ($attempt->status !== 'started') {
            return back()->withErrors('Attempt ini sudah tidak berjalan (status: '.$attempt->status.').');
        }

        $attempt->lock($request->user(), $data['reason']);

        Alert::raise(
            'ujian', 'waspada',
            'Attempt dikunci proktor: '.($attempt->user?->name ?? ('siswa #'.$attempt->user_id)),
            'Attempt #'.$attempt->id.' dikunci oleh '.$request->user()->name.'. Alasan: '.$data['reason'],
            'attempt', $attempt->id
        );

        return back()->with('success', 'Attempt dikunci. Siswa tidak dapat melanjutkan sampai dibuka kembali.');
    }

    /**
     * Buka kembali attempt yang dikunci.
     */
    public function unlockAttempt(Request $request, Attempt $attempt)
    {
        $this->authorizeStudentAction($request, $attempt);

        if (! $attempt->isLocked()) {
            return back()->withErrors('Attempt ini tidak sedang dikunci.');
        }

        $attempt->unlock();

        Alert::where('type', 'ujian')->where('status', 'aktif')
            ->where('related_type', 'attempt')->where('related_id', $attempt->id)
            ->where('title', 'like', 'Attempt dikunci proktor%')
            ->each(fn ($a) => $a->resolve($request->user(), 'Attempt dibuka kembali oleh proktor.'));

        return back()->with('success', 'Attempt dibuka kembali. Siswa dapat melanjutkan ujian.');
    }

    /**
     * Kirim pesan ke perangkat siswa (tampil di halaman ujian siswa).
     */
    public function sendMessage(Request $request, Attempt $attempt)
    {
        $this->authorizeStudentAction($request, $attempt);

        $data = $request->validate([
            'message' => 'required|string|max:500',
        ]);

        ProctorMessage::create([
            'attempt_id' => $attempt->id,
            'user_id' => $attempt->user_id,
            'exam_session_id' => $request->input('exam_session_id'),
            'created_by' => $request->user()->id,
            'message' => $data['message'],
        ]);

        return back()->with('success', 'Pesan terkirim ke perangkat siswa.');
    }

    /**
     * Catat kejadian (proktor): simpan sebagai peringatan info.
     */
    public function addNote(Request $request, Attempt $attempt)
    {
        $this->authorizeStudentAction($request, $attempt);

        $data = $request->validate([
            'note' => 'required|string|max:1000',
        ]);

        Alert::create([
            'type' => 'ujian',
            'level' => 'info',
            'title' => 'Catatan proktor: '.($attempt->user?->name ?? ('siswa #'.$attempt->user_id)),
            'detail' => $data['note'].' (dicatat oleh '.$request->user()->name.', attempt #'.$attempt->id.')',
            'related_type' => 'attempt',
            'related_id' => $attempt->id,
            'status' => 'aktif',
        ]);

        return back()->with('success', 'Kejadian dicatat.');
    }

    /**
     * Selesaikan satu peringatan aktif.
     */
    public function resolveAlert(Request $request, Alert $alert)
    {
        $data = $request->validate([
            'action' => 'nullable|string|max:500',
        ]);

        $alert->resolve($request->user(), $data['action'] ?? null);

        return back()->with('success', 'Peringatan ditandai selesai.');
    }

    /**
     * Perangkat offline > 5 menit saat pemiliknya sedang ujian →
     * peringatan waspada (didupel oleh Alert::raise).
     */
    protected function checkOfflineDevices(): void
    {
        $activeAttempts = Attempt::where('status', 'started')
            ->with('user.devices')
            ->limit(100)->get();

        foreach ($activeAttempts as $attempt) {
            foreach ($attempt->user->devices ?? [] as $device) {
                if (! $device->isOfflineLong()) {
                    continue;
                }
                Alert::raise(
                    'perangkat', 'waspada',
                    'Perangkat offline > 5 menit saat ujian: '.($attempt->user?->name ?? ('siswa #'.$attempt->user_id)),
                    'Perangkat '.($device->device_name ?? $device->device_id).' terakhir terlihat '.$device->last_seen_at?->format('H:i:s').' saat attempt #'.$attempt->id.' masih berjalan.',
                    'device', $device->id
                );
            }
        }
    }

    /**
     * Pengawas hanya boleh melihat attempt pada ujian di ruangannya;
     * guru hanya ujian yang ia susun; teknisi/kepsek tidak boleh
     * membuka detail siswa.
     */
    protected function authorizeStudentView(Request $request, Attempt $attempt): void
    {
        $user = $request->user();

        if (in_array($user->role, ['super_admin', 'admin'], true)) {
            return;
        }
        if ($user->role === 'guru' && (int) $attempt->exam->created_by === (int) $user->id) {
            return;
        }
        if ($user->role === 'pengawas') {
            $examIds = $this->center->visibleExamIds($user) ?? [];
            if (in_array($attempt->exam_id, $examIds, true)) {
                return;
            }
        }

        abort(403, 'Anda tidak berhak melihat detail siswa ini.');
    }

    /**
     * Tindakan proktor (kunci/buka/pesan/catat): Admin, Super Admin,
     * Guru penyusun ujian, dan Pengawas ruangannya.
     */
    protected function authorizeStudentAction(Request $request, Attempt $attempt): void
    {
        $this->authorizeStudentView($request, $attempt);
    }
}
