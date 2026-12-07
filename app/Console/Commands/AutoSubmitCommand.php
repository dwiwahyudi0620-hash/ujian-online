<?php

namespace App\Console\Commands;

use App\Models\Attempt;
use App\Services\ExamEngineService;
use Illuminate\Console\Command;

/**
 * Kumpulkan otomatis attempt yang waktunya sudah habis (v5 §6.2).
 * Dijalankan berkala (mis. tiap menit lewat cron) agar attempt yang
 * ditinggal tanpa submit tetap terkumpul — pelengkap pemeriksaan
 * batas waktu saat siswa berinteraksi dengan ujian.
 */
class AutoSubmitCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'exam:auto-submit';

    /**
     * @var string
     */
    protected $description = 'Kumpulkan otomatis attempt yang waktunya sudah habis';

    public function handle(ExamEngineService $engine): int
    {
        $attempts = Attempt::where('status', 'started')->with('exam')->get();
        $submitted = 0;

        foreach ($attempts as $attempt) {
            if ($engine->autoSubmitIfExpired($attempt)) {
                $submitted++;
                $this->line("- Attempt #{$attempt->id} (ujian #{$attempt->exam_id}, {$attempt->user->name}) dikumpulkan otomatis.");
            }
        }

        $this->info("Auto-submit selesai: {$submitted} attempt dikumpulkan.");

        return self::SUCCESS;
    }
}
