<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Peran (v5 §3.5): 7 peran dengan matriks hak akses.
     */
    public const ROLES = [
        'super_admin',
        'admin',
        'guru',
        'pengawas',
        'teknisi',
        'kepsek',
        'siswa',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Apakah pengguna memegang peran tertentu.
     */
    public function hasRole(string $role): bool
    {
        return $this->role === $role;
    }

    /**
     * Apakah pengguna adalah Super Admin (pemilik sistem).
     */
    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    /**
     * Ujian yang dibuat pengguna ini.
     */
    public function exams()
    {
        return $this->hasMany(Exam::class, 'created_by');
    }

    /**
     * Ruangan yang ditugaskan kepada pengguna ini sebagai Pengawas
     * (v5 §6.7.1).
     */
    public function supervisedRooms()
    {
        return $this->belongsToMany(\App\Models\Room::class, 'room_supervisors')->withTimestamps();
    }

    /**
     * Attempt (keikutsertaan ujian) pengguna ini.
     */
    public function attempts()
    {
        return $this->hasMany(Attempt::class);
    }

    /**
     * Perangkat yang pernah didaftarkan pengguna ini (v5 §6.7.4).
     */
    public function devices()
    {
        return $this->hasMany(\App\Models\Device::class);
    }

    /**
     * Rubrik yang dibuat pengguna ini.
     */
    public function rubrics()
    {
        return $this->hasMany(Rubric::class, 'created_by');
    }
}
