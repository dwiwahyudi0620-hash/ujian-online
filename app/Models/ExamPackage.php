<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExamPackage extends Model
{
    use HasFactory;

    /**
     * Status paket (v5 §3.6): downloaded → synced / expired.
     */
    public const STATUSES = ['downloaded', 'synced', 'expired'];

    protected $fillable = [
        'exam_id',
        'user_id',
        'token',
        'device_fingerprint',
        'package_data',
        'package_hash',
        'downloaded_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'downloaded_at' => 'datetime',
        ];
    }

    /**
     * Ujian pemilik paket ini.
     */
    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    /**
     * Siswa pemilik paket ini.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
