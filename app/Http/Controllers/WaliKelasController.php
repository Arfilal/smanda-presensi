<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\MappingWaliKelas;
use App\Models\PengajuanIzin;
use App\Models\Presensi;
use App\Models\Siswa;
use App\Support\AbsensiExcel;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WaliKelasController extends Controller
{
    // Mengambil nama kelas binaan berdasarkan user yang sedang login
    private function getKelasBinaan()
    {
        $mapping = MappingWaliKelas::where('user_id', Auth::id())->first();

        return $mapping ? $mapping->nama_kelas : null;
    }

    // 1. Dashboard Wali Kelas
    public function dashboard(Request $request)
    {
        $kelas = $this->getKelasBinaan();
        $periodeAktif = $this->periodeAktif($request);

        // Jika belum dimapping ke kelas manapun, berikan nilai default kosong
        if (! $kelas) {
            return view('portal.walikelas.dashboard', [
                'kelas' => 'Belum Dimapping',
                'totalSiswa' => 0,
                'hadirHariIni' => 0,
                'terlambatHariIni' => 0,
                'dispenHariIni' => 0,
                'izinHariIni' => 0,
                'sakitHariIni' => 0,
                'izinPending' => 0,
                'alpaHariIni' => 0,
                'periodeAktif' => $periodeAktif,
                'labelPeriode' => $this->labelPeriode($periodeAktif),
                'grafik' => [],
                'siswas' => collect(),
            ]);
        }

        [$awalPeriode, $akhirPeriode] = $this->rentangPeriode($periodeAktif);

        $siswas = Siswa::where('kelas', $kelas)->aktif()->get();
        $siswaIds = $siswas->pluck('id');

        $totalSiswa = $siswas->count();
        $presensiPeriode = Presensi::whereIn('siswa_id', $siswaIds)
            ->whereBetween('tgl_presensi', [$awalPeriode->toDateString(), $akhirPeriode->toDateString()])
            ->get();
        $hadirHariIni = $presensiPeriode->where('status', Presensi::STATUS_HADIR)->count() + $presensiPeriode->where('status', Presensi::STATUS_PULANG_CEPAT)->count();
        $terlambatHariIni = $presensiPeriode->where('status', Presensi::STATUS_TERLAMBAT)->count();
        $dispenHariIni = $presensiPeriode->where('status', Presensi::STATUS_DISPEN)->count();
        $izinHariIni = $presensiPeriode->where('status', Presensi::STATUS_IZIN)->count();
        $sakitHariIni = $presensiPeriode->where('status', Presensi::STATUS_SAKIT)->count();
        $izinPending = PengajuanIzin::whereIn('siswa_id', $siswaIds)->whereIn('jenis_izin', ['izin', 'sakit'])->where('status_approval', 'Pending')->count();
        $alpaHariIni = $presensiPeriode->where('status', Presensi::STATUS_ALPA)->count();
        $grafik = $this->grafikHarian($presensiPeriode, $awalPeriode, $akhirPeriode);

        $siswas->each(function (Siswa $siswa) {
            $persentase = $this->persentaseKehadiran($siswa);
            $siswa->persentase_kehadiran = $persentase === null ? '-' : number_format($persentase, 1).'%';
        });

        $labelPeriode = $this->labelPeriode($periodeAktif);

        return view('portal.walikelas.dashboard', compact('kelas', 'totalSiswa', 'hadirHariIni', 'terlambatHariIni', 'dispenHariIni', 'izinHariIni', 'sakitHariIni', 'izinPending', 'alpaHariIni', 'siswas', 'periodeAktif', 'labelPeriode', 'grafik'));
    }

    // 2. Menu Approval Izin / Sakit
    public function izinSakit()
    {
        $kelas = $this->getKelasBinaan();
        $siswaIds = Siswa::where('kelas', $kelas)->aktif()->pluck('id');

        // Wali kelas memvalidasi jenis izin 'izin' atau 'sakit' dari kelas binaannya
        $pengajuans = PengajuanIzin::with('siswa')
            ->whereIn('siswa_id', $siswaIds)
            ->whereIn('jenis_izin', ['izin', 'sakit'])
            ->latest()
            ->get();

        return view('portal.walikelas.izin_sakit', compact('pengajuans', 'kelas'));
    }

    // Aksi Approval Izin / Sakit
    public function updateIzin(Request $request, $id)
    {
        $validated = $request->validate([
            'status_approval' => 'required|in:Disetujui,Ditolak',
        ]);

        $izin = PengajuanIzin::with('siswa')->findOrFail($id);
        $kelas = $this->getKelasBinaan();

        if (! in_array($izin->jenis_izin, ['izin', 'sakit'], true)) {
            abort(403, 'Pengajuan ini bukan kewenangan wali kelas.');
        }

        if ($kelas === null || $izin->siswa?->kelas !== $kelas) {
            abort(403, 'Pengajuan ini bukan dari kelas binaan Anda.');
        }

        $statusLama = $izin->status_approval;
        $izin->update($validated);
        Presensi::sinkronkanPengajuan($izin->fresh());

        AuditLog::catat('izin.approval', $izin, [
            'status_lama' => $statusLama,
            'status_baru' => $izin->status_approval,
            'jenis_izin' => $izin->jenis_izin,
            'siswa_id' => $izin->siswa_id,
        ]);

        return back()->with('success', 'Status pengajuan izin/sakit berhasil diperbarui.');
    }

    // 3. Menu Rekap Absen Kelas Binaan
    public function rekapKelas(Request $request)
    {
        $kelas = $this->getKelasBinaan();
        $bulan = AbsensiExcel::bulanDariRequest($request);
        $awalBulan = $bulan->copy()->startOfMonth();
        $akhirBulan = $bulan->copy()->endOfMonth();

        $siswas = Siswa::with(['presensis' => function ($q) use ($awalBulan, $akhirBulan) {
            $q->whereBetween('tgl_presensi', [$awalBulan->toDateString(), $akhirBulan->toDateString()]);
        }])->where('kelas', $kelas)->aktif()->get();

        $rekapRows = $siswas->map(function (Siswa $siswa) use ($bulan) {
            $counts = $siswa->presensis->countBy('status');
            $persentase = $this->persentaseKehadiranBulan($siswa, $bulan);

            return [
                'siswa' => $siswa,
                'hadir' => $counts->get(Presensi::STATUS_HADIR, 0) + $counts->get(Presensi::STATUS_PULANG_CEPAT, 0),
                'terlambat' => $counts->get(Presensi::STATUS_TERLAMBAT, 0),
                'dispen' => $counts->get(Presensi::STATUS_DISPEN, 0),
                'izin' => $counts->get(Presensi::STATUS_IZIN, 0),
                'sakit' => $counts->get(Presensi::STATUS_SAKIT, 0),
                'alpa' => $counts->get(Presensi::STATUS_ALPA, 0),
                'persentase' => $persentase === null ? '-' : number_format($persentase, 1).'%',
            ];
        })->values();

        $daftarBulan = collect(range(1, 12))->mapWithKeys(fn (int $nomor) => [$nomor => AbsensiExcel::namaBulan($nomor)]);
        $daftarTahun = collect(range(now()->year - 2, now()->year + 1));

        return view('portal.walikelas.rekap', [
            'kelas' => $kelas,
            'rekapRows' => $rekapRows,
            'bulan' => $bulan->month,
            'tahun' => $bulan->year,
            'periode' => $bulan->format('Y-m'),
            'daftarBulan' => $daftarBulan,
            'daftarTahun' => $daftarTahun,
        ]);
    }

    public function exportRekap(Request $request)
    {
        $kelas = $this->getKelasBinaan();

        if ($kelas === null) {
            abort(403, 'Akun Anda belum dimapping ke kelas binaan.');
        }

        $bulan = AbsensiExcel::bulanDariRequest($request);
        $awalBulan = $bulan->copy()->startOfMonth();
        $akhirBulan = $bulan->copy()->endOfMonth();

        $siswas = Siswa::with(['presensis' => function ($q) use ($awalBulan, $akhirBulan) {
            $q->whereBetween('tgl_presensi', [$awalBulan->toDateString(), $akhirBulan->toDateString()]);
        }])->where('kelas', $kelas)->orderBy('nama_lengkap')->get();

        $blocks = AbsensiExcel::bangunBlok(collect([
            ['kelas' => $kelas, 'siswas' => $siswas],
        ]), $bulan);

        $html = view('portal.shared.export_absensi', [
            'blocks' => $blocks,
            'judulBulan' => AbsensiExcel::judulBulan($bulan),
            'tahunPelajaran' => AbsensiExcel::tahunPelajaran($bulan),
            'judul' => 'Daftar Hadir Siswa Kelas '.$kelas.' '.$bulan->format('Y-m'),
        ])->render();

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel',
            'Content-Disposition' => 'attachment; filename="daftar-hadir-'.str_replace(' ', '-', strtolower($kelas)).'-'.$bulan->format('Y-m').'.xls"',
        ]);
    }

    public function status(Request $request)
    {
        $kelas = $this->getKelasBinaan();
        $periodeAktif = $this->periodeAktif($request);

        if ($kelas === null) {
            return response()->json([
                'kelas' => null,
                'totalSiswa' => 0,
                'hadirHariIni' => 0,
                'terlambatHariIni' => 0,
                'dispenHariIni' => 0,
                'izinHariIni' => 0,
                'sakitHariIni' => 0,
                'alpaHariIni' => 0,
                'izinPending' => 0,
                'periode' => $periodeAktif,
                'label_periode' => $this->labelPeriode($periodeAktif),
                'grafik' => [],
                'siswas' => [],
                'pengajuans' => [],
            ]);
        }

        [$awalPeriode, $akhirPeriode] = $this->rentangPeriode($periodeAktif);

        $siswas = Siswa::where('kelas', $kelas)->aktif()->get();
        $siswaIds = $siswas->pluck('id');

        $presensiHariIni = Presensi::whereIn('siswa_id', $siswaIds)
            ->whereDate('tgl_presensi', now()->toDateString())
            ->get();

        $presensiPeriode = Presensi::whereIn('siswa_id', $siswaIds)
            ->whereBetween('tgl_presensi', [$awalPeriode->toDateString(), $akhirPeriode->toDateString()])
            ->get();

        $hadirHariIni = $presensiPeriode->where('status', Presensi::STATUS_HADIR)->count() + $presensiPeriode->where('status', Presensi::STATUS_PULANG_CEPAT)->count();
        $terlambatHariIni = $presensiPeriode->where('status', Presensi::STATUS_TERLAMBAT)->count();
        $dispenHariIni = $presensiPeriode->where('status', Presensi::STATUS_DISPEN)->count();
        $izinHariIni = $presensiPeriode->where('status', Presensi::STATUS_IZIN)->count();
        $sakitHariIni = $presensiPeriode->where('status', Presensi::STATUS_SAKIT)->count();
        $alpaHariIni = $presensiPeriode->where('status', Presensi::STATUS_ALPA)->count();
        $grafik = $this->grafikHarian($presensiPeriode, $awalPeriode, $akhirPeriode);

        $izinPending = PengajuanIzin::whereIn('siswa_id', $siswaIds)
            ->whereIn('jenis_izin', ['izin', 'sakit'])
            ->where('status_approval', 'Pending')
            ->count();

        $presensiBySiswa = $presensiHariIni->groupBy('siswa_id');

        $siswasPayload = $siswas->map(function (Siswa $siswa) use ($presensiBySiswa) {
            $presensi = $presensiBySiswa->get($siswa->id)?->first();
            $persentase = $this->persentaseKehadiran($siswa);

            return [
                'id' => $siswa->id,
                'nama_lengkap' => $siswa->nama_lengkap,
                'nisn' => $siswa->nisn,
                'jenis_kelamin' => $siswa->jenis_kelamin,
                'no_hp' => $siswa->no_hp,
                'status' => $presensi?->status,
                'jam_masuk' => $presensi?->jam_masuk,
                'jam_pulang' => $presensi?->jam_pulang,
                'persentase' => $persentase === null ? null : number_format($persentase, 1).'%',
                'detail_url' => route('walikelas.siswa.detail', $siswa->id),
            ];
        })->values()->all();

        $pengajuans = PengajuanIzin::with('siswa')
            ->whereIn('siswa_id', $siswaIds)
            ->whereIn('jenis_izin', ['izin', 'sakit'])
            ->latest()
            ->get();

        $pengajuansPayload = $pengajuans->map(function (PengajuanIzin $pengajuan) {
            return [
                'id' => $pengajuan->id,
                'url' => route('walikelas.izin.update', $pengajuan->id),
                'siswa_id' => $pengajuan->siswa_id,
                'nama_lengkap' => $pengajuan->siswa?->nama_lengkap ?? '-',
                'jenis_izin' => $pengajuan->jenis_izin,
                'tgl_mulai' => $pengajuan->tgl_mulai,
                'tgl_selesai' => $pengajuan->tgl_selesai,
                'alasan' => $pengajuan->alasan,
                'bukti_url' => $pengajuan->bukti_dokumen ? asset('storage/'.$pengajuan->bukti_dokumen) : null,
                'status_approval' => $pengajuan->status_approval,
            ];
        })->values()->all();

        return response()->json([
            'kelas' => $kelas,
            'totalSiswa' => $siswas->count(),
            'hadirHariIni' => $hadirHariIni,
            'terlambatHariIni' => $terlambatHariIni,
            'dispenHariIni' => $dispenHariIni,
            'izinHariIni' => $izinHariIni,
            'sakitHariIni' => $sakitHariIni,
            'alpaHariIni' => $alpaHariIni,
            'izinPending' => $izinPending,
            'periode' => $periodeAktif,
            'label_periode' => $this->labelPeriode($periodeAktif),
            'grafik' => $grafik,
            'siswas' => $siswasPayload,
            'pengajuans' => $pengajuansPayload,
        ]);
    }

    public function detailSiswa($id)
    {
        $kelas = $this->getKelasBinaan();
        $siswa = Siswa::findOrFail($id);

        if ($kelas === null || $siswa->kelas !== $kelas) {
            abort(403, 'Siswa ini bukan dari kelas binaan Anda.');
        }

        if ($siswa->status_siswa !== Siswa::STATUS_AKTIF) {
            abort(403, 'Siswa ini bukan siswa aktif.');
        }

        $awalBulan = now()->copy()->startOfMonth();

        $statistik = Presensi::where('siswa_id', $siswa->id)
            ->whereBetween('tgl_presensi', [$awalBulan->toDateString(), now()->toDateString()])
            ->get()
            ->countBy('status');

        $presensis = Presensi::where('siswa_id', $siswa->id)
            ->latest('tgl_presensi')
            ->take(20)
            ->get();

        $persentase = $this->persentaseKehadiran($siswa);

        return view('portal.walikelas.detail_siswa', compact('siswa', 'kelas', 'statistik', 'presensis', 'persentase'));
    }

    private function persentaseKehadiran(Siswa $siswa): ?float
    {
        $sekarang = now();
        $awal = $sekarang->copy()->startOfMonth();

        if ($siswa->created_at) {
            $awal = $awal->max($siswa->created_at->copy()->startOfDay());
        }

        if ($awal->greaterThan($sekarang)) {
            return null;
        }

        $hariSekolah = 0;

        for ($tanggal = $awal->copy(); $tanggal->lte($sekarang); $tanggal->addDay()) {
            if (! Presensi::jadwalPresensi($tanggal)['libur']) {
                $hariSekolah++;
            }
        }

        if ($hariSekolah === 0) {
            return null;
        }

        $hadir = Presensi::where('siswa_id', $siswa->id)
            ->whereBetween('tgl_presensi', [$awal->toDateString(), $sekarang->toDateString()])
            ->whereIn('status', [Presensi::STATUS_HADIR, Presensi::STATUS_TERLAMBAT, Presensi::STATUS_PULANG_CEPAT])
            ->count();

        return round($hadir / $hariSekolah * 100, 1);
    }

    private function persentaseKehadiranBulan(Siswa $siswa, Carbon $bulan): ?float
    {
        $awal = $bulan->copy()->startOfMonth();
        $akhir = $bulan->copy()->endOfMonth()->min(now());

        if ($siswa->created_at) {
            $awal = $awal->max($siswa->created_at->copy()->startOfDay());
        }

        if ($awal->greaterThan($akhir)) {
            return null;
        }

        $hariSekolah = 0;

        for ($tanggal = $awal->copy(); $tanggal->lte($akhir); $tanggal->addDay()) {
            if (! Presensi::jadwalPresensi($tanggal)['libur']) {
                $hariSekolah++;
            }
        }

        if ($hariSekolah === 0) {
            return null;
        }

        $hadir = $siswa->presensis->whereIn('status', [Presensi::STATUS_HADIR, Presensi::STATUS_TERLAMBAT, Presensi::STATUS_PULANG_CEPAT])->count();

        return round($hadir / $hariSekolah * 100, 1);
    }

    private function periodeAktif(Request $request): string
    {
        $periode = $request->query('periode', 'bulan');

        return in_array($periode, ['minggu', 'bulan', 'semester'], true) ? $periode : 'bulan';
    }

    private function labelPeriode(string $periode): string
    {
        return match ($periode) {
            'minggu' => 'Minggu Ini',
            'semester' => 'Semester Ini',
            default => 'Bulan Ini',
        };
    }

    private function rentangPeriode(string $periode): array
    {
        $sekarang = now();

        return match ($periode) {
            'minggu' => [$sekarang->copy()->startOfWeek(), $sekarang->copy()->endOfWeek()],
            'semester' => $sekarang->month >= 7
                ? [$sekarang->copy()->setMonth(7)->startOfMonth(), $sekarang->copy()->setMonth(12)->endOfMonth()]
                : [$sekarang->copy()->setMonth(1)->startOfMonth(), $sekarang->copy()->setMonth(6)->endOfMonth()],
            default => [$sekarang->copy()->startOfMonth(), $sekarang->copy()->endOfMonth()],
        };
    }

    private function grafikHarian($presensiPeriode, Carbon $awal, Carbon $akhir): array
    {
        $perTanggal = $presensiPeriode->groupBy(fn (Presensi $presensi) => Carbon::parse($presensi->tgl_presensi)->toDateString());

        $grafik = [];

        for ($tanggal = $awal->copy(); $tanggal->lte($akhir); $tanggal->addDay()) {
            $kunci = $tanggal->toDateString();
            $hariIni = $perTanggal->get($kunci, collect());

            $grafik[] = [
                'tanggal' => $kunci,
                'label' => $tanggal->format('d/m'),
                'hadir' => $hariIni->whereIn('status', [Presensi::STATUS_HADIR, Presensi::STATUS_PULANG_CEPAT])->count(),
                'terlambat' => $hariIni->where('status', Presensi::STATUS_TERLAMBAT)->count(),
                'alpa' => $hariIni->where('status', Presensi::STATUS_ALPA)->count(),
            ];
        }

        return $grafik;
    }
}
