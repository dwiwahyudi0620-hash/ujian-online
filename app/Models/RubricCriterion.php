<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RubricCriterion extends Model
{
    use HasFactory;

    protected $fillable = [
        'rubric_id',
        'criterion',
        'weight',
        'max_score',
        'descriptors',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'weight' => 'decimal:2',
            'max_score' => 'decimal:2',
            'descriptors' => 'array',
        ];
    }

    /**
     * Rubrik pemilik kriteria ini.
     */
    public function rubric()
    {
        return $this->belongsTo(Rubric::class);
    }
}
