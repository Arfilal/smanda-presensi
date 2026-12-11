<?php

namespace App\Http\Controllers;

use App\Models\MappingGuru;
use App\Models\Presensi;
use App\Models\RekapKbm;
use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GuruMapelController extends Controller
{
    private function getKelasDiampu()
    {
        return MappingGuru::where('user_id', Auth::id())->pluck('nama_kelas');
    }

    public function dashboard()
    {
        $kelasDiampu = $this->getKelasDiampu();
        $totalKelas = $kelasDiampu->count();

        $siswaIds = Siswa::whereIn('kelas', $kelasDiampu)->aktif()->pluck('id');
        $totalSiswa = $siswaIds->count();

        $totalVerifikasi = RekapKbm::where('user_id', Auth::id())
            ->whereDate('tanggal', now()->toDateString())
            ->count();

        $totalHadirHariIni = Presensi::whereIn('siswa_id', $siswaIds)
            ->whereDate('tgl_presensi', now()->toDateString())
            ->where('status', Presensi::STATUS_HADIR)
            ->count();

        $totalDispenIzinSakitHariIni = Presensi::whereIn('siswa_id', $siswaIds)
            ->whereDate('tgl_presensi', now()->toDateString())
            ->whereIn('status', [Presensi::STATUS_DISPEN, Presensi::STATUS_IZIN, Presensi::STATUS_SAKIT])
            ->count();

        $statusSistem = $this->statusSistem();
        $lokasiPresensi = $this->lokasiPresensi();

        return view('portal.guru.dashboard', compact('totalKelas', 'totalSiswa', 'totalVerifikasi', 'totalHadirHariIni', 'totalDispenIzinSakitHariIni', 'statusSistem', 'lokasiPresensi', 'kelasDiampu'));
    }

    public function verifikasiKbm(Request $request)
    {
        $kelasDiampu = $this->getKelasDiampu();

        $kelasPilihan = $request->input('kelas', $kelasDiampu->first());

        if ($kelasPilihan !== null && ! $kelasDiampu->contains($kelasPilihan)) {
            $kelasPilihan = $kelasDiampu->first();
        }

        $siswas = collect();
        if ($kelasPilihan) {
            $siswas = Siswa::with(['user', 'presensis' => function ($q) {
                $q->whereDate('tgl_presensi', now()->toDateString());
            }, 'rekapKbms' => function ($q) use ($kelasPilihan) {
                $q->where('user_id', Auth::id())
                    ->whereDate('tanggal', now()->toDateString())
                    ->where('kelas', $kelasPilihan);
            }])->where('kelas', $kelasPilihan)->aktif()->get();
        }

        $statusHariIni = $siswas->map(fn (Siswa $siswa) => $siswa->presensis->first()?->status);

        $metrik = [
            'tepatWaktu' => $statusHariIni->filter(fn ($status) => in_array($status, [Presensi::STATUS_HADIR, Presensi::STATUS_PULANG_CEPAT], true))->count(),
            'terlambat' => $statusHariIni->filter(fn ($status) => $status === Presensi::STATUS_TERLAMBAT)->count(),
            'sakit' => $statusHariIni->filter(fn ($status) => $status === Presensi::STATUS_SAKIT)->count(),
            'izin' => $statusHariIni->filter(fn ($status) => in_array($status, [Presensi::STATUS_IZIN, Presensi::STATUS_DISPEN], true))->count(),
            'belumAbsen' => $statusHariIni->filter(fn ($status) => $status === null)->count(),
        ];

        return view('portal.guru.verifikasi_kbm', compact('kelasDiampu', 'kelasPilihan', 'siswas', 'metrik'));
    }

    public function storeVerifikasiKbm(Request $request)
    {
        $validated = $request->validate([
            'siswa_id' => 'required|exists:siswas,id',
            'kelas' => 'required|string',
            'status_fisik' => 'required|in:hadir,bolos,hadir_manual',
        ]);

        $siswa = Siswa::findOrFail($validated['siswa_id']);

        if (! $this->getKelasDiampu()->contains($validated['kelas'])) {
            abort(403, 'Kelas ini bukan kelas ampuan Anda.');
        }

        if ($siswa->kelas !== $validated['kelas']) {
            abort(403, 'Siswa ini bukan dari kelas yang dipilih.');
        }

        RekapKbm::updateOrCreate(
            [
                'user_id' => Auth::id(),
                'siswa_id' => $validated['siswa_id'],
                'tanggal' => now()->toDateString(),
                'kelas' => $validated['kelas'],
            ],
            [
                'status_fisik' => $validated['status_fisik'],
            ]
        );

        return back()->with('success', 'Status verifikasi fisik KBM berhasil disimpan.');
    }

    public function status(Request $request)
    {
        $kelasDiampu = $this->getKelasDiampu();

        $kelas = $request->query('kelas', $kelasDiampu->first());

        if ($kelas !== null && ! $kelasDiampu->contains($kelas)) {
            abort(403, 'Kelas ini bukan kelas ampuan Anda.');
        }

        $siswaIds = Siswa::whereIn('kelas', $kelasDiampu)->aktif()->pluck('id');
        $totalSiswa = $siswaIds->count();

        $totalVerifikasi = RekapKbm::where('user_id', Auth::id())
            ->whereDate('tanggal', now()->toDateString())
            ->count();

        $totalHadirHariIni = Presensi::whereIn('siswa_id', $siswaIds)
            ->whereDate('tgl_presensi', now()->toDateString())
            ->where('status', Presensi::STATUS_HADIR)
            ->count();

        $totalDispenIzinSakitHariIni = Presensi::whereIn('siswa_id', $siswaIds)
            ->whereDate('tgl_presensi', now()->toDateString())
            ->whereIn('status', [Presensi::STATUS_DISPEN, Presensi::STATUS_IZIN, Presensi::STATUS_SAKIT])
            ->count();

        $siswasPayload = [];

        if ($kelas !== null) {
            $siswas = Siswa::with(['presensis' => function ($q) {
                $q->whereDate('tgl_presensi', now()->toDateString());
            }, 'rekapKbms' => function ($q) use ($kelas) {
                $q->where('user_id', Auth::id())
                    ->whereDate('tanggal', now()->toDateString())
                    ->where('kelas', $kelas);
            }])->where('kelas', $kelas)->aktif()->get();

            $siswasPayload = $siswas->map(function (Siswa $siswa) {
                $presensi = $siswa->presensis->first();
                $rekap = $siswa->rekapKbms->first();

                $gpsHadir = Presensi::sudahPresensiMasuk($presensi);
                $fisikHadir = $rekap !== null && in_array($rekap->status_fisik, ['hadir', 'hadir_manual'], true);

                return [
                    'id' => $siswa->id,
                    'nama_lengkap' => $siswa->nama_lengkap,
                    'nisn' => $siswa->nisn,
                    'presensi_status' => $presensi?->status,
                    'presensi_label' => $presensi?->labelStatus(),
                    'presensi_badge' => $presensi?->badgeClass(),
                    'jam_masuk' => $presensi?->jam_masuk,
                    'status_fisik' => $rekap?->status_fisik,
                    'mismatch' => ($presensi !== null || $rekap !== null) && $gpsHadir !== $fisikHadir,
                ];
            })->values()->all();
        }

        $metrik = [
            'tepatWaktu' => collect($siswasPayload)->where('presensi_status', Presensi::STATUS_HADIR)->count()
                + collect($siswasPayload)->where('presensi_status', Presensi::STATUS_PULANG_CEPAT)->count(),
            'terlambat' => collect($siswasPayload)->where('presensi_status', Presensi::STATUS_TERLAMBAT)->count(),
            'sakit' => collect($siswasPayload)->where('presensi_status', Presensi::STATUS_SAKIT)->count(),
            'izin' => collect($siswasPayload)->where('presensi_status', Presensi::STATUS_IZIN)->count()
                + collect($siswasPayload)->where('presensi_status', Presensi::STATUS_DISPEN)->count(),
            'belumAbsen' => collect($siswasPayload)->whereNull('presensi_status')->count(),
        ];

        return response()->json([
            'kelas' => $kelas,
            'kelas_diampu' => $kelasDiampu->values()->all(),
            'totalKelas' => $kelasDiampu->count(),
            'totalSiswa' => $totalSiswa,
            'totalVerifikasi' => $totalVerifikasi,
            'totalHadirHariIni' => $totalHadirHariIni,
            'totalDispenIzinSakitHariIni' => $totalDispenIzinSakitHariIni,
            'status_sistem' => $this->statusSistem(),
            'lokasi_presensi' => $this->lokasiPresensi(),
            'metrik' => $metrik,
            'siswas' => $siswasPayload,
        ]);
    }

    private function statusSistem(): array
    {
        $jadwal = Presensi::jadwalPresensi(now());

        return [
            'teks' => $jadwal['libur']
                ? 'Libur'.($jadwal['keterangan'] ? ': '.$jadwal['keterangan'] : '')
                : 'Geofencing Aktif',
            'libur' => $jadwal['libur'],
            'keterangan' => $jadwal['keterangan'],
        ];
    }

    private function lokasiPresensi(): string
    {
        return 'SMAN 2 Cilacap ('
            .config('presensi.sekolah_lat').', '
            .config('presensi.sekolah_long')
            .') — radius '.config('presensi.radius_meter').' m';
    }
}
