<?php

namespace Database\Seeders;

use App\Models\MappingGuru;
use App\Models\MappingWaliKelas;
use App\Models\PengajuanIzin;
use App\Models\Presensi;
use App\Models\RekapKbm;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DummyDataSeeder extends Seeder
{
    public function run(): void
    {
        $skenario = [
            'andi@smanda.com' => [
                'nama' => 'Andi Pratama',
                'nisn' => 'DUMMY0001',
                'kelas' => 'X MIPA 1',
                'jenis_kelamin' => 'L',
                'no_hp' => '081200000001',
                'presensi' => [
                    ['2026-12-01', 'hadir', '06:30:00', '15:50:00'],
                    ['2026-12-02', 'terlambat', '07:30:00', '15:50:00'],
                    ['2026-12-03', 'pulang_cepat', '06:30:00', '14:00:00'],
                    ['2026-12-04', 'alpa', null, null],
                    ['2026-12-07', 'sakit', null, null],
                    ['2026-12-08', 'izin', null, null],
                    ['2026-12-09', 'dispen', null, null],
                ],
                'pengajuan' => [
                    ['sakit', '2026-12-07', 'Demam tinggi'],
                    ['izin', '2026-12-08', 'Keperluan keluarga'],
                    ['dispen', '2026-12-09', 'Lomba OSN'],
                ],
            ],
            'bunga@smanda.com' => [
                'nama' => 'Bunga Lestari',
                'nisn' => 'DUMMY0002',
                'kelas' => 'X MIPA 1',
                'jenis_kelamin' => 'P',
                'no_hp' => '081200000002',
                'presensi' => [
                    ['2026-12-01', 'hadir', '06:45:00', '15:50:00'],
                    ['2026-12-02', 'hadir', '06:40:00', '15:50:00'],
                    ['2026-12-03', 'hadir', '06:35:00', '15:50:00'],
                    ['2026-12-04', 'terlambat', '07:20:00', '15:50:00'],
                    ['2026-12-07', 'hadir', '06:30:00', '15:50:00'],
                    ['2026-12-08', 'pulang_cepat', '06:30:00', '14:30:00'],
                    ['2026-12-09', 'hadir', '06:30:00', '15:50:00'],
                ],
                'pengajuan' => [
                    ['izin', '2026-12-11', 'Acara keluarga', 'Pending'],
                ],
            ],
            'citra@smanda.com' => [
                'nama' => 'Citra Dewi',
                'nisn' => 'DUMMY0003',
                'kelas' => 'X MIPA 1',
                'jenis_kelamin' => 'P',
                'no_hp' => '081200000003',
                'presensi' => [
                    ['2026-12-01', 'hadir', '06:50:00', '15:50:00'],
                    ['2026-12-02', 'terlambat', '07:25:00', '15:50:00'],
                    ['2026-12-03', 'alpa', null, null],
                    ['2026-12-04', 'hadir', '06:45:00', '15:50:00'],
                    ['2026-12-07', 'izin', null, null],
                    ['2026-12-08', 'sakit', null, null],
                    ['2026-12-09', 'pulang_cepat', '06:40:00', '13:30:00'],
                ],
                'pengajuan' => [
                    ['izin', '2026-12-07', 'Acara keluarga'],
                    ['sakit', '2026-12-08', 'Sakit perut'],
                    ['sakit', '2026-12-11', 'Demam', 'Pending'],
                ],
            ],
            'dimas@smanda.com' => [
                'nama' => 'Dimas Saputra',
                'nisn' => 'DUMMY0004',
                'kelas' => 'X MIPA 2',
                'jenis_kelamin' => 'L',
                'no_hp' => '081200000004',
                'presensi' => [
                    ['2026-12-01', 'alpa', null, null],
                    ['2026-12-02', 'alpa', null, null],
                    ['2026-12-03', 'terlambat', '07:40:00', '15:50:00'],
                    ['2026-12-04', 'pulang_cepat', '06:30:00', '12:00:00'],
                    ['2026-12-07', 'hadir', '06:30:00', '15:50:00'],
                    ['2026-12-08', 'dispen', null, null],
                    ['2026-12-09', 'hadir', '06:30:00', '15:50:00'],
                ],
                'pengajuan' => [
                    ['dispen', '2026-12-08', 'Lomba basket'],
                    ['dispen', '2026-12-11', 'Lomba debat', 'Pending'],
                ],
            ],
            'eka@smanda.com' => [
                'nama' => 'Eka Putri',
                'nisn' => 'DUMMY0005',
                'kelas' => 'X MIPA 2',
                'jenis_kelamin' => 'P',
                'no_hp' => '081200000005',
                'presensi' => [
                    ['2026-12-01', 'hadir', '06:30:00', '15:50:00'],
                    ['2026-12-02', 'hadir', '06:30:00', '15:50:00'],
                    ['2026-12-03', 'hadir', '06:30:00', '15:50:00'],
                    ['2026-12-04', 'hadir', '06:30:00', '15:50:00'],
                    ['2026-12-07', 'hadir', '06:30:00', '15:50:00'],
                    ['2026-12-08', 'hadir', '06:30:00', '15:50:00'],
                    ['2026-12-09', 'hadir', '06:30:00', '15:50:00'],
                ],
                'pengajuan' => [
                    ['izin', '2026-12-11', 'Keperluan pribadi', 'Pending'],
                ],
            ],
        ];

        foreach ($skenario as $email => $data) {
            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => $data['nama'],
                    'password' => Hash::make('password'),
                    'role' => 'siswa',
                ],
            );

            $siswa = Siswa::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'nisn' => $data['nisn'],
                    'nama_lengkap' => $data['nama'],
                    'kelas' => $data['kelas'],
                    'jenis_kelamin' => $data['jenis_kelamin'],
                    'no_hp' => $data['no_hp'],
                ],
            );

            foreach ($data['presensi'] as [$tanggal, $status, $masuk, $pulang]) {
                Presensi::updateOrCreate(
                    ['siswa_id' => $siswa->id, 'tgl_presensi' => $tanggal],
                    ['status' => $status, 'jam_masuk' => $masuk, 'jam_pulang' => $pulang],
                );
            }

            foreach ($data['pengajuan'] as $pengajuan) {
                [$jenis, $tanggal, $alasan] = $pengajuan;

                PengajuanIzin::updateOrCreate(
                    ['siswa_id' => $siswa->id, 'tgl_mulai' => $tanggal, 'jenis_izin' => $jenis],
                    [
                        'tgl_pengajuan' => $tanggal,
                        'tgl_selesai' => $tanggal,
                        'alasan' => $alasan,
                        'status_approval' => $pengajuan[3] ?? 'Disetujui',
                    ],
                );
            }
        }

        $akunStaff = [
            ['email' => 'walikelas1@smanda.com', 'name' => 'Wali Kelas X MIPA 1', 'role' => 'wali_kelas', 'kelas' => 'X MIPA 1'],
            ['email' => 'walikelas2@smanda.com', 'name' => 'Wali Kelas X MIPA 2', 'role' => 'wali_kelas', 'kelas' => 'X MIPA 2'],
            ['email' => 'kesiswaan.demo@smanda.com', 'name' => 'Kesiswaan Demo', 'role' => 'kesiswaan', 'kelas' => null],
        ];

        foreach ($akunStaff as $akun) {
            $user = User::firstOrCreate(
                ['email' => $akun['email']],
                [
                    'name' => $akun['name'],
                    'password' => Hash::make('password'),
                    'role' => $akun['role'],
                ],
            );

            if ($akun['kelas'] !== null) {
                MappingWaliKelas::updateOrCreate(
                    ['nama_kelas' => $akun['kelas']],
                    ['user_id' => $user->id],
                );
            }
        }

        $akunGuru = [
            ['email' => 'gurumapel1@smanda.com', 'name' => 'Guru Mapel Demo 1', 'kelas' => ['X MIPA 1', 'X MIPA 2']],
            ['email' => 'gurumapel2@smanda.com', 'name' => 'Guru Mapel Demo 2', 'kelas' => ['X MIPA 1']],
        ];

        $guruUsers = [];

        foreach ($akunGuru as $akun) {
            $user = User::firstOrCreate(
                ['email' => $akun['email']],
                [
                    'name' => $akun['name'],
                    'password' => Hash::make('password'),
                    'role' => 'guru_mapel',
                ],
            );

            $guruUsers[$akun['email']] = $user;

            foreach ($akun['kelas'] as $kelas) {
                MappingGuru::firstOrCreate([
                    'user_id' => $user->id,
                    'nama_kelas' => $kelas,
                ]);
            }
        }

        $rekapKbm = [
            ['gurumapel1@smanda.com', 'X MIPA 1', 'Andi Pratama', 'hadir'],
            ['gurumapel1@smanda.com', 'X MIPA 1', 'Bunga Lestari', 'hadir_manual'],
            ['gurumapel1@smanda.com', 'X MIPA 1', 'Citra Dewi', 'bolos'],
            ['gurumapel1@smanda.com', 'X MIPA 2', 'Dimas Saputra', 'hadir'],
            ['gurumapel1@smanda.com', 'X MIPA 2', 'Eka Putri', 'hadir'],
            ['gurumapel2@smanda.com', 'X MIPA 1', 'Andi Pratama', 'hadir'],
            ['gurumapel2@smanda.com', 'X MIPA 1', 'Bunga Lestari', 'bolos'],
        ];

        foreach ($rekapKbm as [$email, $kelas, $namaSiswa, $statusFisik]) {
            $guru = $guruUsers[$email];
            $siswa = Siswa::where('nama_lengkap', $namaSiswa)->first();

            if (! $siswa) {
                continue;
            }

            RekapKbm::updateOrCreate(
                [
                    'user_id' => $guru->id,
                    'siswa_id' => $siswa->id,
                    'tanggal' => now()->toDateString(),
                    'kelas' => $kelas,
                ],
                ['status_fisik' => $statusFisik],
            );
        }
    }
}
