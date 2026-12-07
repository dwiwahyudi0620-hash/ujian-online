<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'location', 'capacity',
    ];

    /**
     * Sesi ujian di ruangan ini.
     */
    public function sessions()
    {
        return $this->hasMany(ExamSession::class);
    }

    /**
     * Pengawas yang ditugaskan ke ruangan ini.
     */
    public function supervisors()
    {
        return $this->belongsToMany(User::class, 'room_supervisors')->withTimestamps();
    }
}
