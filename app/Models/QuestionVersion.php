<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuestionVersion extends Model
{
    use HasFactory;

    protected $fillable = [
        'question_id',
        'version',
        'type',
        'content',
        'payload',
        'answer_key',
        'options',
        'weight',
        'difficulty',
        'status',
        'changed_by',
        'change_reason',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'answer_key' => 'array',
            'options' => 'array',
            'weight' => 'decimal:2',
        ];
    }

    /**
     * Soal pemilik versi ini.
     */
    public function question()
    {
        return $this->belongsTo(Question::class);
    }

    /**
     * Pengguna yang membuat versi ini.
     */
    public function changer()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
