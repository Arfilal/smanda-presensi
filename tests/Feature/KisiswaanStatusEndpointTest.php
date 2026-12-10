<?php

namespace Tests\Feature;

use App\Models\PengajuanIzin;
use App\Models\Presensi;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class KisiswaanStatusEndpointTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_endpoint_status_mengembalikan_ringkasan_dan_data(): void
    {
        $this->travelTo('2026-11-23 07:00:00');
        $user = $this->buatKisiswaanUser();

        [$siswa1User, $siswa1] = $this->buatSiswa();
        [$siswa2User, $siswa2] = $this->buatSiswa();

        Presensi::create([
            'siswa_id' => $siswa1->id,
            'tgl_presensi' => '2026-11-23',
            'status' => 'hadir',
            'jam_masuk' => '06:30:00',
            'jam_pulang' => '15:50:00',
        ]);

        Presensi::create([
            'siswa_id' => $siswa2->id,
            'tgl_presensi' => '2026-11-23',
            'status' => 'alpa',
        ]);

        $izinPending = PengajuanIzin::create([
            'siswa_id' => $siswa1->id,
            'tgl_pengajuan' => '2026-11-23',
            'tgl_mulai' => '2026-11-24',
            'tgl_selesai' => '2026-11-24',
            'jenis_izin' => 'dispen',
            'alasan' => 'Lomba debate',
            'status_approval' => 'Pending',
        ]);

        $izinDisetujui = PengajuanIzin::create([
            'siswa_id' => $siswa2->id,
            'tgl_pengajuan' => '2026-11-23',
            'tgl_mulai' => '2026-11-25',
            'tgl_selesai' => '2026-11-25',
            'jenis_izin' => 'dispen',
            'alasan' => 'Kegiatan dinas',
            'status_approval' => 'Disetujui',
        ]);

        $this->actingAs($user)->getJson(route('kesiswaan.status'))
            ->assertOk()
            ->assertJsonPath('totalSiswa', 2)
            ->assertJsonPath('totalHadirHariIni', 1)
            ->assertJsonPath('totalDispenPending', 1)
            ->assertJsonPath('totalAlpha', 1)
            ->assertJsonPath('recentDispen.0.id', $izinPending->id)
            ->assertJsonPath('recentDispen.1.id', $izinDisetujui->id)
            ->assertJsonPath('dispen.0.id', $izinPending->id)
            ->assertJsonPath('dispen.1.id', $izinDisetujui->id)
            ->assertJsonPath('monitoring.0.siswa_id', $siswa1->id)
            ->assertJsonPath('monitoring.1.siswa_id', $siswa2->id);
    }

    private function buatKisiswaanUser(): User
    {
        return User::create([
            'name' => 'Kisiswaan Uji',
            'email' => uniqid('kisiswaan-').'@example.test',
            'password' => 'password',
            'role' => 'kesiswaan',
        ]);
    }

    private function buatSiswa(): array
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
            'kelas' => 'X-1',
            'jenis_kelamin' => 'L',
            'no_hp' => '081234567890',
        ]);

        return [$user, $siswa];
    }
}
