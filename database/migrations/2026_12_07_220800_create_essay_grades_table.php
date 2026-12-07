<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Penilaian esai per rubrik (v5 Tabel 10: essay_grades, §6.2).
     * Satu baris per entri antrean penilaian yang sudah dinilai guru:
     * skor total, skor maks, rincian skor per kriteria rubrik, komentar.
     */
    public function up(): void
    {
        Schema::create('essay_grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grading_queue_id')->unique()->constrained('grading_queue')->cascadeOnDelete();
            $table->foreignId('grader_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('score', 8, 2);
            $table->decimal('max_score', 8, 2);
            $table->json('criteria_scores')->nullable();
            $table->text('comment')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('essay_grades');
    }
};
