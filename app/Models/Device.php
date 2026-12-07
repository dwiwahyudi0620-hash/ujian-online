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
    ];

    protected function casts(): array
    {
        return [
            'last_seen_at' => 'datetime',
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
}
