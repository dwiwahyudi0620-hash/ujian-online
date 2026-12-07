<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuestionRevision extends Model
{
    use HasFactory;

    /** Kategori revisi (v5 §3.4). */
    public const CATEGORIES = ['redaksi', 'kunci', 'bobot', 'batal'];

    /** Kategori yang memicu re-grade. */
    public const REGRADE_CATEGORIES = ['kunci', 'bobot', 'batal'];

    protected $fillable = [
        'question_id',
        'version_from',
        'version_to',
        'category',
        'reason',
        'revised_by',
        'approved_by',
        'needs_regrade',
        'regrade_status',
    ];

    protected function casts(): array
    {
        return [
            'needs_regrade' => 'boolean',
        ];
    }

    /**
     * Soal yang direvisi.
     */
    public function question()
    {
        return $this->belongsTo(Question::class);
    }

    /**
     * Pengguna yang merevisi.
     */
    public function reviser()
    {
        return $this->belongsTo(User::class, 'revised_by');
    }

    /**
     * Pengguna yang menyetujui revisi.
     */
    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
