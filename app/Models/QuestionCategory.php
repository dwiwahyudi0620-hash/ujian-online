<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuestionCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'subject',
        'description',
        'parent_id',
        'created_by',
    ];

    /**
     * Soal-soal dalam kategori ini.
     */
    public function questions()
    {
        return $this->hasMany(Question::class);
    }

    /**
     * Kategori induk (untuk subkategori).
     */
    public function parent()
    {
        return $this->belongsTo(QuestionCategory::class, 'parent_id');
    }

    /**
     * Subkategori.
     */
    public function children()
    {
        return $this->hasMany(QuestionCategory::class, 'parent_id');
    }

    /**
     * Nama tampil lengkap (induk > anak).
     */
    public function displayName(): string
    {
        return $this->parent ? $this->parent->name.' > '.$this->name : $this->name;
    }
}
