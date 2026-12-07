<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Jawaban per soal dalam satu attempt (v5 Tabel 10: question_attempts).
     * Urutan soal per siswa (sort_order) diacak saat attempt dimulai dan
     * disimpan di server — bukan di klien. question_version mencatat versi
     * soal yang dilihat siswa saat mengerjakan (dipakai re-grade §3.4).
     * max_score adalah bobot soal pada ujian ini saat attempt dimulai.
     */
    public function up(): void
    {
        Schema::create('question_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')->constrained('attempts')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->unsignedInteger('question_version')->default(1);
            $table->unsignedInteger('sort_order')->default(0);
            $table->json('answer')->nullable();
            $table->decimal('score', 8, 2)->nullable();
            $table->decimal('max_score', 8, 2)->default(1);
            $table->dateTime('graded_at')->nullable();
            $table->timestamps();

            $table->unique(['attempt_id', 'question_id']);
            $table->index(['attempt_id', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('question_attempts');
    }
};
