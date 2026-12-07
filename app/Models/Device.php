<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Device extends Model
{
    use HasFactory;

    /**
     * Status perangkat (v5 §3.7): active, pending, blocked.
     */
    public const STATUSES = ['active', 'pending', 'blocked'];

    protected $fillable = [
        'user_id',
        'device_id',
        'device_name',
        'user_agent',
        'ip_address',
        'status',
        'last_seen_at',
        'battery_level',
        'network_type',
        'app_version',
        'app_state',
        'switch_count',
        'is_rooted',
        'last_heartbeat_at',
    ];

    protected function casts(): array
    {
        return [
            'last_seen_at' => 'datetime',
            'last_heartbeat_at' => 'datetime',
            'is_rooted' => 'boolean',
        ];
    }

    /**
     * Pemilik perangkat ini.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Pengikatan perangkat ini.
     */
    public function bindings()
    {
        return $this->hasMany(DeviceBinding::class, 'device_id');
    }

    /**
     * Peristiwa yang tercatat pada perangkat ini.
     */
    public function events()
    {
        return $this->hasMany(DeviceEvent::class)->orderByDesc('created_at');
    }

    /**
     * Binding aktif perangkat ini (bila ada).
     */
    public function activeBinding()
    {
        return $this->hasOne(DeviceBinding::class, 'device_id')->where('status', 'active');
    }

    /**
     * Apakah perangkat ini online (heartbeat < 2 menit lalu).
     * "Online" di sini berarti terakhir terlihat baru-baru ini,
     * bukan koneksi yang dijamin — tampilkan apa adanya di panel.
     */
    public function isOnline(?\DateTimeInterface $at = null): bool
    {
        $seen = $this->last_heartbeat_at ?? $this->last_seen_at;
        if (! $seen) {
            return false;
        }
        $at = $at ?? now();

        return $seen->diffInMinutes($at) < 2;
    }

    /**
     * Apakah perangkat ini offline lebih dari 5 menit (v5 §6.7.4).
     */
    public function isOfflineLong(?\DateTimeInterface $at = null): bool
    {
        $seen = $this->last_heartbeat_at ?? $this->last_seen_at;
        if (! $seen) {
            return false;
        }
        $at = $at ?? now();

        return $seen->diffInMinutes($at) >= 5;
    }
}
