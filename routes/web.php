<?php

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

require __DIR__.'/auth.php';
