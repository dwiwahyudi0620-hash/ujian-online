<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Kriteria rubrik (v5 Tabel 10 & §3.8): satu kriteria = satu baris.
     * Bobot + skor maks per kriteria; descriptors (JSON) berisi deskripsi
     * singkat tiap tingkat skor — dipakai penilai manual (MVP) dan model
     * AI (Fase 2) sebagai acuan penilaian.
     */
    public function up(): void
    {
        Schema::create('rubric_criteria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rubric_id')->constrained('rubrics')->cascadeOnDelete();
            $table->string('criterion');
            $table->decimal('weight', 5, 2)->default(1);
            $table->decimal('max_score', 8, 2);
            $table->json('descriptors')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['rubric_id', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rubric_criteria');
    }
};
