<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Riwayat versi soal (v5 §3.4, Tabel 10: question_versions).
     * Isi soal lama TIDAK pernah ditimpa — setiap revisi menyimpan
     * salinan lengkap versi lama (termasuk opsi jawaban) beserta
     * siapa, kapan, dan mengapa berubah.
     */
    public function up(): void
    {
        Schema::create('question_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->unsignedInteger('version'); // nomor versi yang disimpan
            $table->string('type');
            $table->text('content');
            $table->json('payload')->nullable();
            $table->json('answer_key')->nullable();
            $table->json('options')->nullable(); // salinan opsi (PG / PG kompleks)
            $table->decimal('weight', 8, 2)->default(1);
            $table->string('difficulty')->nullable();
            $table->string('status')->default('active');
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('change_reason')->nullable();
            $table->timestamps();

            $table->index(['question_id', 'version']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('question_versions');
    }
};
