<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Kerangka attempt (v5 Tabel 10 & §6.4): satu baris per siswa per ujian.
     * Timer dihitung server (started_at/finished_at); status mengikuti alur
     * mulai → kumpul → dinilai. device_token + ip_address untuk jejak
     * perangkat (device binding §3.7) dan deteksi login ganda.
     */
    public function up(): void
    {
        Schema::create('attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('finished_at')->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->string('status')->default('started'); // started, submitted, graded, locked
            $table->string('device_token')->nullable();
            $table->string('ip_address')->nullable();
            $table->decimal('score', 8, 2)->nullable();
            $table->timestamps();

            $table->index(['exam_id', 'status']);
            $table->index(['user_id', 'exam_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attempts');
    }
};
