<?php

namespace Tests\Feature;

use App\Models\MappingGuru;
use App\Models\Presensi;
use App\Models\RekapKbm;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class GuruMapelStatusEndpointTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_endpoint_status_mengembalikan_data_kelas_ampuan_milik_guru_sendiri(): void
    {
        $this->travelTo('2026-11-23 07:00:00');

        $guru = $this->buatGuruUser(['X-1']);
        $guruLain = $this->buatGuruUser(['X-1']);

        [$siswa1User, $siswa1] = $this->buatSiswa('X-1');
        [$siswa2User, $siswa2] = $this->buatSiswa('X-1');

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

        RekapKbm::create([
            'user_id' => $guru->id,
            'siswa_id' => $siswa1->id,
            'tanggal' => '2026-11-23',
            'kelas' => 'X-1',
            'status_fisik' => 'hadir',
        ]);

        RekapKbm::create([
            'user_id' => $guruLain->id,
            'siswa_id' => $siswa1->id,
            'tanggal' => '2026-11-23',
            'kelas' => 'X-1',
            'status_fisik' => 'bolos',
        ]);

        RekapKbm::create([
            'user_id' => $guru->id,
            'siswa_id' => $siswa2->id,
            'tanggal' => '2026-11-23',
            'kelas' => 'X-1',
            'status_fisik' => 'hadir_manual',
        ]);

        $this->actingAs($guru)->getJson(route('gurumapel.status', ['kelas' => 'X-1']))
            ->assertOk()
            ->assertJsonPath('kelas', 'X-1')
            ->assertJsonPath('totalKelas', 1)
            ->assertJsonPath('totalSiswa', 2)
            ->assertJsonPath('totalVerifikasi', 2)
            ->assertJsonPath('totalHadirHariIni', 1)
            ->assertJsonPath('totalDispenIzinSakitHariIni', 0)
            ->assertJsonPath('status_sistem.teks', 'Geofencing Aktif')
            ->assertJsonPath('status_sistem.libur', false)
            ->assertJsonPath('metrik.tepatWaktu', 1)
            ->assertJsonPath('metrik.terlambat', 0)
            ->assertJsonPath('metrik.sakit', 0)
            ->assertJsonPath('metrik.izin', 0)
            ->assertJsonPath('metrik.belumAbsen', 0)
            ->assertJsonPath('siswas.0.id', $siswa1->id)
            ->assertJsonPath('siswas.0.presensi_status', 'hadir')
            ->assertJsonPath('siswas.0.presensi_label', 'Hadir')
            ->assertJsonPath('siswas.0.presensi_badge', 'bg-success')
            ->assertJsonPath('siswas.0.status_fisik', 'hadir')
            ->assertJsonPath('siswas.0.mismatch', false)
            ->assertJsonPath('siswas.1.id', $siswa2->id)
            ->assertJsonPath('siswas.1.presensi_label', 'Alpa')
            ->assertJsonPath('siswas.1.presensi_badge', 'bg-danger')
            ->assertJsonPath('siswas.1.status_fisik', 'hadir_manual')
            ->assertJsonPath('siswas.1.mismatch', true);
    }

    public function test_endpoint_status_menolak_kelas_yang_bukan_ampuan(): void
    {
        $this->travelTo('2026-11-23 07:00:00');
        $guru = $this->buatGuruUser(['X-1']);

        $this->actingAs($guru)->getJson(route('gurumapel.status', ['kelas' => 'X-999']))
            ->assertForbidden();
    }

    public function test_guru_dapat_menyimpan_dan_memperbarui_verifikasi_kbm(): void
    {
        $this->travelTo('2026-11-23 07:00:00');
        $guru = $this->buatGuruUser(['X-1']);
        [$siswaUser, $siswa] = $this->buatSiswa('X-1');

        $this->from(route('gurumapel.kbm', ['kelas' => 'X-1']))
            ->actingAs($guru)
            ->post(route('gurumapel.kbm.store'), [
                'siswa_id' => $siswa->id,
                'kelas' => 'X-1',
                'status_fisik' => 'bolos',
            ])
            ->assertRedirect(route('gurumapel.kbm', ['kelas' => 'X-1']))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('rekap_kbm', [
            'user_id' => $guru->id,
            'siswa_id' => $siswa->id,
            'tanggal' => '2026-11-23',
            'kelas' => 'X-1',
            'status_fisik' => 'bolos',
        ]);

        $this->actingAs($guru)
            ->post(route('gurumapel.kbm.store'), [
                'siswa_id' => $siswa->id,
                'kelas' => 'X-1',
                'status_fisik' => 'hadir',
            ])
            ->assertRedirect();

        $this->assertSame(1, RekapKbm::where('user_id', $guru->id)->where('siswa_id', $siswa->id)->count());
        $this->assertDatabaseHas('rekap_kbm', [
            'user_id' => $guru->id,
            'siswa_id' => $siswa->id,
            'status_fisik' => 'hadir',
        ]);
    }

    public function test_guru_tidak_dapat_menyimpan_verifikasi_untuk_kelas_di_luar_ampuan(): void
    {
        $this->travelTo('2026-11-23 07:00:00');
        $guru = $this->buatGuruUser(['X-1']);
        [$siswaUser, $siswa] = $this->buatSiswa('X-999');

        $this->actingAs($guru)
            ->post(route('gurumapel.kbm.store'), [
                'siswa_id' => $siswa->id,
                'kelas' => 'X-999',
                'status_fisik' => 'hadir',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('rekap_kbm', [
            'user_id' => $guru->id,
            'siswa_id' => $siswa->id,
        ]);
    }

    public function test_guru_tidak_dapat_menyimpan_verifikasi_untuk_siswa_dari_kelas_lain(): void
    {
        $this->travelTo('2026-11-23 07:00:00');
        $guru = $this->buatGuruUser(['X-1', 'X-2']);
        [$siswaUser, $siswa] = $this->buatSiswa('X-2');

        $this->actingAs($guru)
            ->post(route('gurumapel.kbm.store'), [
                'siswa_id' => $siswa->id,
                'kelas' => 'X-1',
                'status_fisik' => 'hadir',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('rekap_kbm', [
            'user_id' => $guru->id,
            'siswa_id' => $siswa->id,
        ]);
    }

    public function test_endpoint_status_memerlukan_role_guru_mapel(): void
    {
        [$siswaUser, $siswa] = $this->buatSiswa('X-1');

        $this->actingAs($siswaUser)->getJson(route('gurumapel.status'))
            ->assertRedirect(route('siswa.dashboard'));
    }

    private function buatGuruUser(array $kelasDiampu): User
    {
        $user = User::create([
            'name' => 'Guru Mapel Uji',
            'email' => uniqid('guru-').'@example.test',
            'password' => 'password',
            'role' => 'guru_mapel',
        ]);

        foreach ($kelasDiampu as $kelas) {
            MappingGuru::create([
                'user_id' => $user->id,
                'nama_kelas' => $kelas,
            ]);
        }

        return $user;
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
