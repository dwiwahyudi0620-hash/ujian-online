<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GradingQueue extends Model
{
    use HasFactory;

    /**
     * Nama tabel sengaja singular (v5 Tabel 10: grading_queue).
     */
    protected $table = 'grading_queue';

    /**
     * Status antrean (v5 §3.8): pending → processing → graded / failed.
     */
    public const STATUSES = ['pending', 'processing', 'graded', 'failed'];

    protected $fillable = [
        'attempt_id',
        'question_id',
        'status',
        'answer_payload',
        'ai_result',
        'graded_by',
        'graded_at',
    ];

    protected function casts(): array
    {
        return [
            'answer_payload' => 'array',
            'ai_result' => 'array',
            'graded_at' => 'datetime',
        ];
    }

    /**
     * Attempt pemilik jawaban esai ini.
     */
    public function attempt()
    {
        return $this->belongsTo(Attempt::class);
    }

    /**
     * Soal esai yang dinilai.
     */
    public function question()
    {
        return $this->belongsTo(Question::class);
    }

    /**
     * Guru yang menilai/mengesahkan.
     */
    public function grader()
    {
        return $this->belongsTo(User::class, 'graded_by');
    }

    /**
     * Penilaian esai guru untuk entri antrean ini (bila sudah dinilai).
     */
    public function essayGrade()
    {
        return $this->hasOne(EssayGrade::class);
    }
}
