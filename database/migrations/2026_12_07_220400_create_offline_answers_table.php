<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Jawaban offline yang masuk lewat antrean sinkronisasi (v5 Tabel 10:
     * offline_answers, §3.6). Satu baris per attempt per soal (idempotent —
     * jawaban yang sama tidak tercatat ganda; kirim ulang menimpa baris
     * yang sama). client_saved_at adalah waktu jawaban disimpan di
     * perangkat; server memverifikasinya terhadap jadwal ujian.
     */
    public function up(): void
    {
        Schema::create('offline_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')->constrained('attempts')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->json('answer_payload');
            $table->dateTime('client_saved_at');
            $table->dateTime('received_at')->nullable();
            $table->string('status')->default('pending'); // pending, synced, rejected
            $table->timestamps();

            $table->unique(['attempt_id', 'question_id']);
            $table->index(['attempt_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('offline_answers');
    }
};
