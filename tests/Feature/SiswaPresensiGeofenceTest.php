<?php

namespace Tests\Feature;

use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiswaPresensiGeofenceTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const FOTO_PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    public function test_menolak_presensi_di_luar_radius_sekolah(): void
    {
        Storage::fake('public');
        $this->travelTo('2026-11-23 06:30:00');
        [$user] = $this->buatSiswa();

        $this->actingAs($user)->post(route('siswa.presensi.store'), $this->dataPresensi(
            'masuk',
            (string) (config('presensi.sekolah_lat') + 0.01),
            (string) config('presensi.sekolah_long'),
        ))->assertSessionHas('error');

        $this->assertDatabaseCount('presensis', 0);
    }

    public function test_menerima_presensi_di_dalam_radius_sekolah(): void
    {
        Storage::fake('public');
        $this->travelTo('2026-11-23 06:00:00');
        [$user, $siswa] = $this->buatSiswa();

        $this->actingAs($user)->post(route('siswa.presensi.store'), $this->dataPresensi(
            'masuk',
            (string) config('presensi.sekolah_lat'),
            (string) config('presensi.sekolah_long'),
        ))->assertRedirect(route('siswa.dashboard'))
            ->assertSessionHas('success', 'Presensi masuk berhasil direkam.');

        $this->assertDatabaseHas('presensis', [
            'siswa_id' => $siswa->id,
            'tgl_presensi' => '2026-11-23',
            'status' => 'hadir',
        ]);
    }

    public function test_menolak_selfie_dengan_format_tidak_valid(): void
    {
        Storage::fake('public');
        $this->travelTo('2026-11-23 06:00:00');
        [$user] = $this->buatSiswa();

        $data = $this->dataPresensi('masuk', (string) config('presensi.sekolah_lat'), (string) config('presensi.sekolah_long'));
        $data['image'] = 'bukan-data-url';

        $this->actingAs($user)->post(route('siswa.presensi.store'), $data)
            ->assertSessionHas('error');

        $this->assertDatabaseCount('presensis', 0);
    }

    public function test_menolak_selfie_melebihi_batas_ukuran(): void
    {
        Storage::fake('public');
        $this->travelTo('2026-11-23 06:00:00');
        [$user] = $this->buatSiswa();

        $data = $this->dataPresensi('masuk', (string) config('presensi.sekolah_lat'), (string) config('presensi.sekolah_long'));
        $data['image'] = 'data:image/png;base64,'.base64_encode(str_repeat('a', 3 * 1024 * 1024));

        $this->actingAs($user)->post(route('siswa.presensi.store'), $data)
            ->assertSessionHas('error');

        $this->assertDatabaseCount('presensis', 0);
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

    private function dataPresensi(string $tipe, string $lat, string $long): array
    {
        return [
            'lokasi_lat' => $lat,
            'lokasi_long' => $long,
            'tipe' => $tipe,
            'image' => 'data:image/png;base64,'.self::FOTO_PNG,
            'device_time' => '06:30:00',
        ];
    }
}
