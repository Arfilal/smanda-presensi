<?php

namespace Tests\Feature;

use App\Models\PengajuanIzin;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiswaPengajuanIzinTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_siswa_dapat_mengirim_pengajuan_dengan_bukti_dokumen(): void
    {
        Storage::fake('public');
        $this->travelTo('2026-11-23 08:00:00');
        [$user, $siswa] = $this->buatSiswa();

        $this->actingAs($user)->post(route('siswa.izin.store'), [
            'jenis_izin' => 'sakit',
            'tgl_mulai' => '2026-11-24',
            'tgl_selesai' => '2026-11-25',
            'alasan' => 'Demam tinggi.',
            'bukti_dokumen' => UploadedFile::fake()->create('surat-dokter.pdf', 100, 'application/pdf'),
        ])->assertRedirect()->assertSessionHas('success');

        $izin = PengajuanIzin::firstOrFail();

        $this->assertDatabaseHas('pengajuan_izin', [
            'siswa_id' => $siswa->id,
            'jenis_izin' => 'sakit',
            'status_approval' => 'Pending',
        ]);
        $this->assertNotNull($izin->bukti_dokumen);
        Storage::disk('public')->assertExists($izin->bukti_dokumen);
    }

    public function test_siswa_tidak_dapat_mengajukan_tanggal_lampau(): void
    {
        $this->travelTo('2026-11-23 08:00:00');
        [$user] = $this->buatSiswa();

        $this->actingAs($user)->post(route('siswa.izin.store'), [
            'jenis_izin' => 'izin',
            'tgl_mulai' => '2026-11-22',
            'tgl_selesai' => '2026-11-23',
            'alasan' => 'Keperluan keluarga.',
        ])->assertSessionHasErrors('tgl_mulai');

        $this->assertDatabaseCount('pengajuan_izin', 0);
    }

    public function test_siswa_tidak_dapat_mengajukan_rentang_yang_bentrok(): void
    {
        $this->travelTo('2026-11-23 08:00:00');
        [$user, $siswa] = $this->buatSiswa();

        PengajuanIzin::create([
            'siswa_id' => $siswa->id,
            'tgl_pengajuan' => '2026-11-23',
            'tgl_mulai' => '2026-11-24',
            'tgl_selesai' => '2026-11-25',
            'jenis_izin' => 'izin',
            'alasan' => 'Pengajuan awal.',
            'status_approval' => 'Pending',
        ]);

        $this->actingAs($user)->post(route('siswa.izin.store'), [
            'jenis_izin' => 'sakit',
            'tgl_mulai' => '2026-11-25',
            'tgl_selesai' => '2026-11-26',
            'alasan' => 'Bentrok tanggal.',
        ])->assertSessionHas('error');

        $this->assertDatabaseCount('pengajuan_izin', 1);
    }

    public function test_pengajuan_ditolak_tidak_menghalangi_rentang_baru(): void
    {
        $this->travelTo('2026-11-23 08:00:00');
        [$user, $siswa] = $this->buatSiswa();

        PengajuanIzin::create([
            'siswa_id' => $siswa->id,
            'tgl_pengajuan' => '2026-11-23',
            'tgl_mulai' => '2026-11-24',
            'tgl_selesai' => '2026-11-25',
            'jenis_izin' => 'izin',
            'alasan' => 'Sudah ditolak.',
            'status_approval' => 'Ditolak',
        ]);

        $this->actingAs($user)->post(route('siswa.izin.store'), [
            'jenis_izin' => 'izin',
            'tgl_mulai' => '2026-11-24',
            'tgl_selesai' => '2026-11-25',
            'alasan' => 'Pengajuan ulang.',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseCount('pengajuan_izin', 2);
    }

    public function test_bukti_dokumen_dengan_tipe_tidak_diizinkan_ditolak(): void
    {
        Storage::fake('public');
        $this->travelTo('2026-11-23 08:00:00');
        [$user] = $this->buatSiswa();

        $this->actingAs($user)->post(route('siswa.izin.store'), [
            'jenis_izin' => 'sakit',
            'tgl_mulai' => '2026-11-24',
            'tgl_selesai' => '2026-11-24',
            'alasan' => 'Bukti tidak valid.',
            'bukti_dokumen' => UploadedFile::fake()->create('virus.exe', 10, 'application/octet-stream'),
        ])->assertSessionHasErrors('bukti_dokumen');

        $this->assertDatabaseCount('pengajuan_izin', 0);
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
