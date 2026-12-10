<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\MappingWaliKelas;
use App\Models\PengajuanIzin;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_pengajuan_izin_mencatat_audit_log(): void
    {
        $this->travelTo('2026-11-23 08:00:00');
        [, $user] = $this->buatSiswa('X-1');

        $this->actingAs($user)->post(route('siswa.izin.store'), [
            'jenis_izin' => 'izin',
            'tgl_mulai' => '2026-11-24',
            'tgl_selesai' => '2026-11-24',
            'alasan' => 'Keperluan keluarga.',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'izin.pengajuan',
            'subject_type' => PengajuanIzin::class,
        ]);
    }

    public function test_approval_wali_kelas_mencatat_audit_log(): void
    {
        $wali = $this->buatUser('wali_kelas');
        MappingWaliKelas::create(['user_id' => $wali->id, 'nama_kelas' => 'X-1']);

        [$siswa] = $this->buatSiswa('X-1');
        $izin = $this->buatPengajuan($siswa, 'izin');

        $this->actingAs($wali)->post(route('walikelas.izin.update', $izin->id), [
            'status_approval' => 'Disetujui',
        ])->assertSessionHas('success');

        $log = AuditLog::where('action', 'izin.approval')->firstOrFail();

        $this->assertSame($wali->id, $log->user_id);
        $this->assertSame($izin->id, $log->subject_id);
        $this->assertSame('Pending', $log->metadata['status_lama']);
        $this->assertSame('Disetujui', $log->metadata['status_baru']);
    }

    public function test_approval_kesiswaan_mencatat_audit_log(): void
    {
        $kesiswaan = $this->buatUser('kesiswaan');
        [$siswa] = $this->buatSiswa('X-1');
        $izin = $this->buatPengajuan($siswa, 'dispen');

        $this->actingAs($kesiswaan)->post(route('kesiswaan.dispen.update', $izin->id), [
            'status_approval' => 'Ditolak',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $kesiswaan->id,
            'action' => 'dispen.approval',
            'subject_id' => $izin->id,
        ]);
    }

    public function test_operator_dapat_melihat_halaman_audit(): void
    {
        $operator = $this->buatUser('operator');
        AuditLog::catat('izin.approval', null, ['contoh' => 'nilai']);

        $this->actingAs($operator)->get(route('operator.audit'))
            ->assertOk()
            ->assertSee('izin.approval');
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

    private function buatSiswa(string $kelas = 'X-1'): array
    {
        $user = $this->buatUser('siswa');

        $siswa = Siswa::create([
            'user_id' => $user->id,
            'nisn' => uniqid('nisn-'),
            'nama_lengkap' => 'Siswa Uji',
            'kelas' => $kelas,
            'jenis_kelamin' => 'L',
            'no_hp' => '081234567890',
        ]);

        return [$siswa, $user];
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
