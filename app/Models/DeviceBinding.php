<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeviceBinding extends Model
{
    use HasFactory;

    /**
     * Status pengikatan (v5 §3.7): pending → active / rejected; released.
     */
    public const STATUSES = ['active', 'pending', 'released', 'rejected'];

    protected $fillable = [
        'user_id',
        'device_id',
        'status',
        'reason',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * Pemilik pengikatan ini.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Perangkat yang diikat.
     */
    public function device()
    {
        return $this->belongsTo(Device::class, 'device_id');
    }

    /**
     * Admin yang meninjau pergantian ini.
     */
    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
