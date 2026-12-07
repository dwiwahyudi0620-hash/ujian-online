<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Exam extends Model
{
    use HasFactory;

    /**
     * Status ujian (v5 §6.4 & §3.4): draft → published → closed → locked.
     */
    public const STATUSES = ['draft', 'published', 'closed', 'locked'];

    protected $fillable = [
        'title',
        'subject',
        'description',
        'duration_minutes',
        'starts_at',
        'ends_at',
        'token',
        'settings',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'settings' => 'array',
        ];
    }

    /**
     * Guru/admin yang menyusun ujian ini.
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Kaitan ujian ↔ soal (urutan dasar + bobot), sesuai urutan dasar.
     */
    public function examQuestions()
    {
        return $this->hasMany(ExamQuestion::class)->orderBy('sort_order');
    }

    /**
     * Soal-soal ujian ini (lewat pivot exam_questions).
     */
    public function questions()
    {
        return $this->belongsToMany(Question::class, 'exam_questions')
            ->withPivot(['sort_order', 'weight', 'question_version'])
            ->withTimestamps()
            ->orderBy('exam_questions.sort_order');
    }

    /**
     * Attempt (keikutsertaan) pada ujian ini.
     */
    public function attempts()
    {
        return $this->hasMany(Attempt::class);
    }

    /**
     * Batas percobaan per siswa (pengaturan ujian; bawaan 1).
     */
    public function maxAttempts(): int
    {
        return (int) ($this->settings['max_attempts'] ?? 1);
    }

    /**
     * Apakah soal ujian diacak per siswa (bawaan: ya).
     */
    public function shuffleQuestions(): bool
    {
        return (bool) ($this->settings['shuffle_questions'] ?? true);
    }

    /**
     * Apakah ujian ini sedang dalam jendela waktu (bila diatur).
     */
    public function isWithinWindow(?\DateTimeInterface $at = null): bool
    {
        $at = $at ?? now();
        if ($this->starts_at && $at < $this->starts_at) {
            return false;
        }
        if ($this->ends_at && $at > $this->ends_at) {
            return false;
        }

        return true;
    }

    /**
     * Apakah ujian ini bisa dikerjakan siswa sekarang.
     */
    public function isOpenForStudents(?\DateTimeInterface $at = null): bool
    {
        return $this->status === 'published' && $this->isWithinWindow($at);
    }
}
