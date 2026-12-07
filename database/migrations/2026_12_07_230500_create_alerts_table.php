<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Peringatan aktif Pusat Kendali (v5 §6.7.1): ujian, server, dan
     * perangkat, dengan tingkat info / waspada / kritis. Satu peringatan
     * aktif per (type, related_type, related_id) — dideduplikasi oleh
     * AnomalyService / ServerMetricsService, bukan oleh basis data.
     */
    public function up(): void
    {
        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->string('type'); // ujian, server, perangkat
            $table->string('level'); // info, waspada, kritis
            $table->string('title');
            $table->text('detail')->nullable();
            $table->string('related_type')->nullable();
            $table->unsignedBigInteger('related_id')->nullable();
            $table->string('status')->default('aktif'); // aktif, selesai
            $table->text('action_taken')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'level']);
            $table->index(['related_type', 'related_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alerts');
    }
};
