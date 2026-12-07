<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\ServerMetric;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Redis;

/**
 * Metrik server ujian (v5 §6.7.3).
 *
 * Fondasi: aplikasi Server Monitor milik pemilik (t310 :8090) — TIDAK
 * dibangun ulang, hanya dibaca endpoint /api/stats-nya. Metrik khusus
 * ujian (laju request, error 5xx, p95) berasal dari pencatat
 * RecordRequestMetrics + Redis.
 *
 * JUJUR: bila suatu metrik tidak dapat diukur, nilainya NULL dan
 * tampil "tidak tersedia" — tidak ada angka karangan. Aplikasi ini
 * berjalan lewat `php artisan serve`, BUKAN PHP-FPM, jadi metrik
 * worker PHP-FPM selalu "tidak tersedia" sampai dipindah ke PHP-FPM.
 */
class ServerMetricsService
{
    /** URL monitor-server (t310, hanya dari dalam server). */
    public const MONITOR_URL = 'http://127.0.0.1:8090/api/stats';

    /** Ambang CPU total (%) selama 2 menit → kritis. */
    public const CPU_CRITICAL = 85;

    /** Ambang laju error 5xx (%) → waspada. */
    public const ERROR_5XX_WARNING = 1.0;

    /** Ambang sisa disk (%) → kritis. */
    public const DISK_FREE_CRITICAL = 10;

    /**
     * Ambil satu cuplikan metrik, simpan, lalu evaluasi ambang.
     * Mengembalikan baris ServerMetric yang dibuat.
     */
    public function collect(): ServerMetric
    {
        $monitor = $this->fetchMonitor();
        $local = $this->localMetrics();

        $metric = ServerMetric::create([
            'recorded_at' => now(),
            'cpu_total' => $monitor['cpu_total'] ?? null,
            'load_1' => $monitor['load']['1'] ?? null,
            'load_5' => $monitor['load']['5'] ?? null,
            'load_15' => $monitor['load']['15'] ?? null,
            'mem_percent' => $monitor['mem']['percent'] ?? null,
            'disk_percent' => $monitor['disk_percent'] ?? null,
            'uptime_seconds' => isset($monitor['uptime']['seconds']) ? (int) $monitor['uptime']['seconds'] : null,
            'temp_max' => $monitor['temp_max'] ?? null,
            // Aplikasi berjalan lewat artisan serve, bukan PHP-FPM:
            // worker FPM memang tidak ada — tampilkan "tidak tersedia".
            'php_fpm_active' => null,
            'php_fpm_queued' => null,
            'redis_connected' => $local['redis_connected'],
            'request_rate' => $local['request_rate'],
            'attempt_start_rate' => $local['attempt_start_rate'],
            'error_5xx_rate' => $local['error_5xx_rate'],
            'p95_ms' => $local['p95_ms'],
            'source' => $monitor ? 'monitor' : 'local',
            'monitor_available' => $monitor !== null,
            'raw' => $monitor,
        ]);

        $this->evaluateThresholds($metric);

        return $metric;
    }

    /**
     * Evaluasi ambang terhadap cuplikan terbaru + riwayat 2 menit.
     */
    public function evaluateThresholds(ServerMetric $metric): array
    {
        $raised = [];

        // CPU > 85% selama 2 menit (4 cuplikan @30 detik) → kritis.
        $recent = ServerMetric::orderByDesc('recorded_at')->limit(4)->get();
        if ($recent->count() >= 4 && $recent->every(fn ($m) => $m->cpu_total !== null && $m->cpu_total > self::CPU_CRITICAL)) {
            $raised[] = Alert::raise(
                'server', 'kritis',
                'CPU di atas '.self::CPU_CRITICAL.'% selama 2 menit',
                'CPU total '.number_format((float) $metric->cpu_total, 1).'% pada '.($metric->recorded_at?->format('H:i:s') ?? '-').'. Periksa proses teratas di monitor-server dan pertimbangkan menjeda ujian berikutnya.',
                'server_metric', $metric->id
            );
        }

        // Error 5xx > 1% → waspada.
        if ($metric->error_5xx_rate !== null && $metric->error_5xx_rate > self::ERROR_5XX_WARNING) {
            $raised[] = Alert::raise(
                'server', 'waspada',
                'Laju error 5xx '.number_format((float) $metric->error_5xx_rate, 2).'%',
                'Laju error 5xx melebihi ambang '.self::ERROR_5XX_WARNING.'%. Periksa log aplikasi (storage/logs/laravel.log).',
                'server_metric', $metric->id
            );
        }

        // Sisa disk < 10% → kritis.
        if ($metric->disk_percent !== null && (100 - $metric->disk_percent) < self::DISK_FREE_CRITICAL) {
            $raised[] = Alert::raise(
                'server', 'kritis',
                'Sisa disk di bawah '.self::DISK_FREE_CRITICAL.'%',
                'Disk terpakai '.number_format((float) $metric->disk_percent, 1).'%. Bersihkan log / berkas lama sebelum ujian berikutnya.',
                'server_metric', $metric->id
            );
        }

        // Redis putus → kritis (cache + antrean ujian bergantung Redis).
        if ($metric->redis_connected === false) {
            $raised[] = Alert::raise(
                'server', 'kritis',
                'Redis tidak dapat dihubungi',
                'Koneksi Redis gagal saat cuplikan '.($metric->recorded_at?->format('H:i:s') ?? '-').'. Sesi dan cache ujian terganggu.',
                'server_metric', $metric->id
            );
        }

        return $raised;
    }

    /**
     * Baca monitor-server :8090. Mengembalikan array JSON atau null
     * bila tidak dapat dijangkau (jangan lempar exception ke pemanggil).
     */
    public function fetchMonitor(): ?array
    {
        try {
            $resp = Http::timeout(3)->get(self::MONITOR_URL);
            if (! $resp->successful()) {
                return null;
            }
            $data = $resp->json();
            if (! is_array($data)) {
                return null;
            }
            // Ringkas disk (pakai mount "/") + suhu maks untuk disimpan.
            $data['disk_percent'] = null;
            foreach (($data['disks'] ?? []) as $disk) {
                if (($disk['mount'] ?? null) === '/') {
                    $data['disk_percent'] = $disk['percent'] ?? null;
                }
            }
            $temps = array_column($data['temps'] ?? [], 'value');
            $data['temp_max'] = $temps ? max($temps) : null;

            return $data;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Metrik lokal aplikasi: Redis + laju request dari pencatat.
     */
    public function localMetrics(): array
    {
        $redisConnected = null;
        $requestRate = null;
        $errorRate = null;
        $p95 = null;

        try {
            Redis::ping();
            $redisConnected = true;

            $now = now();
            $keys = [];
            $reqTotal = 0;
            $errTotal = 0;
            $durations = [];
            for ($i = 0; $i < 2; $i++) {
                $minute = $now->copy()->subMinutes($i)->format('YmdHi');
                $reqTotal += (int) (Redis::get("m9:req:{$minute}") ?? 0);
                $errTotal += (int) (Redis::get("m9:5xx:{$minute}") ?? 0);
                $list = Redis::lrange("m9:dur:{$minute}", 0, -1);
                foreach ($list as $d) {
                    $durations[] = (float) $d;
                }
            }
            // Laju per detik atas 2 menit terakhir.
            $requestRate = round($reqTotal / 120, 2);
            $errorRate = $reqTotal > 0 ? round(($errTotal / $reqTotal) * 100, 2) : 0.0;
            if ($durations) {
                sort($durations);
                $p95 = (int) $durations[(int) floor(count($durations) * 0.95)] ?? null;
                if ($p95 !== null && $p95 < 0) {
                    $p95 = 0;
                }
            }
        } catch (\Throwable) {
            $redisConnected = false;
        }

        // Laju attempt mulai (2 menit terakhir, dari basis data).
        try {
            $attemptStartRate = round(
                \App\Models\Attempt::where('started_at', '>=', now()->subMinutes(2))->count() / 120, 2
            );
        } catch (\Throwable) {
            $attemptStartRate = null;
        }

        return [
            'redis_connected' => $redisConnected,
            'request_rate' => $requestRate,
            'attempt_start_rate' => $attemptStartRate,
            'error_5xx_rate' => $errorRate,
            'p95_ms' => $p95,
        ];
    }

    /**
     * Hapus cuplikan metrik yang lebih tua dari 7 hari.
     */
    public function prune(int $days = 7): int
    {
        return ServerMetric::where('recorded_at', '<', now()->subDays($days))->delete();
    }
}
