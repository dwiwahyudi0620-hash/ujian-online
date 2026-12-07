<?php

use App\Http\Controllers\CommandCenterController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\ExamBuilderController;
use App\Http\Controllers\ExamTakeController;
use App\Http\Controllers\GradingController;
use App\Http\Controllers\OfflineSyncController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuestionBankController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\SessionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Ringkasan bank soal — boleh dibaca Kepsek (hanya angka, tanpa kunci).
Route::middleware(['auth', 'bank-soal:super_admin,admin,guru,kepsek'])
    ->get('/bank-soal/ringkasan', [QuestionBankController::class, 'summary'])
    ->name('bank-soal.summary');

// Bank soal — hanya Super Admin, Admin, dan Guru (v5 §3.5 & §6.2).
Route::middleware(['auth', 'bank-soal:super_admin,admin,guru'])
    ->prefix('bank-soal')->name('bank-soal.')->group(function () {
        Route::get('/', [QuestionBankController::class, 'index'])->name('index');
        Route::get('/buat', [QuestionBankController::class, 'create'])->name('create');
        Route::post('/', [QuestionBankController::class, 'store'])->name('store');
        Route::get('/impor', [QuestionBankController::class, 'importForm'])->name('import');
        Route::post('/impor/moodle', [QuestionBankController::class, 'importMoodle'])->name('import.moodle');
        Route::post('/impor/excel', [QuestionBankController::class, 'importExcel'])->name('import.excel');
        Route::get('/template-excel', [QuestionBankController::class, 'excelTemplate'])->name('template.excel');
        Route::get('/{question}', [QuestionBankController::class, 'show'])->name('show');
        Route::get('/{question}/ubah', [QuestionBankController::class, 'edit'])->name('edit');
        Route::put('/{question}', [QuestionBankController::class, 'update'])->name('update');
        Route::get('/{question}/versi', [QuestionBankController::class, 'versions'])->name('versions');
        Route::post('/{question}/arsip', [QuestionBankController::class, 'archive'])->name('archive');
        Route::post('/{question}/pulihkan', [QuestionBankController::class, 'restore'])->name('restore');
    });

// Penyusun ujian — Super Admin, Admin, Guru (v5 §6.2).
Route::middleware(['auth', 'role:super_admin,admin,guru'])
    ->prefix('ujian')->name('exams.')->group(function () {
        Route::get('/', [ExamBuilderController::class, 'index'])->name('index');
        Route::get('/buat', [ExamBuilderController::class, 'create'])->name('create');
        Route::post('/', [ExamBuilderController::class, 'store'])->name('store');
        Route::get('/{exam}', [ExamBuilderController::class, 'show'])->name('show');
        Route::get('/{exam}/ubah', [ExamBuilderController::class, 'edit'])->name('edit');
        Route::put('/{exam}', [ExamBuilderController::class, 'update'])->name('update');
        Route::post('/{exam}/tambah-soal', [ExamBuilderController::class, 'addQuestions'])->name('add-questions');
        Route::post('/{exam}/tambah-acak', [ExamBuilderController::class, 'addRandom'])->name('add-random');
        Route::patch('/{exam}/soal/{examQuestionId}/bobot', [ExamBuilderController::class, 'updateWeight'])->name('update-weight');
        Route::delete('/{exam}/soal/{examQuestionId}', [ExamBuilderController::class, 'removeQuestion'])->name('remove-question');
        Route::post('/{exam}/terbitkan', [ExamBuilderController::class, 'publish'])->name('publish');
        Route::post('/{exam}/tutup', [ExamBuilderController::class, 'close'])->name('close');
    });

// Monitor attempt ujian (baca saja) — Pengawas, Guru, Admin, Super Admin, Kepsek.
Route::middleware(['auth', 'role:super_admin,admin,guru,pengawas,kepsek'])
    ->get('/monitor-ujian', [ExamBuilderController::class, 'monitorIndex'])
    ->name('exams.monitor-index');
Route::middleware(['auth', 'role:super_admin,admin,guru,pengawas'])
    ->get('/ujian/{exam}/monitor', [ExamBuilderController::class, 'monitor'])
    ->name('exams.monitor');

// Mengerjakan ujian — Siswa (v5 §6.2).
Route::middleware(['auth', 'role:siswa'])
    ->prefix('kerjakan')->name('take.')->group(function () {
        Route::get('/', [ExamTakeController::class, 'index'])->name('index');
        Route::post('/{exam}/mulai', [ExamTakeController::class, 'start'])->name('start');
        Route::get('/attempt/{attempt}', [ExamTakeController::class, 'show'])->name('show');
        Route::post('/attempt/{attempt}/simpan', [ExamTakeController::class, 'save'])->name('save');
        Route::post('/attempt/{attempt}/kumpul', [ExamTakeController::class, 'submit'])->name('submit');
        Route::get('/attempt/{attempt}/hasil', [ExamTakeController::class, 'result'])->name('result');
        // Sinkronisasi offline (§3.6).
        Route::get('/{exam}/paket', [OfflineSyncController::class, 'download'])->name('package');
        Route::get('/{exam}/offline', [OfflineSyncController::class, 'offlinePage'])->name('offline');
        Route::post('/{exam}/sinkron', [OfflineSyncController::class, 'sync'])->name('sync');
    });

// Penilaian esai — Super Admin, Admin, Guru (v5 §6.2).
Route::middleware(['auth', 'role:super_admin,admin,guru'])
    ->prefix('penilaian')->name('grading.')->group(function () {
        Route::get('/', [GradingController::class, 'index'])->name('index');
        Route::get('/{queue}', [GradingController::class, 'show'])->name('show');
        Route::post('/{queue}', [GradingController::class, 'store'])->name('store');
    });

// Re-grade revisi soal terpakai (§3.4) — Super Admin, Admin.
Route::middleware(['auth', 'role:super_admin,admin'])
    ->post('/penilaian/regrade/jalankan', [GradingController::class, 'regrade'])
    ->name('grading.regrade');

// Perangkat & device binding (v5 §3.7).
Route::middleware(['auth'])->group(function () {
    Route::post('/perangkat/daftarkan', [DeviceController::class, 'register'])->name('devices.register');
    Route::get('/perangkat/saya', [DeviceController::class, 'mine'])->name('devices.mine');
    Route::post('/perangkat/{device}/ganti', [DeviceController::class, 'requestSwitch'])->name('devices.switch');
    // Heartbeat + peristiwa perangkat (v5 §6.7.4 & §6.7.2).
    Route::post('/perangkat/heartbeat', [DeviceController::class, 'heartbeat'])->name('devices.heartbeat');
    Route::post('/perangkat/peristiwa', [DeviceController::class, 'event'])->name('devices.event');
});

// Ruangan ujian (v5 §6.2) — Super Admin, Admin, Guru (guru perlu
// membuat ruangan saat menyusun sesi ujiannya; pengawas hanya melihat
// ruangan yang ditugaskan kepadanya lewat Pusat Kendali).
Route::middleware(['auth', 'role:super_admin,admin,guru'])
    ->prefix('ruangan')->name('rooms.')->group(function () {
        Route::get('/', [RoomController::class, 'index'])->name('index');
        Route::get('/buat', [RoomController::class, 'create'])->name('create');
        Route::post('/', [RoomController::class, 'store'])->name('store');
        Route::post('/{room}/pengawas', [RoomController::class, 'assignSupervisor'])->name('assign-supervisor');
        Route::delete('/{room}/pengawas/{user}', [RoomController::class, 'removeSupervisor'])->name('remove-supervisor');
    });

// Sesi ujian, peserta & daftar hadir (v5 §6.2) — Super Admin, Admin, Guru.
Route::middleware(['auth', 'role:super_admin,admin,guru'])
    ->prefix('sesi')->name('sessions.')->group(function () {
        Route::get('/', [SessionController::class, 'index'])->name('index');
        Route::get('/buat', [SessionController::class, 'create'])->name('create');
        Route::post('/', [SessionController::class, 'store'])->name('store');
        Route::get('/{session}', [SessionController::class, 'show'])->name('show');
        Route::post('/{session}/status', [SessionController::class, 'updateStatus'])->name('status');
        Route::post('/{session}/peserta', [SessionController::class, 'addParticipant'])->name('add-participant');
        Route::delete('/{session}/peserta/{participant}', [SessionController::class, 'removeParticipant'])->name('remove-participant');
        Route::post('/{session}/peserta/{participant}/hadir', [SessionController::class, 'toggleAttendance'])->name('toggle-attendance');
        Route::post('/{session}/impor-peserta', [SessionController::class, 'importParticipants'])->name('import-participants');
        Route::post('/{session}/token-baru', [SessionController::class, 'regenerateToken'])->name('regenerate-token');
    });

// Pusat Kendali Ujian (v5 §6.7.1) — Admin, Guru, Pengawas, Teknisi, Kepsek.
Route::middleware(['auth', 'role:super_admin,admin,guru,pengawas,teknisi,kepsek'])
    ->prefix('pusat-kendali')->name('command-center.')->group(function () {
        Route::get('/', [CommandCenterController::class, 'index'])->name('index');
        Route::get('/data', [CommandCenterController::class, 'data'])->name('data');
        Route::get('/siswa/{attempt}', [CommandCenterController::class, 'student'])->name('student');
        Route::post('/peringatan/{alert}/selesai', [CommandCenterController::class, 'resolveAlert'])->name('resolve-alert');
    });

// Tindakan proktor (v5 §6.7.2) — Admin, Guru, Pengawas.
Route::middleware(['auth', 'role:super_admin,admin,guru,pengawas'])
    ->prefix('pusat-kendali')->name('command-center.')->group(function () {
        Route::post('/attempt/{attempt}/kunci', [CommandCenterController::class, 'lockAttempt'])->name('lock');
        Route::post('/attempt/{attempt}/buka', [CommandCenterController::class, 'unlockAttempt'])->name('unlock');
        Route::post('/attempt/{attempt}/pesan', [CommandCenterController::class, 'sendMessage'])->name('message');
        Route::post('/attempt/{attempt}/catatan', [CommandCenterController::class, 'addNote'])->name('note');
    });

// Halaman attempt terkunci + pesan proktor untuk siswa (v5 §6.7.2).
Route::middleware(['auth', 'role:siswa'])
    ->prefix('kerjakan')->name('take.')->group(function () {
        Route::get('/attempt/{attempt}/terkunci', [ExamTakeController::class, 'locked'])->name('locked');
        Route::get('/attempt/{attempt}/pesan', [ExamTakeController::class, 'messages'])->name('messages');
    });
Route::middleware(['auth', 'role:super_admin,admin'])
    ->prefix('perangkat')->name('devices.')->group(function () {
        Route::get('/', [DeviceController::class, 'index'])->name('index');
        Route::post('/pengajuan/{binding}/setujui', [DeviceController::class, 'approve'])->name('approve');
        Route::post('/pengajuan/{binding}/tolak', [DeviceController::class, 'reject'])->name('reject');
    });

require __DIR__.'/auth.php';
