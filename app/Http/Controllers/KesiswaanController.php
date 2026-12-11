<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PengajuanIzin;
use App\Models\Presensi;
use App\Models\Siswa;
use App\Support\AbsensiExcel;
use Carbon\Carbon;
use Illuminate\Http\Request;

class KesiswaanController extends Controller
{
    // 1. Dashboard Kesiswaan
    public function dashboard(Request $request)
    {
        $tanggal = $this->tanggalDipilih($request);

        $totalSiswa = Siswa::count();
        $totalHadirHariIni = Presensi::whereDate('tgl_presensi', $tanggal)->where('status', 'hadir')->count();
        $totalDispenPending = PengajuanIzin::where('jenis_izin', 'dispen')->where('status_approval', 'Pending')->count();
        $totalAlpha = Presensi::whereDate('tgl_presensi', $tanggal)->where('status', 'alpa')->count();

        $recentDispen = PengajuanIzin::with('siswa')->where('jenis_izin', 'dispen')->latest()->take(5)->get();

        $tren = $this->trenMingguan(Carbon::parse($tanggal));

        return view('portal.kesiswaan.dashboard', compact('totalSiswa', 'totalHadirHariIni', 'totalDispenPending', 'totalAlpha', 'recentDispen', 'tanggal', 'tren'));
    }

    // 2. Menu Approval Dispensasi (Dispen)
    public function dispen(Request $request)
    {
        $filter = [
            'status' => $request->query('status'),
            'kelas' => $request->query('kelas'),
            'tanggal' => $request->query('tanggal'),
        ];

        $pengajuans = $this->queryDispen($request)->latest()->get();

        $ringkasan = $this->ringkasanDispen();

        $kelasList = Siswa::distinct()->orderBy('kelas')->pluck('kelas');

        return view('portal.kesiswaan.dispen', compact('pengajuans', 'ringkasan', 'kelasList', 'filter'));
    }

    // Aksi Approval Dispen (Setujui / Tolak)
    public function updateDispen(Request $request, $id)
    {
        $validated = $request->validate([
            'status_approval' => 'required|in:Disetujui,Ditolak',
        ]);

        $izin = PengajuanIzin::findOrFail($id);

        if ($izin->jenis_izin !== 'dispen') {
            abort(403, 'Pengajuan ini bukan dispensasi.');
        }

        $statusLama = $izin->status_approval;
        $izin->update($validated);
        Presensi::sinkronkanPengajuan($izin->fresh());

        AuditLog::catat('dispen.approval', $izin, [
            'status_lama' => $statusLama,
            'status_baru' => $izin->status_approval,
            'jenis_izin' => $izin->jenis_izin,
            'siswa_id' => $izin->siswa_id,
        ]);

        return back()->with('success', 'Status pengajuan dispensasi berhasil diperbarui.');
    }

    // 3. Menu Monitoring & Rekapitulasi Presensi
    public function monitoring()
    {
        $presensis = Presensi::with('siswa')->latest()->take(50)->get();

        return view('portal.kesiswaan.monitoring', compact('presensis'));
    }

    public function status(Request $request)
    {
        $tanggal = $this->tanggalDipilih($request);

        $totalSiswa = Siswa::count();
        $totalHadirHariIni = Presensi::whereDate('tgl_presensi', $tanggal)->where('status', 'hadir')->count();
        $totalDispenPending = PengajuanIzin::where('jenis_izin', 'dispen')->where('status_approval', 'Pending')->count();
        $totalAlpha = Presensi::whereDate('tgl_presensi', $tanggal)->where('status', 'alpa')->count();

        $recentDispen = PengajuanIzin::with('siswa')->where('jenis_izin', 'dispen')->latest()->take(5)->get();
        $dispen = $this->queryDispen($request)->latest()->get();
        $monitoring = Presensi::with('siswa')->latest()->take(50)->get();

        $mapPengajuan = function (PengajuanIzin $p) {
            return [
                'id' => $p->id,
                'url' => route('kesiswaan.dispen.update', $p->id),
                'siswa' => $p->siswa,
                'tgl_mulai' => $p->tgl_mulai,
                'tgl_selesai' => $p->tgl_selesai,
                'alasan' => $p->alasan,
                'bukti_url' => $p->bukti_dokumen ? asset('storage/'.$p->bukti_dokumen) : null,
                'status_approval' => $p->status_approval,
            ];
        };

        $recentDispenPayload = $recentDispen->map($mapPengajuan)->values()->all();
        $dispenPayload = $dispen->map($mapPengajuan)->values()->all();

        return response()->json([
            'totalSiswa' => $totalSiswa,
            'totalHadirHariIni' => $totalHadirHariIni,
            'totalDispenPending' => $totalDispenPending,
            'totalAlpha' => $totalAlpha,
            'recentDispen' => $recentDispenPayload,
            'dispen' => $dispenPayload,
            'monitoring' => $monitoring,
            'ringkasan_dispen' => $this->ringkasanDispen(),
            'tanggal' => $tanggal,
            'tren_mingguan' => $this->trenMingguan(Carbon::parse($tanggal)),
        ]);
    }

    public function rekap(Request $request)
    {
        $bulan = AbsensiExcel::bulanDariRequest($request);
        $kelasDipilih = $request->query('kelas', '');
        $kelasList = Siswa::distinct()->orderBy('kelas')->pluck('kelas');

        if ($kelasDipilih !== '' && ! $kelasList->contains($kelasDipilih)) {
            $kelasDipilih = '';
        }

        $awalBulan = $bulan->copy()->startOfMonth();
        $akhirBulan = $bulan->copy()->endOfMonth();

        $presensiQuery = Presensi::with('siswa')
            ->whereBetween('tgl_presensi', [$awalBulan->toDateString(), $akhirBulan->toDateString()]);

        if ($kelasDipilih !== '') {
            $presensiQuery->whereHas('siswa', fn ($q) => $q->where('kelas', $kelasDipilih));
        }

        $presensis = $presensiQuery->get();

        $ringkasan = [
            'hadir' => $presensis->whereIn('status', [Presensi::STATUS_HADIR, Presensi::STATUS_TERLAMBAT, Presensi::STATUS_PULANG_CEPAT])->count(),
            'sakit' => $presensis->where('status', Presensi::STATUS_SAKIT)->count(),
            'izin' => $presensis->where('status', Presensi::STATUS_IZIN)->count(),
            'alpa' => $presensis->where('status', Presensi::STATUS_ALPA)->count(),
        ];

        $kelasUntukBaris = $kelasDipilih !== '' ? collect([$kelasDipilih]) : $kelasList;

        $barisKelas = $kelasUntukBaris->map(function ($kelas) use ($presensis) {
            $perKelas = $presensis->filter(fn (Presensi $presensi) => $presensi->siswa?->kelas === $kelas);

            return [
                'kelas' => $kelas,
                'jumlah_siswa' => Siswa::where('kelas', $kelas)->count(),
                'hadir' => $perKelas->whereIn('status', [Presensi::STATUS_HADIR, Presensi::STATUS_TERLAMBAT, Presensi::STATUS_PULANG_CEPAT])->count(),
                'terlambat' => $perKelas->where('status', Presensi::STATUS_TERLAMBAT)->count(),
                'dispen' => $perKelas->where('status', Presensi::STATUS_DISPEN)->count(),
                'izin' => $perKelas->where('status', Presensi::STATUS_IZIN)->count(),
                'sakit' => $perKelas->where('status', Presensi::STATUS_SAKIT)->count(),
                'alpa' => $perKelas->where('status', Presensi::STATUS_ALPA)->count(),
            ];
        })->values();

        $daftarBulan = collect(range(1, 12))->mapWithKeys(fn (int $nomor) => [$nomor => AbsensiExcel::namaBulan($nomor)]);
        $daftarTahun = collect(range(now()->year - 2, now()->year + 1));

        return view('portal.kesiswaan.rekap_global', [
            'bulan' => $bulan->month,
            'tahun' => $bulan->year,
            'periode' => $bulan->format('Y-m'),
            'kelasDipilih' => $kelasDipilih,
            'kelasList' => $kelasList,
            'daftarBulan' => $daftarBulan,
            'daftarTahun' => $daftarTahun,
            'ringkasan' => $ringkasan,
            'barisKelas' => $barisKelas,
        ]);
    }

    public function exportRekap(Request $request)
    {
        $bulan = AbsensiExcel::bulanDariRequest($request);
        $awalBulan = $bulan->copy()->startOfMonth();
        $akhirBulan = $bulan->copy()->endOfMonth();

        $kelasDipilih = $request->query('kelas', '');
        $kelasList = Siswa::distinct()->orderBy('kelas')->pluck('kelas');

        if ($kelasDipilih !== '' && ! $kelasList->contains($kelasDipilih)) {
            $kelasDipilih = '';
        }

        $kelasUntukExport = $kelasDipilih !== '' ? collect([$kelasDipilih]) : $kelasList;

        $blokKelas = $kelasUntukExport->map(function ($kelas) use ($awalBulan, $akhirBulan) {
            $siswas = Siswa::with(['presensis' => function ($q) use ($awalBulan, $akhirBulan) {
                $q->whereBetween('tgl_presensi', [$awalBulan->toDateString(), $akhirBulan->toDateString()]);
            }])->where('kelas', $kelas)->orderBy('nama_lengkap')->get();

            return ['kelas' => $kelas, 'siswas' => $siswas];
        });

        $blocks = AbsensiExcel::bangunBlok($blokKelas, $bulan);

        $html = view('portal.shared.export_absensi', [
            'blocks' => $blocks,
            'judulBulan' => AbsensiExcel::judulBulan($bulan),
            'tahunPelajaran' => AbsensiExcel::tahunPelajaran($bulan),
            'judul' => 'Rekap Absensi Global '.$bulan->format('Y-m'),
        ])->render();

        $suffix = $kelasDipilih !== '' ? '-'.str_replace(' ', '-', strtolower($kelasDipilih)) : '';

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel',
            'Content-Disposition' => 'attachment; filename="rekap-global'.$suffix.'-'.$bulan->format('Y-m').'.xls"',
        ]);
    }

    private function queryDispen(Request $request)
    {
        $query = PengajuanIzin::with('siswa')->where('jenis_izin', 'dispen');

        $status = $request->query('status');
        if (in_array($status, ['Pending', 'Disetujui', 'Ditolak'], true)) {
            $query->where('status_approval', $status);
        }

        $kelas = $request->query('kelas');
        if (is_string($kelas) && $kelas !== '') {
            $query->whereHas('siswa', fn ($q) => $q->where('kelas', $kelas));
        }

        $tanggal = $request->query('tanggal');
        if (is_string($tanggal) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $query->whereDate('tgl_mulai', $tanggal);
        }

        return $query;
    }

    private function ringkasanDispen(): array
    {
        $counts = PengajuanIzin::where('jenis_izin', 'dispen')
            ->selectRaw('status_approval, COUNT(*) as jumlah')
            ->groupBy('status_approval')
            ->pluck('jumlah', 'status_approval');

        return [
            'pending' => (int) $counts->get('Pending', 0),
            'disetujui' => (int) $counts->get('Disetujui', 0),
            'ditolak' => (int) $counts->get('Ditolak', 0),
            'total' => (int) $counts->sum(),
        ];
    }

    private function tanggalDipilih(Request $request): string
    {
        $tanggal = $request->query('tanggal', now()->toDateString());

        return is_string($tanggal) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)
            ? $tanggal
            : now()->toDateString();
    }

    private function trenMingguan(Carbon $akhir): array
    {
        $awal = $akhir->copy()->subDays(6)->startOfDay();

        $presensis = Presensi::whereBetween('tgl_presensi', [$awal->toDateString(), $akhir->toDateString()])->get();

        $perTanggal = $presensis->groupBy(fn (Presensi $presensi) => Carbon::parse($presensi->tgl_presensi)->toDateString());

        $tren = [];

        for ($tanggal = $awal->copy(); $tanggal->lte($akhir); $tanggal->addDay()) {
            $kunci = $tanggal->toDateString();
            $hariIni = $perTanggal->get($kunci, collect());

            $tren[] = [
                'tanggal' => $kunci,
                'label' => $tanggal->format('d/m'),
                'hadir' => $hariIni->whereIn('status', [Presensi::STATUS_HADIR, Presensi::STATUS_TERLAMBAT, Presensi::STATUS_PULANG_CEPAT])->count(),
                'alpa' => $hariIni->where('status', Presensi::STATUS_ALPA)->count(),
            ];
        }

        return $tren;
    }
}
