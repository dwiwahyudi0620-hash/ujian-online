<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Peserta sesi + daftar hadir (v5 §6.2 "Sesi & ruangan"): satu baris
     * per siswa per sesi. Kehadiran ditandai proktor atau otomatis saat
     * siswa memulai attempt pada ujian sesi tersebut.
     */
    public function up(): void
    {
        Schema::create('session_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_session_id')->constrained('exam_sessions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('attendance')->default('belum'); // belum, hadir
            $table->dateTime('attendance_at')->nullable();
            $table->timestamps();

            $table->unique(['exam_session_id', 'user_id']);
            $table->index(['exam_session_id', 'attendance']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('session_participants');
    }
};
