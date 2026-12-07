<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Paket soal offline terenkripsi (v5 Tabel 10: exam_packages, §3.6).
     * Satu paket per siswa per ujian per token: berisi soal TANPA kunci,
     * dienkripsi AES dengan kunci turunan token + sidik perangkat.
     * package_hash adalah hash SHA-256 isi paket (plaintext) untuk
     * verifikasi integritas saat jawaban disinkronkan.
     */
    public function up(): void
    {
        Schema::create('exam_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('token', 64);
            $table->string('device_fingerprint', 64);
            $table->longText('package_data'); // IV + ciphertext (base64)
            $table->string('package_hash', 64); // sha256 plaintext
            $table->dateTime('downloaded_at')->nullable();
            $table->string('status')->default('downloaded'); // downloaded, synced, expired
            $table->timestamps();

            $table->unique(['exam_id', 'user_id', 'token']);
            $table->index(['user_id', 'exam_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exam_packages');
    }
};
