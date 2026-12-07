<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Alert extends Model
{
    use HasFactory;

    /** Jenis peringatan (v5 §6.7.1). */
    public const TYPES = ['ujian', 'server', 'perangkat'];

    /** Tingkat peringatan. */
    public const LEVELS = ['info', 'waspada', 'kritis'];

    protected $fillable = [
        'type', 'level', 'title', 'detail',
        'related_type', 'related_id', 'status',
        'action_taken', 'resolved_by', 'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * Pengguna yang menyelesaikan peringatan ini.
     */
    public function resolver()
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    /**
     * Attempt terkait (bila related_type = 'attempt').
     */
    public function relatedAttempt()
    {
        return $this->belongsTo(Attempt::class, 'related_id');
    }

    /**
     * Apakah peringatan ini masih aktif.
     */
    public function isActive(): bool
    {
        return $this->status === 'aktif';
    }

    /**
     * Buat (atau kembalikan) satu peringatan aktif per
     * (type, related_type, related_id) — dedupe otomatis.
     */
    public static function raise(string $type, string $level, string $title, ?string $detail, ?string $relatedType, $relatedId): self
    {
        return static::firstOrCreate(
            [
                'type' => $type,
                'related_type' => $relatedType,
                'related_id' => $relatedId,
                'status' => 'aktif',
            ],
            [
                'level' => $level,
                'title' => $title,
                'detail' => $detail,
            ]
        );
    }

    /**
     * Selesaikan peringatan ini.
     */
    public function resolve(?User $by = null, ?string $action = null): void
    {
        $this->status = 'selesai';
        $this->resolved_at = now();
        $this->resolved_by = $by?->id;
        if ($action !== null) {
            $this->action_taken = $action;
        }
        $this->save();
    }
}
