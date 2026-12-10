<?php

namespace Tests\Feature;

use App\Models\MappingWaliKelas;
use App\Models\PengajuanIzin;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ApprovalIzinOtorisasiTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_wali_kelas_dapat_menyetujui_izin_kelas_binaan(): void
    {
        $wali = $this->buatWaliKelas('X-1');
        $siswa = $this->buatSiswa('X-1');
        $izin = $this->buatPengajuan($siswa, 'izin');

        $this->actingAs($wali)->post(route('walikelas.izin.update', $izin->id), [
            'status_approval' => 'Disetujui',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('pengajuan_izin', [
            'id' => $izin->id,
            'status_approval' => 'Disetujui',
        ]);
    }

    public function test_wali_kelas_tidak_bisa_menyetujui_kelas_lain(): void
    {
        $wali = $this->buatWaliKelas('X-1');
        $siswa = $this->buatSiswa('X-2');
        $izin = $this->buatPengajuan($siswa, 'izin');

        $this->actingAs($wali)->post(route('walikelas.izin.update', $izin->id), [
            'status_approval' => 'Disetujui',
        ])->assertStatus(403);

        $this->assertDatabaseHas('pengajuan_izin', [
            'id' => $izin->id,
            'status_approval' => 'Pending',
        ]);
    }

    public function test_wali_kelas_tidak_bisa_menyetujui_dispen(): void
    {
        $wali = $this->buatWaliKelas('X-1');
        $siswa = $this->buatSiswa('X-1');
        $izin = $this->buatPengajuan($siswa, 'dispen');

        $this->actingAs($wali)->post(route('walikelas.izin.update', $izin->id), [
            'status_approval' => 'Disetujui',
        ])->assertStatus(403);
    }

    public function test_kesiswaan_tidak_bisa_menyetujui_izin_biasa(): void
    {
        $kesiswaan = $this->buatUser('kesiswaan');
        $siswa = $this->buatSiswa('X-1');
        $izin = $this->buatPengajuan($siswa, 'izin');

        $this->actingAs($kesiswaan)->post(route('kesiswaan.dispen.update', $izin->id), [
            'status_approval' => 'Disetujui',
        ])->assertStatus(403);
    }

    public function test_kesiswaan_dapat_menyetujui_dispen(): void
    {
        $kesiswaan = $this->buatUser('kesiswaan');
        $siswa = $this->buatSiswa('X-1');
        $izin = $this->buatPengajuan($siswa, 'dispen');

        $this->actingAs($kesiswaan)->post(route('kesiswaan.dispen.update', $izin->id), [
            'status_approval' => 'Disetujui',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('pengajuan_izin', [
            'id' => $izin->id,
            'status_approval' => 'Disetujui',
        ]);
    }

    private function buatWaliKelas(string $kelas): User
    {
        $user = $this->buatUser('wali_kelas');

        MappingWaliKelas::create([
            'user_id' => $user->id,
            'nama_kelas' => $kelas,
        ]);

        return $user;
    }

    private function buatUser(string $role): User
    {
        return User::create([
            'name' => ucfirst($role).' Uji',
            'email' => uniqid($role.'-').'@example.test',
            'password' => 'password',
            'role' => $role,
        ]);
    }

    private function buatSiswa(string $kelas): Siswa
    {
        $user = $this->buatUser('siswa');

        return Siswa::create([
            'user_id' => $user->id,
            'nisn' => uniqid('nisn-'),
            'nama_lengkap' => 'Siswa Uji',
            'kelas' => $kelas,
            'jenis_kelamin' => 'L',
            'no_hp' => '081234567890',
        ]);
    }

    private function buatPengajuan(Siswa $siswa, string $jenis): PengajuanIzin
    {
        return PengajuanIzin::create([
            'siswa_id' => $siswa->id,
            'tgl_pengajuan' => '2026-11-23',
            'tgl_mulai' => '2026-11-24',
            'tgl_selesai' => '2026-11-24',
            'jenis_izin' => $jenis,
            'alasan' => 'Pengajuan uji.',
            'status_approval' => 'Pending',
        ]);
    }
}
