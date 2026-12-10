<?php

namespace Tests\Feature;

use App\Models\PengajuanIzin;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class SiswaStatusEndpointTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_endpoint_status_mengembalikan_status_hari_ini(): void
    {
        $this->travelTo('2026-11-23 07:00:00');
        [$user] = $this->buatSiswa();

        $this->actingAs($user)->getJson(route('siswa.status'))
            ->assertOk()
            ->assertJsonPath('siswa', true)
            ->assertJsonPath('sesi', 'masuk')
            ->assertJsonPath('jadwal.jam_masuk', '06:00')
            ->assertJsonPath('jadwal.jam_pulang', '16:00')
            ->assertJsonStructure([
                'server_time',
                'server_time_display',
                'ringkasan' => ['totalHadir', 'totalTerlambat', 'totalPulangCepat', 'totalAlpha'],
            ]);
    }

    public function test_endpoint_status_menyertakan_jumlah_izin_pending(): void
    {
        $this->travelTo('2026-11-23 07:00:00');
        [$user, $siswa] = $this->buatSiswa();

        PengajuanIzin::create([
            'siswa_id' => $siswa->id,
            'tgl_pengajuan' => '2026-11-23',
            'tgl_mulai' => '2026-11-24',
            'tgl_selesai' => '2026-11-24',
            'jenis_izin' => 'izin',
            'alasan' => 'Keperluan keluarga',
            'status_approval' => 'Pending',
        ]);

        $this->actingAs($user)->getJson(route('siswa.status'))
            ->assertOk()
            ->assertJsonPath('izin_pending', 1);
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
}
