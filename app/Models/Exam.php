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
     * Attempt (keikutsertaan) pada ujian ini.
     */
    public function attempts()
    {
        return $this->hasMany(Attempt::class);
    }
}
