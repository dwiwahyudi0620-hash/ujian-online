<?php

namespace App\Console\Commands;

use App\Services\ServerMetricsService;
use Illuminate\Console\Command;

/**
 * Kumpulkan satu cuplikan metrik server + evaluasi ambang (v5 §6.7.3).
 * Dijalankan berkala saat ujian (tiap 30 detik) — lewat cron server
 * atau dipicu otomatis saat Pusat Kendali dibuka.
 */
class CollectServerMetrics extends Command
{
    protected $signature = 'metrics:collect {--prune-days=7 : Hapus cuplikan lebih tua dari N hari}';

    protected $description = 'Kumpulkan cuplikan metrik server ujian (monitor :8090 + metrik lokal)';

    public function handle(ServerMetricsService $service): int
    {
        $metric = $service->collect();

        $this->info('Cuplikan '.$metric->id.' disimpan ('.$metric->recorded_at->format('H:i:s').', sumber: '.$metric->source
            .', monitor: '.($metric->monitor_available ? 'tersedia' : 'TIDAK tersedia')
            .', CPU: '.($metric->cpu_total ?? '-').'%)');

        $pruned = $service->prune((int) $this->option('prune-days'));
        if ($pruned > 0) {
            $this->info('Dihapus '.$pruned.' cuplikan lama.');
        }

        return self::SUCCESS;
    }
}
