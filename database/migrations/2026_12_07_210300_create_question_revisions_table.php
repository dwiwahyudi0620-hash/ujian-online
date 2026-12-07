<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Jejak audit revisi soal terpakai (v5 §3.4, Tabel 10:
     * question_revisions). Kategori revisi: redaksi, kunci, bobot,
     * batal. Perubahan kunci/bobot/pembatalan menandai soal sebagai
     * "perlu re-grade" (status_regrade = pending); mesin re-grade
     * otomatisnya dibangun di minggu 6–8, di sini cukup ditandai
     * dan dicatat.
     */
    public function up(): void
    {
        Schema::create('question_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->unsignedInteger('version_from');
            $table->unsignedInteger('version_to');
            $table->string('category'); // redaksi, kunci, bobot, batal
            $table->text('reason');
            $table->foreignId('revised_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('needs_regrade')->default(false);
            $table->string('regrade_status')->default('na'); // na, pending, done
            $table->timestamps();

            $table->index(['question_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('question_revisions');
    }
};
