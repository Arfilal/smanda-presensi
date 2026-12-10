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
            ->assertJsonPath('alpaHariIni', 1)
            ->assertJsonPath('izinPending', 0)
            ->assertJsonPath('siswas.0.id', $siswa1->id)
            ->assertJsonPath('siswas.0.status', 'hadir')
            ->assertJsonPath('siswas.0.jam_masuk', '06:30:00')
            ->assertJsonPath('siswas.1.status', 'alpa')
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
