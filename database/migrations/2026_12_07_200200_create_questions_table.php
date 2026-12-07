<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Kerangka soal (v5 Tabel 10 & §3.1): type mencakup 14 jenis soal
     * (PG, PG kompleks, menjodohkan, B/S, isian singkat, esai, numerik,
     * kategorisasi, mengurutkan, menyusun kata, diagram berlabel, cloze,
     * seret & letakkan, soal berbasis kode). Payload JSON menampung
     * opsi/pasangan/rumpang/rubrik per jenis. Versi soal disimpan untuk
     * kebijakan revisi (§3.4) — isi lama tidak pernah ditimpa.
     */
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->string('type');
            $table->text('content');
            $table->json('payload')->nullable();
            $table->json('answer_key')->nullable();
            $table->decimal('weight', 8, 2)->default(1);
            $table->string('difficulty')->nullable(); // mudah, sedang, sukar
            $table->unsignedInteger('version')->default(1);
            $table->string('status')->default('active'); // active, archived
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('type');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('questions');
    }
};
