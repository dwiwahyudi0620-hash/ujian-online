<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    use HasFactory;

    /**
     * Jenis soal (v5 §3.1): 14 jenis. MVP memakai 9 jenis pertama
     * (PG, PG kompleks, menjodohkan, B/S, isian singkat, esai, numerik,
     * kategorisasi, mengurutkan); sisanya Fase 2.
     */
    public const TYPES = [
        'pilihan_ganda',
        'pg_kompleks',
        'menjodohkan',
        'benar_salah',
        'isian_singkat',
        'esai',
        'numerik',
        'kategorisasi',
        'mengurutkan',
        'menyusun_kata',
        'diagram_berlabel',
        'cloze',
        'seret_letakkan',
        'soal_kode',
    ];

    protected $fillable = [
        'type',
        'content',
        'payload',
        'answer_key',
        'weight',
        'difficulty',
        'version',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'answer_key' => 'array',
            'weight' => 'decimal:2',
        ];
    }

    /**
     * Opsi jawaban soal ini (PG, PG kompleks, B/S).
     */
    public function options()
    {
        return $this->hasMany(QuestionOption::class)->orderBy('sort_order');
    }

    /**
     * Guru penyusun soal ini.
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Antrean penilaian esai untuk soal ini.
     */
    public function gradingQueue()
    {
        return $this->hasMany(GradingQueue::class);
    }
}
