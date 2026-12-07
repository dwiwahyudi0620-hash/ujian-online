<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\ExamSession;
use App\Models\Room;
use App\Models\SessionParticipant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Sesi ujian, ruangan & peserta (v5 §6.2 "Sesi & ruangan" & §6.7.1):
 * buat sesi (ujian + ruangan + jadwal + token), kelola peserta,
 * impor peserta dari CSV, dan daftar hadir.
 */
class SessionController extends Controller
{
    /**
     * Daftar sesi ujian.
     */
    public function index()
    {
        $sessions = ExamSession::with(['exam', 'room', 'creator'])
            ->withCount('participants')
            ->orderByDesc('starts_at')
            ->paginate(20);

        return view('sessions.index', compact('sessions'));
    }

    /**
     * Form buat sesi.
     */
    public function create()
    {
        $exams = Exam::whereIn('status', ['published', 'closed'])->orderBy('title')->get();
        $rooms = Room::orderBy('name')->get();

        return view('sessions.create', compact('exams', 'rooms'));
    }

    /**
     * Simpan sesi baru.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'exam_id' => 'required|exists:exams,id',
            'room_id' => 'required|exists:rooms,id',
            'name' => 'required|string|max:255',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after:starts_at',
            'status' => ['required', Rule::in(ExamSession::STATUSES)],
        ]);

        $session = ExamSession::create($data + ['created_by' => $request->user()->id]);

        return redirect()->route('sessions.show', $session)
            ->with('success', 'Sesi dibuat. Token sesi: '.$session->token);
    }

    /**
     * Detail sesi: peserta + daftar hadir + token.
     */
    public function show(ExamSession $session)
    {
        $session->load(['exam', 'room', 'creator']);
        $participants = $session->participants()->with('user')->orderBy('user_id')->paginate(50);

        return view('sessions.show', compact('session', 'participants'));
    }

    /**
     * Ubah status sesi (draft → active → closed).
     */
    public function updateStatus(Request $request, ExamSession $session)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(ExamSession::STATUSES)],
        ]);

        $session->update($data);

        return back()->with('success', 'Status sesi diubah menjadi '.$data['status'].'.');
    }

    /**
     * Tambah satu peserta (siswa yang sudah punya akun, dicari via email).
     */
    public function addParticipant(Request $request, ExamSession $session)
    {
        $data = $request->validate([
            'email' => 'required|email|exists:users,email',
        ]);

        $user = User::where('email', $data['email'])->firstOrFail();
        if ($user->role !== 'siswa') {
            return back()->withErrors('Hanya akun siswa yang bisa menjadi peserta sesi.');
        }

        SessionParticipant::firstOrCreate([
            'exam_session_id' => $session->id,
            'user_id' => $user->id,
        ]);

        return back()->with('success', 'Peserta '.$user->name.' ditambahkan.');
    }

    /**
     * Hapus peserta dari sesi.
     */
    public function removeParticipant(ExamSession $session, SessionParticipant $participant)
    {
        if ((int) $participant->exam_session_id !== (int) $session->id) {
            abort(404);
        }

        $participant->delete();

        return back()->with('success', 'Peserta dihapus dari sesi.');
    }

    /**
     * Tandai hadir / batalkan hadir satu peserta.
     */
    public function toggleAttendance(ExamSession $session, SessionParticipant $participant)
    {
        if ((int) $participant->exam_session_id !== (int) $session->id) {
            abort(404);
        }

        if ($participant->attendance === 'hadir') {
            $participant->attendance = 'belum';
            $participant->attendance_at = null;
            $participant->save();

            return back()->with('success', 'Kehadiran dibatalkan.');
        }

        $participant->markPresent();

        return back()->with('success', 'Peserta ditandai hadir.');
    }

    /**
     * Impor peserta dari CSV: kolom email,nama,rombel (baris pertama
     * header). Peserta dicocokkan berdasarkan email akun siswa yang
     * sudah ada — baris yang tidak cocok dilaporkan, bukan ditebak.
     */
    public function importParticipants(Request $request, ExamSession $session)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:2048',
        ]);

        $path = $request->file('file')->getRealPath();
        $handle = fopen($path, 'r');
        if (! $handle) {
            return back()->withErrors('Berkas CSV tidak bisa dibaca.');
        }

        $added = 0;
        $skipped = [];
        $line = 0;
        DB::transaction(function () use ($handle, $session, &$added, &$skipped, &$line) {
            while (($row = fgetcsv($handle)) !== false) {
                $line++;
                if ($line === 1) {
                    continue; // header: email,nama,rombel
                }
                $email = trim($row[0] ?? '');
                if ($email === '') {
                    continue;
                }
                $user = User::where('email', $email)->first();
                if (! $user || $user->role !== 'siswa') {
                    $skipped[] = $email.' (akun siswa tidak ditemukan)';
                    continue;
                }
                $created = SessionParticipant::firstOrCreate([
                    'exam_session_id' => $session->id,
                    'user_id' => $user->id,
                ]);
                if ($created->wasRecentlyCreated) {
                    $added++;
                }
            }
        });
        fclose($handle);

        $message = 'Impor selesai: '.$added.' peserta ditambahkan.';
        if ($skipped) {
            $message .= ' Dilewati '.count($skipped).': '.implode('; ', array_slice($skipped, 0, 10));
        }

        return back()->with('success', $message);
    }

    /**
     * Buat ulang token sesi.
     */
    public function regenerateToken(ExamSession $session)
    {
        $session->token = strtoupper(\Illuminate\Support\Str::random(6));
        $session->save();

        return back()->with('success', 'Token sesi baru: '.$session->token);
    }
}
