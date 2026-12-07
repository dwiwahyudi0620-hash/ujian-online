<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pencatat metrik request (v5 §6.7.3): laju request, error 5xx, dan
 * durasi respons (untuk p95) — dicatat ringan ke Redis per menit.
 * TIDAK PERNAH menggagalkan request: semua kegagalan Redis ditelan.
 */
class RecordRequestMetrics
{
    public function handle(Request $request, Closure $next): Response
    {
        $started = microtime(true);

        $response = $next($request);

        try {
            $minute = now()->format('YmdHi');
            $durationMs = (int) round((microtime(true) - $started) * 1000);

            Redis::incr("m9:req:{$minute}");
            Redis::expire("m9:req:{$minute}", 600);
            if ($response->getStatusCode() >= 500) {
                Redis::incr("m9:5xx:{$minute}");
                Redis::expire("m9:5xx:{$minute}", 600);
            }
            Redis::lpush("m9:dur:{$minute}", $durationMs);
            Redis::ltrim("m9:dur:{$minute}", 0, 999);
            Redis::expire("m9:dur:{$minute}", 600);
        } catch (\Throwable) {
            // Metrik tidak boleh mengganggu ujian.
        }

        return $response;
    }
}
