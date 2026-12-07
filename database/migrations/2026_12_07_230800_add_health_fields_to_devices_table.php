<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Status kesehatan perangkat (v5 §6.7.4): baterai, jaringan, versi
     * aplikasi, status aplikasi depan/latar, jumlah pindah aplikasi,
     * dan deteksi root — diperbarui lewat heartbeat perangkat.
     * Yang dipantau hanya status terkait ujian, BUKAN isi HP siswa.
     */
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->unsignedTinyInteger('battery_level')->nullable()->after('last_seen_at');
            $table->string('network_type', 32)->nullable()->after('battery_level');
            $table->string('app_version', 32)->nullable()->after('network_type');
            $table->string('app_state', 16)->nullable()->after('app_version');
            $table->unsignedInteger('switch_count')->default(0)->after('app_state');
            $table->boolean('is_rooted')->default(false)->after('switch_count');
            $table->dateTime('last_heartbeat_at')->nullable()->after('is_rooted');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropColumn([
                'battery_level', 'network_type', 'app_version', 'app_state',
                'switch_count', 'is_rooted', 'last_heartbeat_at',
            ]);
        });
    }
};
