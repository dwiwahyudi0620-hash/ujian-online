<?php

use App\Http\Controllers\DeviceController;
use App\Http\Controllers\ExamBuilderController;
use App\Http\Controllers\ExamTakeController;
use App\Http\Controllers\GradingController;
use App\Http\Controllers\OfflineSyncController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuestionBankController;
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
});
Route::middleware(['auth', 'role:super_admin,admin'])
    ->prefix('perangkat')->name('devices.')->group(function () {
        Route::get('/', [DeviceController::class, 'index'])->name('index');
        Route::post('/pengajuan/{binding}/setujui', [DeviceController::class, 'approve'])->name('approve');
        Route::post('/pengajuan/{binding}/tolak', [DeviceController::class, 'reject'])->name('reject');
    });

require __DIR__.'/auth.php';
