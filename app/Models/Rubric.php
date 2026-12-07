<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Rubric extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'created_by',
    ];

    /**
     * Kriteria penilaian rubrik ini.
     */
    public function criteria()
    {
        return $this->hasMany(RubricCriterion::class)->orderBy('sort_order');
    }

    /**
     * Guru penyusun rubrik ini.
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
