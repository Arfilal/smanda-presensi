<?php

namespace Tests\Feature;

use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiswaProfileTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_siswa_dapat_memperbarui_nama_alamat_dan_foto(): void
    {
        Storage::fake('public');
        [$user, $siswa] = $this->buatSiswa();

        $this->actingAs($user)->post(route('siswa.profile.update'), [
            'nama_lengkap' => 'Nama Baru',
            'no_hp' => '081200001111',
            'alamat' => 'Jl. Baru No. 1',
            'foto' => UploadedFile::fake()->image('profil.jpg'),
        ])->assertRedirect(route('siswa.profile'))
            ->assertSessionHas('success');

        $siswa->refresh();
        $user->refresh();

        $this->assertSame('Nama Baru', $user->name);
        $this->assertSame('Nama Baru', $siswa->nama_lengkap);
        $this->assertSame('081200001111', $siswa->no_hp);
        $this->assertSame('Jl. Baru No. 1', $siswa->alamat);
        $this->assertNotNull($siswa->foto);
        Storage::disk('public')->assertExists($siswa->foto);
    }

    public function test_foto_lama_dihapus_saat_mengunggah_foto_baru(): void
    {
        Storage::fake('public');
        [$user, $siswa] = $this->buatSiswa();

        Storage::disk('public')->put('uploads/foto_lama.jpg', 'lama');
        $siswa->update(['foto' => 'uploads/foto_lama.jpg']);

        $this->actingAs($user)->post(route('siswa.profile.update'), [
            'nama_lengkap' => $siswa->nama_lengkap,
            'no_hp' => $siswa->no_hp,
            'alamat' => 'Alamat Baru',
            'foto' => UploadedFile::fake()->image('profil_baru.png'),
        ])->assertRedirect(route('siswa.profile'));

        Storage::disk('public')->assertMissing('uploads/foto_lama.jpg');
        $this->assertNotSame('uploads/foto_lama.jpg', $siswa->refresh()->foto);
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
