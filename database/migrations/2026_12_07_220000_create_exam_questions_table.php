<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Kaitan ujian ↔ soal (v5 Tabel 10: exam_questions). Urutan dasar soal
     * dalam ujian, bobot per ujian (boleh berbeda dari bobot bank soal),
     * dan versi soal yang dipakai saat soal ditambahkan ke ujian — dipakai
     * Question::usedInExams() untuk menandai soal terpakai.
     */
    public function up(): void
    {
        Schema::create('exam_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->decimal('weight', 8, 2)->default(1);
            $table->unsignedInteger('question_version')->default(1);
            $table->timestamps();

            $table->unique(['exam_id', 'question_id']);
            $table->index(['exam_id', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exam_questions');
    }
};
