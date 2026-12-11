<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'users';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'status_akun',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    // Relasi ke Siswa (jika role siswa)
    public function siswa()
    {
        return $this->hasOne(Siswa::class, 'user_id');
    }

    // Relasi ke Mapping Guru Mapel
    public function mappingGuru()
    {
        return $this->hasMany(MappingGuru::class, 'user_id');
    }

    // Relasi ke Mapping Wali Kelas
    public function mappingWaliKelas()
    {
        return $this->hasMany(MappingWaliKelas::class, 'user_id');
    }

    public function userRoles()
    {
        return $this->hasMany(UserRole::class, 'user_id');
    }

    public function hasRole(string $role): bool
    {
        if ($this->role === $role) {
            return true;
        }

        if ($this->relationLoaded('userRoles')) {
            return $this->userRoles->contains('role', $role);
        }

        return $this->userRoles()->where('role', $role)->exists();
    }

    public function daftarRole(): array
    {
        $dariPivot = $this->relationLoaded('userRoles')
            ? $this->userRoles->pluck('role')->all()
            : $this->userRoles()->pluck('role')->all();

        return array_values(array_unique(array_merge([$this->role], $dariPivot)));
    }
}
