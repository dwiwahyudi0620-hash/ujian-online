<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Services\DeviceBindingService;
use App\Services\OfflinePackageService;
use Illuminate\Http\Request;

/**
 * Sinkronisasi offline (v5 §3.6): unduh paket soal terenkripsi,
 * halaman ujian offline, dan kirim jawaban offline (sinkronisasi).
 */
class OfflineSyncController extends Controller
{
    public function __construct(
        protected OfflinePackageService $packages,
        protected DeviceBindingService $devices,
    ) {
    }

    /**
     * Unduh paket soal terenkripsi untuk ujian ini (per token).
     * Paket berisi soal TANPA kunci; kunci turunan token + sidik perangkat.
     */
    public function download(Request $request, Exam $exam)
    {
        $user = $request->user();

        if (! $exam->isOpenForStudents()) {
            return response()->json(['error' => 'Ujian ini belum dibuka atau sudah ditutup.'], 403);
        }

        $fingerprint = $this->devices->fingerprintFromRequest($request);
        $package = $this->packages->buildPackage($exam, $user, $fingerprint);

        return response()->json($package);
    }

    /**
     * Halaman ujian offline (memuat paket dari localStorage, dekripsi
     * di browser, kerjakan tanpa jaringan, sinkron saat online).
     */
    public function offlinePage(Request $request, Exam $exam)
    {
        $user = $request->user();

        if ($exam->status !== 'published') {
            return back()->withErrors('Ujian ini belum diterbitkan.');
        }

        $fingerprint = $this->devices->fingerprintFromRequest($request);

        return view('offline.show', compact('exam', 'fingerprint'));
    }

    /**
     * Terima jawaban offline (sinkronisasi). Memverifikasi hash paket,
     * menerapkan jawaban secara idempotent, dan (bila diminta)
     * mengumpulkan attempt.
     */
    public function sync(Request $request, Exam $exam)
    {
        $user = $request->user();

        $data = $request->validate([
            'token' => 'required|string|max:64',
            'answers' => 'required|array',
            'answers.*.question_id' => 'required|integer',
            // Jawaban boleh bertipe apa pun (string/angka/array/bool) sesuai
            // jenis soal; aturan 'nullable' tanpa tipe agar tidak dibuang
            // validator (validated() hanya mengembalikan field yang punya aturan).
            'answers.*.answer' => 'nullable',
            'answers.*.client_saved_at' => 'nullable|date',
            'started_at' => 'nullable|date',
            'submit' => 'nullable|boolean',
        ]);

        $fingerprint = $this->devices->fingerprintFromRequest($request);

        $result = $this->packages->syncAnswers(
            $exam,
            $user,
            $data['token'],
            $fingerprint,
            $data['answers'],
            $data['started_at'] ?? null,
            (bool) ($data['submit'] ?? false)
        );

        if (! $result['ok']) {
            return response()->json($result, 422);
        }

        return response()->json($result);
    }
}
