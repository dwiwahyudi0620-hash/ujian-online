<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExamQuestion extends Model
{
    use HasFactory;

    protected $fillable = [
        'exam_id',
        'question_id',
        'sort_order',
        'weight',
        'question_version',
    ];

    protected function casts(): array
    {
        return [
            'weight' => 'decimal:2',
        ];
    }

    /**
     * Ujian pemilik kaitan ini.
     */
    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    /**
     * Soal yang dikaitkan.
     */
    public function question()
    {
        return $this->belongsTo(Question::class);
    }
}
