<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Perangkat siswa (v5 Tabel 10: devices, §3.7). device_id adalah
     * pengenal perangkat dari klien (UUID yang disimpan di perangkat);
     * status active = perangkat terikat saat ini atau perangkat yang
     * dikenal; pending = perangkat baru yang menunggu persetujuan
     * pengikatan; blocked = perangkat yang diblokir admin.
     */
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('device_id', 64);
            $table->string('device_name')->nullable();
            $table->text('user_agent')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('status')->default('active'); // active, pending, blocked
            $table->dateTime('last_seen_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'device_id']);
            $table->index(['user_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
