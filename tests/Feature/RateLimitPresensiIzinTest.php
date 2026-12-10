<?php

namespace Tests\Feature;

use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RateLimitPresensiIzinTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const FOTO_PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    public function test_presensi_dibatasi_setelah_enam_percobaan_per_menit(): void
    {
        Storage::fake('public');
        Cache::flush();
        $this->travelTo('2026-11-23 06:00:00');
        [$user] = $this->buatSiswa();

        $data = [
            'lokasi_lat' => (string) config('presensi.sekolah_lat'),
            'lokasi_long' => (string) config('presensi.sekolah_long'),
            'tipe' => 'masuk',
            'image' => 'data:image/png;base64,'.self::FOTO_PNG,
            'device_time' => '06:00:00',
        ];

        for ($i = 0; $i < 6; $i++) {
            $this->actingAs($user)->post(route('siswa.presensi.store'), $data);
        }

        $this->actingAs($user)->post(route('siswa.presensi.store'), $data)
            ->assertRedirect()
            ->assertSessionHas('error', 'Terlalu banyak percobaan presensi. Coba lagi sebentar.');
    }

    public function test_izin_dibatasi_setelah_lima_percobaan(): void
    {
        Cache::flush();
        $this->travelTo('2026-11-23 08:00:00');
        [$user] = $this->buatSiswa();

        $data = [
            'jenis_izin' => 'izin',
            'tgl_mulai' => '2026-11-24',
            'tgl_selesai' => '2026-11-24',
            'alasan' => 'Uji rate limit.',
        ];

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($user)->post(route('siswa.izin.store'), $data);
        }

        $this->actingAs($user)->post(route('siswa.izin.store'), $data)
            ->assertRedirect()
            ->assertSessionHas('error', 'Terlalu banyak pengajuan izin. Coba lagi nanti.');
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
