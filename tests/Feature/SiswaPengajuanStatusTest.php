<?php

namespace Tests\Feature;

use App\Models\PengajuanIzin;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class SiswaPengajuanStatusTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_mengembalikan_status_pengajuan_milik_siswa(): void
    {
        [$user, $siswa] = $this->buatSiswa();

        $pending = $this->buatPengajuan($siswa, 'dispen', 'Pending');
        $this->buatPengajuan($siswa, 'sakit', 'Disetujui');

        $this->actingAs($user)->getJson(route('siswa.izin.status'))
            ->assertOk()
            ->assertJson(['pending' => 1])
            ->assertJsonCount(2, 'pengajuans')
            ->assertJsonFragment([
                'id' => $pending->id,
                'jenis_izin' => 'dispen',
                'status_approval' => 'Pending',
            ]);
    }

    public function test_tidak_mengembalikan_pengajuan_siswa_lain(): void
    {
        [$user, $siswa] = $this->buatSiswa();
        $this->buatPengajuan($siswa, 'izin', 'Pending');

        [, $siswaLain] = $this->buatSiswa();
        $milikLain = $this->buatPengajuan($siswaLain, 'sakit', 'Disetujui');

        $this->actingAs($user)->getJson(route('siswa.izin.status'))
            ->assertOk()
            ->assertJsonCount(1, 'pengajuans')
            ->assertJsonMissing(['id' => $milikLain->id]);
    }

    private function buatSiswa(string $kelas = 'X-1'): array
    {
        $user = User::create([
            'name' => 'Siswa Uji',
            'email' => uniqid('siswa-').'@example.test',
            'password' => 'password',
            'role' => 'siswa',
        ]);

        $siswa = Siswa::create([
            'user_id' => $user->id,
            'nisn' => uniqid('nisn-'),
            'nama_lengkap' => 'Siswa Uji',
            'kelas' => $kelas,
            'jenis_kelamin' => 'L',
            'no_hp' => '081234567890',
        ]);

        return [$user, $siswa];
    }

    private function buatPengajuan(Siswa $siswa, string $jenis, string $status): PengajuanIzin
    {
        return PengajuanIzin::create([
            'siswa_id' => $siswa->id,
            'tgl_pengajuan' => '2026-11-23',
            'tgl_mulai' => '2026-11-24',
            'tgl_selesai' => '2026-11-24',
            'jenis_izin' => $jenis,
            'alasan' => 'Pengajuan uji.',
            'status_approval' => $status,
        ]);
    }
}
