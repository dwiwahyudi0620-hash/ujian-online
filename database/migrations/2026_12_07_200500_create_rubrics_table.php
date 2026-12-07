<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Rubrik penilaian esai (v5 Tabel 10 & §3.8): guru menyusun rubrik
     * (kriteria + skor maks per kriteria + deskripsi tingkat skor) di bank
     * soal; rubrik dapat dipakai ulang antar ujian. Fondasi MVP — penilaian
     * manual dulu; model AI dihubungkan di Fase 2 tanpa mengubah struktur.
     */
    public function up(): void
    {
        Schema::create('rubrics', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rubrics');
    }
};
