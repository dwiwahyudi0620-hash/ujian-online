<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Antrean penilaian esai (v5 Tabel 10 & §3.8): jawaban esai masuk antrean
     * untuk dinilai. MVP: penilaian manual oleh guru (graded_by/graded_at).
     * Fase 2: model vision-language mengisi ai_result (skor awal per kriteria
     * + alasan) untuk disahkan guru — tanpa mengubah struktur tabel ini.
     */
    public function up(): void
    {
        Schema::create('grading_queue', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')->constrained('attempts')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->string('status')->default('pending'); // pending, processing, graded, failed
            $table->json('answer_payload');
            $table->json('ai_result')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('graded_at')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index(['attempt_id', 'question_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('grading_queue');
    }
};
