<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PengajuanIzin;
use App\Models\Presensi;
use App\Models\Siswa;
use Illuminate\Http\Request;

class KesiswaanController extends Controller
{
    // 1. Dashboard Kesiswaan
    public function dashboard()
    {
        $totalSiswa = Siswa::count();
        $totalHadirHariIni = Presensi::whereDate('tgl_presensi', date('Y-m-d'))->where('status', 'hadir')->count();
        $totalDispenPending = PengajuanIzin::where('jenis_izin', 'dispen')->where('status_approval', 'Pending')->count();
        $totalAlpha = Presensi::whereDate('tgl_presensi', date('Y-m-d'))->where('status', 'alpa')->count();

        $recentDispen = PengajuanIzin::with('siswa')->where('jenis_izin', 'dispen')->latest()->take(5)->get();

        return view('portal.kesiswaan.dashboard', compact('totalSiswa', 'totalHadirHariIni', 'totalDispenPending', 'totalAlpha', 'recentDispen'));
    }

    // 2. Menu Approval Dispensasi (Dispen)
    public function dispen()
    {
        // Kesiswaan khusus menangani pengajuan dengan jenis 'dispen'
        $pengajuans = PengajuanIzin::with('siswa')->where('jenis_izin', 'dispen')->latest()->get();

        return view('portal.kesiswaan.dispen', compact('pengajuans'));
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

    public function status()
    {
        $totalSiswa = Siswa::count();
        $totalHadirHariIni = Presensi::whereDate('tgl_presensi', now()->toDateString())->where('status', 'hadir')->count();
        $totalDispenPending = PengajuanIzin::where('jenis_izin', 'dispen')->where('status_approval', 'Pending')->count();
        $totalAlpha = Presensi::whereDate('tgl_presensi', now()->toDateString())->where('status', 'alpa')->count();

        $recentDispen = PengajuanIzin::with('siswa')->where('jenis_izin', 'dispen')->latest()->take(5)->get();
        $dispen = PengajuanIzin::with('siswa')->where('jenis_izin', 'dispen')->latest()->get();
        $monitoring = Presensi::with('siswa')->latest()->take(50)->get();

        $mapPengajuan = function (PengajuanIzin $p) {
            return [
                'id' => $p->id,
                'url' => route('kesiswaan.dispen.update', $p->id),
                'siswa' => $p->siswa,
                'tgl_mulai' => $p->tgl_mulai,
                'tgl_selesai' => $p->tgl_selesai,
                'alasan' => $p->alasan,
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
        ]);
    }
}
