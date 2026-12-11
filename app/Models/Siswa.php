<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Siswa extends Model
{
    use HasFactory;

    public const STATUS_AKTIF = 'aktif';

    public const STATUS_LULUS = 'lulus';

    public const STATUS_MUTASI = 'mutasi';

    protected $table = 'siswas';

    protected $fillable = [
        'user_id',
        'nisn',
        'nama_lengkap',
        'kelas',
        'jenis_kelamin',
        'no_hp',
        'alamat',
        'foto',
        'status_siswa',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopeAktif($query)
    {
        return $query->where('status_siswa', self::STATUS_AKTIF);
    }

    public function presensis()
    {
        return $this->hasMany(Presensi::class, 'siswa_id');
    }

    public function pengajuanIzins()
    {
        return $this->hasMany(PengajuanIzin::class, 'siswa_id');
    }

    public function rekapKbms()
    {
        return $this->hasMany(RekapKbm::class, 'siswa_id');
    }
}
