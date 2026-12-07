<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Waktu jawaban terakhir disimpan per soal — dipakai deteksi
     * anomali "jawaban sangat cepat" (v5 §6.7.2) di AnomalyService.
     */
    public function up(): void
    {
        Schema::table('question_attempts', function (Blueprint $table) {
            $table->dateTime('answered_at')->nullable()->after('answer');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('question_attempts', function (Blueprint $table) {
            $table->dropColumn('answered_at');
        });
    }
};
