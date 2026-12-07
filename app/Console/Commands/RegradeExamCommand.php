<?php

namespace App\Console\Commands;

use App\Services\RegradeService;
use Illuminate\Console\Command;

/**
 * Hitung ulang nilai attempt yang memakai soal terpakai yang direvisi
 * (v5 §3.4). Dijalankan manual atau berkala (cron).
 */
class RegradeExamCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'exam:regrade {--limit= : Batasi jumlah revisi yang diproses}';

    /**
     * @var string
     */
    protected $description = 'Hitung ulang nilai attempt untuk revisi soal terpakai yang menunggu re-grade';

    public function handle(RegradeService $regrade): int
    {
        $limit = $this->option('limit') ? (int) $this->option('limit') : null;
        $summary = $regrade->processPending($limit);

        $this->info("Re-grade selesai: {$summary['revisions']} revisi, {$summary['attempts']} attempt, {$summary['rows']} jawaban dihitung ulang, {$summary['changed']} nilai berubah.");

        foreach ($summary['details'] as $detail) {
            $this->line("- Revisi #{$detail['revision_id']} (soal #{$detail['question_id']}, {$detail['category']}): {$detail['attempts']} attempt, {$detail['rows']} jawaban, {$detail['changed']} nilai berubah.");
        }

        return self::SUCCESS;
    }
}
