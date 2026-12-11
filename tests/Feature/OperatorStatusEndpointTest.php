<?php

namespace Tests\Feature;

use App\Models\HariLibur;
use App\Models\MappingGuru;
use App\Models\MappingWaliKelas;
use App\Models\PengaturanJam;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OperatorStatusEndpointTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_endpoint_status_mengembalikan_ringkasan_dan_semua_data(): void
    {
        $operator = $this->buatUser('operator');
        $guru = $this->buatUser('guru_mapel');
        [$siswaUser, $siswa] = $this->buatSiswa('X-1');

        MappingGuru::create(['user_id' => $guru->id, 'nama_kelas' => 'X-1']);
        MappingGuru::create(['user_id' => $guru->id, 'nama_kelas' => 'X-2']);

        PengaturanJam::create([
            'tanggal' => '2026-12-25',
            'jam_masuk' => '08:00:00',
            'jam_pulang' => '12:00:00',
            'keterangan' => 'Kegiatan khusus',
        ]);

        HariLibur::create([
            'tanggal' => '2026-12-25',
            'keterangan' => 'Hari Libur',
        ]);

        $response = $this->actingAs($operator)->getJson(route('operator.status'))
            ->assertOk()
            ->assertJsonPath('totalUsers', 3)
            ->assertJsonPath('totalSiswa', 1)
            ->assertJsonPath('totalGuruMapel', 1)
            ->assertJsonPath('totalRombel', 1)
            ->assertJsonPath('logs.0.user_name', $guru->name)
            ->assertJsonPath('users.0.id', $operator->id)
            ->assertJsonPath('siswas.0.id', $siswa->id)
            ->assertJsonPath('jadwals.0.tanggal', '2026-12-25')
            ->assertJsonPath('liburs.0.keterangan', 'Hari Libur');

        $this->assertEqualsCanonicalizing(['X-1', 'X-2'], array_column($response->json('logs'), 'nama_kelas'));
        $this->assertEqualsCanonicalizing(['X-1', 'X-2'], array_column($response->json('mappingsGuru'), 'nama_kelas'));
        $this->assertArrayNotHasKey('auditLogs', $response->json());
    }

    public function test_mapping_guru_menolak_user_bukan_guru_dan_duplikat(): void
    {
        $operator = $this->buatUser('operator');
        $guru = $this->buatUser('guru_mapel');
        [$siswaUser, $siswa] = $this->buatSiswa('X-1');

        $this->actingAs($operator)
            ->post(route('operator.mapping.guru.store'), [
                'user_id' => $siswaUser->id,
                'nama_kelas' => 'X-1',
            ])
            ->assertSessionHasErrors('user_id');

        MappingGuru::create(['user_id' => $guru->id, 'nama_kelas' => 'X-1']);

        $this->actingAs($operator)
            ->post(route('operator.mapping.guru.store'), [
                'user_id' => $guru->id,
                'nama_kelas' => 'X-1',
            ])
            ->assertSessionHasErrors('nama_kelas');

        $this->assertSame(1, MappingGuru::where('user_id', $guru->id)->where('nama_kelas', 'X-1')->count());
    }

    public function test_mapping_wali_menolak_user_bukan_wali_kelas(): void
    {
        $operator = $this->buatUser('operator');
        $guru = $this->buatUser('guru_mapel');

        $this->actingAs($operator)
            ->post(route('operator.mapping.wali.store'), [
                'user_id' => $guru->id,
                'nama_kelas' => 'X-1',
            ])
            ->assertSessionHasErrors('user_id');

        $this->assertDatabaseMissing('mapping_wali_kelas', ['user_id' => $guru->id]);
    }

    public function test_jadwal_menolak_tanggal_duplikat(): void
    {
        $operator = $this->buatUser('operator');

        PengaturanJam::create([
            'tanggal' => '2026-12-25',
            'jam_masuk' => '08:00:00',
            'jam_pulang' => '12:00:00',
            'keterangan' => 'Pertama',
        ]);

        $this->actingAs($operator)
            ->post(route('operator.jadwal.store'), [
                'tanggal' => '2026-12-25',
                'jam_masuk' => '09:00:00',
                'jam_pulang' => '13:00:00',
                'keterangan' => 'Duplikat',
            ])
            ->assertSessionHasErrors('tanggal');

        $this->assertSame(1, PengaturanJam::whereDate('tanggal', '2026-12-25')->count());
    }

    public function test_operator_dapat_mengedit_pengguna(): void
    {
        $operator = $this->buatUser('operator');
        $target = $this->buatUser('siswa');

        $this->actingAs($operator)
            ->put(route('operator.users.update', $target->id), [
                'name' => 'Nama Baru',
                'email' => 'baru-'.uniqid().'@example.test',
                'password' => 'password-baru',
                'status_akun' => 'aktif',
                'roles' => ['siswa', 'guru_mapel'],
            ])
            ->assertRedirect(route('operator.users'));

        $target->refresh();

        $this->assertSame('Nama Baru', $target->name);
        $this->assertSame('guru_mapel', $target->role);
        $this->assertTrue($target->hasRole('siswa'));
        $this->assertTrue($target->hasRole('guru_mapel'));
        $this->assertSame(2, $target->userRoles()->count());
        $this->assertTrue(Hash::check('password-baru', $target->password));
    }

    public function test_endpoint_status_menghormati_pencarian_dan_filter_role(): void
    {
        $operator = $this->buatUser('operator');
        $guru = $this->buatUser('guru_mapel');
        [$siswaUser, $siswa] = $this->buatSiswa('X-1');

        $response = $this->actingAs($operator)->getJson(route('operator.status', [
            'q' => $guru->email,
            'role' => 'guru_mapel',
        ]))->assertOk();

        $this->assertCount(1, $response->json('users'));
        $this->assertSame($guru->id, $response->json('users.0.id'));
    }

    public function test_operator_dapat_memutus_mapping_dan_menghapus_hari_libur(): void
    {
        $operator = $this->buatUser('operator');
        $guru = $this->buatUser('guru_mapel');
        $wali = $this->buatUser('wali_kelas');

        $mappingGuru = MappingGuru::create(['user_id' => $guru->id, 'nama_kelas' => 'X-1']);
        $mappingWali = MappingWaliKelas::create(['user_id' => $wali->id, 'nama_kelas' => 'X-1']);
        $libur = HariLibur::create(['tanggal' => '2026-12-25', 'keterangan' => 'Hari Libur']);

        $this->actingAs($operator)
            ->delete(route('operator.mapping.guru.destroy', $mappingGuru->id))
            ->assertRedirect();
        $this->assertDatabaseMissing('mapping_guru', ['id' => $mappingGuru->id]);

        $this->actingAs($operator)
            ->delete(route('operator.mapping.wali.destroy', $mappingWali->id))
            ->assertRedirect();
        $this->assertDatabaseMissing('mapping_wali_kelas', ['id' => $mappingWali->id]);

        $this->actingAs($operator)
            ->delete(route('operator.libur.destroy', $libur->id))
            ->assertRedirect();
        $this->assertDatabaseMissing('hari_liburs', ['id' => $libur->id]);
    }

    public function test_endpoint_status_memerlukan_role_operator(): void
    {
        [$siswaUser, $siswa] = $this->buatSiswa('X-1');

        $this->actingAs($siswaUser)->getJson(route('operator.status'))
            ->assertRedirect(route('siswa.dashboard'));
    }

    public function test_naik_kelas_massal_menghormati_pengecualian_nisn(): void
    {
        $operator = $this->buatUser('operator');
        [$siswa1User, $siswa1] = $this->buatSiswa('X-1');
        [$siswa2User, $siswa2] = $this->buatSiswa('X-1');

        $this->actingAs($operator)
            ->post(route('operator.siswa.naikKelas'), [
                'kelas_asal' => 'X-1',
                'kelas_tujuan' => 'XI-1',
                'pengecualian_nisn' => $siswa2->nisn,
            ])
            ->assertRedirect();

        $this->assertSame('XI-1', $siswa1->refresh()->kelas);
        $this->assertSame('X-1', $siswa2->refresh()->kelas);
    }

    public function test_kelulusan_massal_hanya_kelas_xii_dan_menghormati_pengecualian(): void
    {
        $operator = $this->buatUser('operator');
        [$siswa1User, $siswa1] = $this->buatSiswa('XII-1');
        [$siswa2User, $siswa2] = $this->buatSiswa('XII-1');
        [$siswaTigaUser, $siswaTiga] = $this->buatSiswa('XI-1');

        $this->actingAs($operator)
            ->post(route('operator.siswa.luluskan'), [
                'kelas_lulus' => 'XI-1',
            ])
            ->assertSessionHasErrors('kelas_lulus');

        $this->actingAs($operator)
            ->post(route('operator.siswa.luluskan'), [
                'kelas_lulus' => 'XII-1',
                'pengecualian_nisn' => $siswa2->nisn,
            ])
            ->assertRedirect();

        $this->assertSame('lulus', $siswa1->refresh()->status_siswa);
        $this->assertSame('aktif', $siswa2->refresh()->status_siswa);
        $this->assertSame('aktif', $siswaTiga->refresh()->status_siswa);
    }

    public function test_mutasi_siswa_berdasarkan_nisn_dan_filter_tab_status(): void
    {
        $operator = $this->buatUser('operator');
        [$siswaUser, $siswa] = $this->buatSiswa('X-1');

        $this->actingAs($operator)
            ->post(route('operator.siswa.mutasi'), [
                'nisn' => $siswa->nisn,
                'status_mutasi' => 'mutasi',
            ])
            ->assertRedirect();

        $this->assertSame('mutasi', $siswa->refresh()->status_siswa);

        $response = $this->actingAs($operator)->getJson(route('operator.status', [
            'status_siswa' => 'mutasi',
        ]))->assertOk();

        $this->assertCount(1, $response->json('siswas'));
        $this->assertSame($siswa->id, $response->json('siswas.0.id'));
    }

    public function test_login_ditolak_untuk_akun_pensiun_mutasi(): void
    {
        $user = User::create([
            'name' => 'Pensiun Uji',
            'email' => uniqid('pensiun-').'@example.test',
            'password' => Hash::make('password'),
            'role' => 'siswa',
            'status_akun' => 'pensiun_mutasi',
        ]);

        $this->post(route('login.process'), [
            'email' => $user->email,
            'password' => 'password',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_multi_role_mengikuti_prioritas_operator(): void
    {
        $user = User::create([
            'name' => 'Multi Role Uji',
            'email' => uniqid('multi-').'@example.test',
            'password' => Hash::make('password'),
            'role' => 'siswa',
            'status_akun' => 'aktif',
        ]);

        $user->userRoles()->create(['role' => 'siswa']);
        $user->userRoles()->create(['role' => 'operator']);

        $this->post(route('login.process'), [
            'email' => $user->email,
            'password' => 'password',
        ])
            ->assertRedirect(route('operator.dashboard'));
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

        return [$user, $siswa];
    }
}
