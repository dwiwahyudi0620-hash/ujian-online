<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EssayGrade extends Model
{
    use HasFactory;

    protected $fillable = [
        'grading_queue_id',
        'grader_id',
        'score',
        'max_score',
        'criteria_scores',
        'comment',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
            'max_score' => 'decimal:2',
            'criteria_scores' => 'array',
        ];
    }

    /**
     * Entri antrean penilaian yang dinilai.
     */
    public function gradingQueue()
    {
        return $this->belongsTo(GradingQueue::class);
    }

    /**
     * Guru penilai.
     */
    public function grader()
    {
        return $this->belongsTo(User::class, 'grader_id');
    }
}
