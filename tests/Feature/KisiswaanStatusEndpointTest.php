<?php

namespace Tests\Feature;

use App\Models\PengajuanIzin;
use App\Models\Presensi;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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
            ->assertJsonPath('monitoring.1.siswa_id', $siswa2->id)
            ->assertJsonPath('dispen.0.bukti_url', null)
            ->assertJsonPath('ringkasan_dispen.pending', 1)
            ->assertJsonPath('ringkasan_dispen.disetujui', 1)
            ->assertJsonPath('ringkasan_dispen.ditolak', 0)
            ->assertJsonPath('ringkasan_dispen.total', 2);
    }

    public function test_endpoint_status_menghormati_filter_status_kelas_dan_tanggal(): void
    {
        $this->travelTo('2026-11-23 07:00:00');
        $user = $this->buatKisiswaanUser();

        [$siswa1User, $siswa1] = $this->buatSiswa();
        [$siswa2User, $siswa2] = $this->buatSiswa();

        $pending = PengajuanIzin::create([
            'siswa_id' => $siswa1->id,
            'tgl_pengajuan' => '2026-11-23',
            'tgl_mulai' => '2026-11-24',
            'tgl_selesai' => '2026-11-24',
            'jenis_izin' => 'dispen',
            'alasan' => 'Lomba debate',
            'status_approval' => 'Pending',
        ]);

        PengajuanIzin::create([
            'siswa_id' => $siswa2->id,
            'tgl_pengajuan' => '2026-11-23',
            'tgl_mulai' => '2026-11-25',
            'tgl_selesai' => '2026-11-25',
            'jenis_izin' => 'dispen',
            'alasan' => 'Kegiatan dinas',
            'status_approval' => 'Disetujui',
        ]);

        $response = $this->actingAs($user)->getJson(route('kesiswaan.status', [
            'status' => 'Pending',
            'kelas' => 'X-1',
            'tanggal' => '2026-11-24',
        ]))
            ->assertOk()
            ->assertJsonPath('dispen.0.id', $pending->id);

        $this->assertCount(1, $response->json('dispen'));
        $this->assertSame(2, $response->json('ringkasan_dispen.total'));
    }

    public function test_endpoint_status_menampilkan_bukti_url_dispen(): void
    {
        $this->travelTo('2026-11-23 07:00:00');
        Storage::fake('public');

        $user = $this->buatKisiswaanUser();

        [$siswaUser, $siswa] = $this->buatSiswa();

        $bukti = UploadedFile::fake()->create('surat-tugas.pdf', 100, 'application/pdf');
        $path = $bukti->store('uploads/bukti-izin', 'public');

        PengajuanIzin::create([
            'siswa_id' => $siswa->id,
            'tgl_pengajuan' => '2026-11-23',
            'tgl_mulai' => '2026-11-24',
            'tgl_selesai' => '2026-11-24',
            'jenis_izin' => 'dispen',
            'alasan' => 'Lomba debate',
            'bukti_dokumen' => $path,
            'status_approval' => 'Pending',
        ]);

        $this->actingAs($user)->getJson(route('kesiswaan.status'))
            ->assertOk()
            ->assertJsonPath('dispen.0.bukti_url', asset('storage/'.$path))
            ->assertJsonPath('recentDispen.0.bukti_url', asset('storage/'.$path));
    }

    public function test_dashboard_dan_endpoint_menghormati_tanggal_dipilih_serta_tren_mingguan(): void
    {
        $this->travelTo('2026-11-23 07:00:00');
        $user = $this->buatKisiswaanUser();

        [$siswaUser, $siswa] = $this->buatSiswa();

        Presensi::create([
            'siswa_id' => $siswa->id,
            'tgl_presensi' => '2026-11-20',
            'status' => 'hadir',
            'jam_masuk' => '06:30:00',
            'jam_pulang' => '15:50:00',
        ]);

        $this->actingAs($user)->get(route('kesiswaan.dashboard', ['tanggal' => '2026-11-20']))
            ->assertOk()
            ->assertViewHas('tanggal', '2026-11-20')
            ->assertViewHas('totalHadirHariIni', 1);

        $response = $this->actingAs($user)->getJson(route('kesiswaan.status', ['tanggal' => '2026-11-20']))
            ->assertOk()
            ->assertJsonPath('tanggal', '2026-11-20')
            ->assertJsonPath('totalHadirHariIni', 1);

        $this->assertCount(7, $response->json('tren_mingguan'));
        $this->assertSame(1, collect($response->json('tren_mingguan'))->where('tanggal', '2026-11-20')->first()['hadir']);
    }

    public function test_rekap_global_memfilter_periode_dan_export_semua_kelas(): void
    {
        $this->travelTo('2026-11-23 07:00:00');
        $user = $this->buatKisiswaanUser();

        [$siswa1User, $siswa1] = $this->buatSiswa('X-1', 'Siswa Kelas Satu');
        [$siswa2User, $siswa2] = $this->buatSiswa('X-2', 'Siswa Kelas Dua');

        Presensi::create([
            'siswa_id' => $siswa1->id,
            'tgl_presensi' => '2026-11-10',
            'status' => 'hadir',
            'jam_masuk' => '06:30:00',
            'jam_pulang' => '15:50:00',
        ]);

        Presensi::create([
            'siswa_id' => $siswa2->id,
            'tgl_presensi' => '2026-11-10',
            'status' => 'sakit',
        ]);

        $this->actingAs($user)->get(route('kesiswaan.rekap', ['bulan' => 11, 'tahun' => 2026]))
            ->assertOk()
            ->assertViewHas('ringkasan.hadir', 1)
            ->assertViewHas('ringkasan.sakit', 1)
            ->assertSee('X-1')
            ->assertSee('X-2');

        $response = $this->actingAs($user)->get(route('kesiswaan.rekap.export', ['bulan' => 11, 'tahun' => 2026]));

        $response->assertOk();
        $this->assertStringContainsString('application/vnd.ms-excel', $response->headers->get('Content-Type'));
        $response->assertSee('DAFTAR HADIR SISWA KELAS X-1', false);
        $response->assertSee('DAFTAR HADIR SISWA KELAS X-2', false);
        $response->assertSee('Siswa Kelas Satu', false);
        $response->assertSee('Siswa Kelas Dua', false);

        $filtered = $this->actingAs($user)->get(route('kesiswaan.rekap.export', [
            'bulan' => 11,
            'tahun' => 2026,
            'kelas' => 'X-2',
        ]));

        $filtered->assertOk();
        $filtered->assertSee('Siswa Kelas Dua', false);
        $filtered->assertDontSee('Siswa Kelas Satu', false);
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
