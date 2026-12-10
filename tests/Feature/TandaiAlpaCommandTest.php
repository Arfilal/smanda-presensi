<?php

namespace Tests\Feature;

use App\Models\PengajuanIzin;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class TandaiAlpaCommandTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_command_menandai_alpa_setelah_jam_pulang(): void
    {
        $this->travelTo('2026-11-23 16:30:00');
        [, $siswa] = $this->buatSiswa();

        $this->artisan('presensi:tandai-alpa')->assertSuccessful();

        $this->assertDatabaseHas('presensis', [
            'siswa_id' => $siswa->id,
            'tgl_presensi' => '2026-11-23',
            'status' => 'alpa',
        ]);
    }

    public function test_command_tidak_menandai_alpa_pada_akhir_pekan(): void
    {
        $this->travelTo('2026-11-22 16:30:00');
        [, $siswa] = $this->buatSiswa();

        $this->artisan('presensi:tandai-alpa')->assertSuccessful();

        $this->assertDatabaseMissing('presensis', [
            'siswa_id' => $siswa->id,
            'tgl_presensi' => '2026-11-22',
        ]);
    }

    public function test_command_tidak_menimpa_tanggal_izin_yang_disetujui(): void
    {
        $this->travelTo('2026-11-23 16:30:00');
        [, $siswa] = $this->buatSiswa();

        PengajuanIzin::create([
            'siswa_id' => $siswa->id,
            'tgl_pengajuan' => '2026-11-23',
            'tgl_mulai' => '2026-11-23',
            'tgl_selesai' => '2026-11-23',
            'jenis_izin' => 'sakit',
            'alasan' => 'Demam',
            'status_approval' => 'Disetujui',
        ]);

        $this->artisan('presensi:tandai-alpa')->assertSuccessful();

        $this->assertDatabaseHas('presensis', [
            'siswa_id' => $siswa->id,
            'tgl_presensi' => '2026-11-23',
            'status' => 'sakit',
        ]);
        $this->assertDatabaseMissing('presensis', [
            'siswa_id' => $siswa->id,
            'tgl_presensi' => '2026-11-23',
            'status' => 'alpa',
        ]);
    }

    public function test_command_idempoten_tidak_membuat_baris_ganda(): void
    {
        $this->travelTo('2026-11-23 16:30:00');
        [, $siswa] = $this->buatSiswa();

        $this->artisan('presensi:tandai-alpa')->assertSuccessful();
        $this->artisan('presensi:tandai-alpa')->assertSuccessful();

        $this->assertDatabaseCount('presensis', 1);
        $this->assertDatabaseHas('presensis', [
            'siswa_id' => $siswa->id,
            'tgl_presensi' => '2026-11-23',
            'status' => 'alpa',
        ]);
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
