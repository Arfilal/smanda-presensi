<?php

namespace Tests\Feature;

use App\Models\MappingWaliKelas;
use App\Models\PengajuanIzin;
use App\Models\Presensi;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WaliKelasStatusEndpointTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_endpoint_status_mengembalikan_ringkasan_dan_data_siswa(): void
    {
        $this->travelTo('2026-11-23 07:00:00');
        $user = $this->buatWaliKelasUser();
        MappingWaliKelas::create(['user_id' => $user->id, 'nama_kelas' => 'X-1']);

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

        $this->actingAs($user)->getJson(route('walikelas.status'))
            ->assertOk()
            ->assertJsonPath('kelas', 'X-1')
            ->assertJsonPath('totalSiswa', 2)
            ->assertJsonPath('hadirHariIni', 1)
            ->assertJsonPath('terlambatHariIni', 0)
            ->assertJsonPath('dispenHariIni', 0)
            ->assertJsonPath('izinHariIni', 0)
            ->assertJsonPath('sakitHariIni', 0)
            ->assertJsonPath('alpaHariIni', 1)
            ->assertJsonPath('izinPending', 0)
            ->assertJsonPath('siswas.0.id', $siswa1->id)
            ->assertJsonPath('siswas.0.status', 'hadir')
            ->assertJsonPath('siswas.0.jam_masuk', '06:30:00')
            ->assertJsonPath('siswas.0.persentase', '100.0%')
            ->assertJsonPath('siswas.0.detail_url', route('walikelas.siswa.detail', $siswa1->id))
            ->assertJsonPath('siswas.1.status', 'alpa')
            ->assertJsonPath('siswas.1.persentase', '0.0%')
            ->assertJsonPath('pengajuans', []);
    }

    public function test_endpoint_status_menampilkan_pengajuan_izin_sakit(): void
    {
        $this->travelTo('2026-11-23 07:00:00');
        $user = $this->buatWaliKelasUser();
        MappingWaliKelas::create(['user_id' => $user->id, 'nama_kelas' => 'X-1']);

        [$siswaUser, $siswa] = $this->buatSiswa('X-1');

        $izin = PengajuanIzin::create([
            'siswa_id' => $siswa->id,
            'tgl_pengajuan' => '2026-11-23',
            'tgl_mulai' => '2026-11-24',
            'tgl_selesai' => '2026-11-24',
            'jenis_izin' => 'izin',
            'alasan' => 'Keperluan keluarga',
            'status_approval' => 'Pending',
        ]);

        $this->actingAs($user)->getJson(route('walikelas.status'))
            ->assertOk()
            ->assertJsonPath('izinPending', 1)
            ->assertJsonPath('pengajuans.0.id', $izin->id)
            ->assertJsonPath('pengajuans.0.jenis_izin', 'izin')
            ->assertJsonPath('pengajuans.0.status_approval', 'Pending')
            ->assertJsonPath('pengajuans.0.url', route('walikelas.izin.update', $izin->id))
            ->assertJsonPath('pengajuans.0.bukti_url', null);
    }

    public function test_endpoint_status_menampilkan_bukti_url_pengajuan(): void
    {
        $this->travelTo('2026-11-23 07:00:00');
        Storage::fake('public');

        $user = $this->buatWaliKelasUser();
        MappingWaliKelas::create(['user_id' => $user->id, 'nama_kelas' => 'X-1']);

        [$siswaUser, $siswa] = $this->buatSiswa('X-1');

        $bukti = UploadedFile::fake()->create('surat-dokter.pdf', 100, 'application/pdf');
        $path = $bukti->store('uploads/bukti-izin', 'public');

        $izin = PengajuanIzin::create([
            'siswa_id' => $siswa->id,
            'tgl_pengajuan' => '2026-11-23',
            'tgl_mulai' => '2026-11-24',
            'tgl_selesai' => '2026-11-24',
            'jenis_izin' => 'izin',
            'alasan' => 'Keperluan keluarga',
            'bukti_dokumen' => $path,
            'status_approval' => 'Pending',
        ]);

        $this->actingAs($user)->getJson(route('walikelas.status'))
            ->assertOk()
            ->assertJsonPath('pengajuans.0.bukti_url', asset('storage/'.$path));
    }

    public function test_endpoint_status_mengembalikan_data_kosong_bila_user_belum_dimapping(): void
    {
        $this->travelTo('2026-11-23 07:00:00');
        $user = $this->buatWaliKelasUser();

        $this->actingAs($user)->getJson(route('walikelas.status'))
            ->assertOk()
            ->assertJsonPath('kelas', null)
            ->assertJsonPath('totalSiswa', 0)
            ->assertJsonPath('hadirHariIni', 0)
            ->assertJsonPath('alpaHariIni', 0)
            ->assertJsonPath('izinPending', 0)
            ->assertJsonPath('siswas', [])
            ->assertJsonPath('pengajuans', []);
    }

    public function test_wali_kelas_dapat_melihat_detail_siswa_binaan(): void
    {
        $this->travelTo('2026-11-23 07:00:00');
        $user = $this->buatWaliKelasUser();
        MappingWaliKelas::create(['user_id' => $user->id, 'nama_kelas' => 'X-1']);

        [$siswaUser, $siswa] = $this->buatSiswa('X-1');

        Presensi::create([
            'siswa_id' => $siswa->id,
            'tgl_presensi' => '2026-11-23',
            'status' => 'hadir',
            'jam_masuk' => '06:30:00',
            'jam_pulang' => '15:50:00',
        ]);

        $this->actingAs($user)->get(route('walikelas.siswa.detail', $siswa->id))
            ->assertOk()
            ->assertSee($siswa->nama_lengkap)
            ->assertSee('100.0%');
    }

    public function test_wali_kelas_tidak_dapat_melihat_detail_siswa_di_luar_binaan(): void
    {
        $user = $this->buatWaliKelasUser();
        MappingWaliKelas::create(['user_id' => $user->id, 'nama_kelas' => 'X-1']);

        [$siswaUser, $siswa] = $this->buatSiswa('X-2');

        $this->actingAs($user)->get(route('walikelas.siswa.detail', $siswa->id))
            ->assertForbidden();
    }

    public function test_rekap_memfilter_periode_dan_export_berisi_hanya_kelas_binaan(): void
    {
        $this->travelTo('2026-11-23 07:00:00');
        $user = $this->buatWaliKelasUser();
        MappingWaliKelas::create(['user_id' => $user->id, 'nama_kelas' => 'X-1']);

        [$siswaUser, $siswa] = $this->buatSiswa('X-1', 'Siswa Binaan Uji');
        [$siswaLainUser, $siswaLain] = $this->buatSiswa('X-2', 'Siswa Luar Uji');

        Presensi::create([
            'siswa_id' => $siswa->id,
            'tgl_presensi' => '2026-11-10',
            'status' => 'hadir',
            'jam_masuk' => '06:30:00',
            'jam_pulang' => '15:50:00',
        ]);

        Presensi::create([
            'siswa_id' => $siswa->id,
            'tgl_presensi' => '2026-10-10',
            'status' => 'sakit',
        ]);

        Presensi::create([
            'siswa_id' => $siswaLain->id,
            'tgl_presensi' => '2026-11-10',
            'status' => 'hadir',
            'jam_masuk' => '06:30:00',
            'jam_pulang' => '15:50:00',
        ]);

        $this->actingAs($user)->get(route('walikelas.rekap', ['bulan' => 11, 'tahun' => 2026]))
            ->assertOk()
            ->assertViewHas('periode', '2026-11')
            ->assertSee($siswa->nama_lengkap)
            ->assertDontSee($siswaLain->nama_lengkap);

        $response = $this->actingAs($user)->get(route('walikelas.rekap.export', ['periode' => '2026-11']));

        $response->assertOk();
        $this->assertStringContainsString('application/vnd.ms-excel', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('daftar-hadir-x-1-2026-11.xls', $response->headers->get('Content-Disposition'));
        $response->assertSee('DAFTAR HADIR SISWA KELAS X-1', false);
        $response->assertSee($siswa->nama_lengkap, false);
        $response->assertDontSee($siswaLain->nama_lengkap, false);
    }

    public function test_endpoint_status_memerlukan_role_wali_kelas(): void
    {
        [$siswaUser, $siswa] = $this->buatSiswa('X-1');

        $this->actingAs($siswaUser)->getJson(route('walikelas.status'))
            ->assertRedirect(route('siswa.dashboard'));
    }

    private function buatWaliKelasUser(): User
    {
        return User::create([
            'name' => 'Wali Kelas Uji',
            'email' => uniqid('walikelas-').'@example.test',
            'password' => 'password',
            'role' => 'wali_kelas',
        ]);
    }

    private function buatSiswa(string $kelas = 'X-1', string $nama = 'Siswa Uji'): array
    {
        $user = User::create([
            'name' => $nama,
            'email' => uniqid('siswa-').'@example.test',
            'password' => 'password',
            'role' => 'siswa',
        ]);

        $siswa = Siswa::create([
            'user_id' => $user->id,
            'nisn' => uniqid('nisn-'),
            'nama_lengkap' => $nama,
            'kelas' => $kelas,
            'jenis_kelamin' => 'L',
            'no_hp' => '081234567890',
        ]);

        return [$user, $siswa];
    }
}
