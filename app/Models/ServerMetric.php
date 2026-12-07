<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServerMetric extends Model
{
    use HasFactory;

    protected $fillable = [
        'recorded_at', 'cpu_total', 'load_1', 'load_5', 'load_15',
        'mem_percent', 'disk_percent', 'uptime_seconds', 'temp_max',
        'php_fpm_active', 'php_fpm_queued', 'redis_connected',
        'request_rate', 'attempt_start_rate', 'error_5xx_rate', 'p95_ms',
        'source', 'monitor_available', 'raw',
    ];

    protected function casts(): array
    {
        return [
            'recorded_at' => 'datetime',
            'cpu_total' => 'decimal:2',
            'load_1' => 'decimal:2',
            'load_5' => 'decimal:2',
            'load_15' => 'decimal:2',
            'mem_percent' => 'decimal:2',
            'disk_percent' => 'decimal:2',
            'temp_max' => 'decimal:2',
            'redis_connected' => 'boolean',
            'request_rate' => 'decimal:2',
            'attempt_start_rate' => 'decimal:2',
            'error_5xx_rate' => 'decimal:2',
            'monitor_available' => 'boolean',
            'raw' => 'array',
        ];
    }

    /**
     * Cuplikan metrik terbaru.
     */
    public static function latest(): ?self
    {
        return static::orderByDesc('recorded_at')->first();
    }
}
