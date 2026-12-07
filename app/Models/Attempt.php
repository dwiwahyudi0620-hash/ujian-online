<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Attempt extends Model
{
    use HasFactory;

    /**
     * Status attempt (v5 §6.4): mulai → kumpul → dinilai; locked oleh proktor.
     */
    public const STATUSES = ['started', 'submitted', 'graded', 'locked'];

    protected $fillable = [
        'user_id',
        'exam_id',
        'started_at',
        'finished_at',
        'submitted_at',
        'status',
        'device_token',
        'ip_address',
        'score',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'submitted_at' => 'datetime',
            'score' => 'decimal:2',
        ];
    }

    /**
     * Siswa pemilik attempt ini.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Ujian yang dikerjakan.
     */
    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    /**
     * Antrean penilaian esai pada attempt ini.
     */
    public function gradingQueue()
    {
        return $this->hasMany(GradingQueue::class);
    }
}
