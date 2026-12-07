<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Metrik server berkala (v5 §6.7.3): satu baris per cuplikan
     * (tiap ±30 detik saat ujian). Nilai NULL berarti metrik itu
     * tidak dapat diukur — JANGAN diisi angka karangan.
     */
    public function up(): void
    {
        Schema::create('server_metrics', function (Blueprint $table) {
            $table->id();
            $table->dateTime('recorded_at');
            $table->decimal('cpu_total', 5, 2)->nullable();
            $table->decimal('load_1', 6, 2)->nullable();
            $table->decimal('load_5', 6, 2)->nullable();
            $table->decimal('load_15', 6, 2)->nullable();
            $table->decimal('mem_percent', 5, 2)->nullable();
            $table->decimal('disk_percent', 5, 2)->nullable();
            $table->bigInteger('uptime_seconds')->nullable();
            $table->decimal('temp_max', 5, 2)->nullable();
            $table->integer('php_fpm_active')->nullable();
            $table->integer('php_fpm_queued')->nullable();
            $table->boolean('redis_connected')->nullable();
            $table->decimal('request_rate', 8, 2)->nullable();
            $table->decimal('attempt_start_rate', 8, 2)->nullable();
            $table->decimal('error_5xx_rate', 5, 2)->nullable();
            $table->integer('p95_ms')->nullable();
            $table->string('source')->default('monitor'); // monitor, local
            $table->boolean('monitor_available')->default(false);
            $table->json('raw')->nullable();
            $table->timestamps();

            $table->index('recorded_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('server_metrics');
    }
};
