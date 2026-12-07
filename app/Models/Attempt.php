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
        'max_score',
        'locked_at',
        'locked_by',
        'lock_reason',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'submitted_at' => 'datetime',
            'locked_at' => 'datetime',
            'score' => 'decimal:2',
            'max_score' => 'decimal:2',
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
     * Jawaban per soal pada attempt ini, sesuai urutan soal siswa.
     */
    public function questionAttempts()
    {
        return $this->hasMany(QuestionAttempt::class)->orderBy('sort_order');
    }

    /**
     * Antrean penilaian esai pada attempt ini.
     */
    public function gradingQueue()
    {
        return $this->hasMany(GradingQueue::class);
    }

    /**
     * Apakah attempt ini masih berjalan (belum dikumpulkan).
     */
    public function isActive(): bool
    {
        return $this->status === 'started';
    }

    /**
     * Apakah attempt ini dikunci proktor (v5 §6.7.2).
     */
    public function isLocked(): bool
    {
        return $this->status === 'locked';
    }

    /**
     * Proktor yang mengunci attempt ini.
     */
    public function locker()
    {
        return $this->belongsTo(User::class, 'locked_by');
    }

    /**
     * Pesan proktor untuk attempt ini.
     */
    public function proctorMessages()
    {
        return $this->hasMany(ProctorMessage::class)->orderByDesc('created_at');
    }

    /**
     * Kunci attempt (proktor). Siswa tidak dapat lanjut sampai dibuka.
     */
    public function lock(User $by, string $reason): void
    {
        $this->status = 'locked';
        $this->locked_at = now();
        $this->locked_by = $by->id;
        $this->lock_reason = $reason;
        $this->save();
    }

    /**
     * Buka kembali attempt yang dikunci.
     */
    public function unlock(): void
    {
        $this->status = 'started';
        $this->locked_at = null;
        $this->locked_by = null;
        $this->lock_reason = null;
        $this->save();
    }

    /**
     * Apakah attempt ini sudah dikumpulkan/dinilai.
     */
    public function isFinished(): bool
    {
        return in_array($this->status, ['submitted', 'graded', 'locked'], true);
    }
}
