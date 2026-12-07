<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Kunci attempt oleh proktor (v5 §6.7.2): siswa tidak dapat
     * melanjutkan sampai attempt dibuka kembali.
     */
    public function up(): void
    {
        Schema::table('attempts', function (Blueprint $table) {
            $table->dateTime('locked_at')->nullable()->after('submitted_at');
            $table->foreignId('locked_by')->nullable()->after('locked_at')->constrained('users')->nullOnDelete();
            $table->string('lock_reason')->nullable()->after('locked_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attempts', function (Blueprint $table) {
            $table->dropForeign(['locked_by']);
            $table->dropColumn(['locked_at', 'locked_by', 'lock_reason']);
        });
    }
};
