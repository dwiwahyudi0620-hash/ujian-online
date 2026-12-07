<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OfflineAnswer extends Model
{
    use HasFactory;

    /**
     * Status jawaban offline (v5 §3.6): pending → synced / rejected.
     */
    public const STATUSES = ['pending', 'synced', 'rejected'];

    protected $fillable = [
        'attempt_id',
        'question_id',
        'answer_payload',
        'client_saved_at',
        'received_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'answer_payload' => 'array',
            'client_saved_at' => 'datetime',
            'received_at' => 'datetime',
        ];
    }

    /**
     * Attempt pemilik jawaban ini.
     */
    public function attempt()
    {
        return $this->belongsTo(Attempt::class);
    }

    /**
     * Soal yang dijawab.
     */
    public function question()
    {
        return $this->belongsTo(Question::class);
    }
}
