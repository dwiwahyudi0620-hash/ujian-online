<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProctorMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'attempt_id', 'user_id', 'exam_session_id',
        'created_by', 'message', 'read_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    /**
     * Attempt terkait (bila ada).
     */
    public function attempt()
    {
        return $this->belongsTo(Attempt::class);
    }

    /**
     * Siswa penerima pesan.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Sesi terkait (bila ada).
     */
    public function session()
    {
        return $this->belongsTo(ExamSession::class, 'exam_session_id');
    }

    /**
     * Proktor pengirim pesan.
     */
    public function sender()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Apakah pesan ini sudah dibaca siswa.
     */
    public function isRead(): bool
    {
        return $this->read_at !== null;
    }
}
