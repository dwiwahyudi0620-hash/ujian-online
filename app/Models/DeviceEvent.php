<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeviceEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'device_id',
        'user_id',
        'event_type',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    /**
     * Perangkat pemilik peristiwa ini.
     */
    public function device()
    {
        return $this->belongsTo(Device::class);
    }

    /**
     * Pengguna terkait peristiwa ini.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
