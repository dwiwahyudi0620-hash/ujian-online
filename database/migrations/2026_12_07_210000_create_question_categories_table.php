<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Kategori bank soal (v5 §6.2, Tabel 10: question_banks, categories).
     * Kategori per mapel/kelas, mendukung subkategori lewat parent_id.
     */
    public function up(): void
    {
        Schema::create('question_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('subject')->nullable(); // mapel, mis. Informatika, KKA
            $table->text('description')->nullable();
            $table->foreignId('parent_id')->nullable()->constrained('question_categories')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('subject');
            $table->index('parent_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('question_categories');
    }
};
