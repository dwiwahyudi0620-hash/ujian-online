<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Kategori & tag pada soal (v5 §6.2): pencarian & filter bank soal
     * memakai kategori, tingkat kesukaran, dan tag.
     */
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->foreignId('question_category_id')->nullable()->after('difficulty')
                ->constrained('question_categories')->nullOnDelete();
            $table->json('tags')->nullable()->after('question_category_id');
            $table->index('question_category_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropForeign(['question_category_id']);
            $table->dropColumn(['question_category_id', 'tags']);
        });
    }
};
