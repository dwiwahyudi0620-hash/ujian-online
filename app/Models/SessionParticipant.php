<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SessionParticipant extends Model
{
    use HasFactory;

    protected $fillable = [
        'exam_session_id', 'user_id', 'attendance', 'attendance_at',
    ];

    protected function casts(): array
    {
        return [
            'attendance_at' => 'datetime',
        ];
    }

    /**
     * Sesi pemilik baris ini.
     */
    public function session()
    {
        return $this->belongsTo(ExamSession::class, 'exam_session_id');
    }

    /**
     * Siswa peserta.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Attempt siswa ini pada ujian sesi ini (bila sudah mulai).
     */
    public function attempt()
    {
        return $this->hasOne(Attempt::class, 'user_id', 'user_id')
            ->where('exam_id', $this->session?->exam_id);
    }

    /**
     * Tandai hadir.
     */
    public function markPresent(): void
    {
        $this->attendance = 'hadir';
        $this->attendance_at = $this->attendance_at ?? now();
        $this->save();
    }
}
