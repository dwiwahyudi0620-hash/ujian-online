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

    /** 9 jenis MVP (v5 §3.1, Tabel 14 minggu 3–5). */
    public const MVP_TYPES = [
        'pilihan_ganda',
        'pg_kompleks',
        'menjodohkan',
        'benar_salah',
        'isian_singkat',
        'esai',
        'numerik',
        'kategorisasi',
        'mengurutkan',
    ];

    /** Label jenis soal untuk tampilan. */
    public const TYPE_LABELS = [
        'pilihan_ganda' => 'Pilihan Ganda',
        'pg_kompleks' => 'PG Kompleks (Multi-respons)',
        'menjodohkan' => 'Menjodohkan',
        'benar_salah' => 'Benar / Salah',
        'isian_singkat' => 'Isian Singkat',
        'esai' => 'Esai / Uraian',
        'numerik' => 'Numerik',
        'kategorisasi' => 'Kategorisasi',
        'mengurutkan' => 'Mengurutkan',
        'menyusun_kata' => 'Menyusun Kata (Fase 2)',
        'diagram_berlabel' => 'Diagram Berlabel (Fase 2)',
        'cloze' => 'Cloze / Rumpang',
        'seret_letakkan' => 'Seret & Letakkan',
        'soal_kode' => 'Soal Berbasis Kode',
    ];

    /** Tingkat kesukaran (v5 §6.2). */
    public const DIFFICULTIES = ['mudah', 'sedang', 'sukar'];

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
        'question_category_id',
        'tags',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'answer_key' => 'array',
            'tags' => 'array',
            'weight' => 'decimal:2',
        ];
    }

    /**
     * Label jenis soal ini.
     */
    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->type] ?? $this->type;
    }

    /**
     * Apakah soal ini jenis MVP (bukan Fase 2)?
     */
    public function isMvpType(): bool
    {
        return in_array($this->type, self::MVP_TYPES, true);
    }

    /**
     * Apakah soal ini sudah pernah dipakai dalam ujian?
     *
     * Tabel exam_questions baru ada di minggu 6–8; selama belum ada,
     * soal dianggap belum terpakai. Setelah tabel itu ada, pemeriksaan
     * ini menjadi penentu apakah soal boleh dihapus atau hanya diarsipkan.
     */
    public function usedInExams(): bool
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('exam_questions')) {
            return false;
        }

        return \Illuminate\Support\Facades\DB::table('exam_questions')
            ->where('question_id', $this->id)->exists();
    }

    /**
     * Kategori soal ini.
     */
    public function category()
    {
        return $this->belongsTo(QuestionCategory::class, 'question_category_id');
    }

    /**
     * Riwayat versi soal ini (v5 §3.4), terbaru dulu.
     */
    public function versions()
    {
        return $this->hasMany(QuestionVersion::class)->orderByDesc('version');
    }

    /**
     * Jejak audit revisi soal ini (v5 §3.4), terbaru dulu.
     */
    public function revisions()
    {
        return $this->hasMany(QuestionRevision::class)->orderByDesc('created_at');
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
     * Ujian yang memakai soal ini (lewat pivot exam_questions).
     */
    public function exams()
    {
        return $this->belongsToMany(Exam::class, 'exam_questions')
            ->withPivot(['sort_order', 'weight', 'question_version'])
            ->withTimestamps();
    }

    /**
     * Antrean penilaian esai untuk soal ini.
     */
    public function gradingQueue()
    {
        return $this->hasMany(GradingQueue::class);
    }
}
