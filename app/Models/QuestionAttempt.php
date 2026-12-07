<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuestionAttempt extends Model
{
    use HasFactory;

    protected $fillable = [
        'attempt_id',
        'question_id',
        'question_version',
        'sort_order',
        'answer',
        'answered_at',
        'score',
        'max_score',
        'graded_at',
    ];

    protected function casts(): array
    {
        return [
            'answer' => 'array',
            'answered_at' => 'datetime',
            'score' => 'decimal:2',
            'max_score' => 'decimal:2',
            'graded_at' => 'datetime',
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

    /**
     * Apakah soal ini sudah dijawab (ada jawaban tersimpan).
     */
    public function isAnswered(): bool
    {
        $answer = $this->answer;

        if ($answer === null || $answer === '') {
            return false;
        }

        if (is_array($answer)) {
            // Hapus nilai kosong; jawaban dianggap ada bila tersisa satu nilai bermakna.
            $flat = array_filter($answer, fn ($v) => $v !== null && $v !== '' && $v !== []);
            return $flat !== [];
        }

        return trim((string) $answer) !== '';
    }
}
