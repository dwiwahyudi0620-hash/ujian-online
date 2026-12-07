<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ExamSession extends Model
{
    use HasFactory;

    public const STATUSES = ['draft', 'active', 'closed'];

    protected $fillable = [
        'exam_id', 'room_id', 'name', 'token',
        'starts_at', 'ends_at', 'status', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ExamSession $session) {
            if (empty($session->token)) {
                $session->token = strtoupper(Str::random(6));
            }
        });
    }

    /**
     * Ujian pada sesi ini.
     */
    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    /**
     * Ruangan sesi ini.
     */
    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * Peserta sesi ini.
     */
    public function participants()
    {
        return $this->hasMany(SessionParticipant::class);
    }

    /**
     * Siswa peserta sesi ini.
     */
    public function students()
    {
        return $this->belongsToMany(User::class, 'session_participants')
            ->withPivot(['attendance', 'attendance_at'])
            ->withTimestamps();
    }

    /**
     * Pembuat sesi ini.
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Apakah sesi ini sedang berjalan (status active + dalam jendela waktu bila diatur).
     */
    public function isActive(?\DateTimeInterface $at = null): bool
    {
        if ($this->status !== 'active') {
            return false;
        }
        $at = $at ?? now();
        if ($this->starts_at && $at < $this->starts_at) {
            return false;
        }
        if ($this->ends_at && $at > $this->ends_at) {
            return false;
        }

        return true;
    }
}
