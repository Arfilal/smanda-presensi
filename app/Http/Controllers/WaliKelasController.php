<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\MappingWaliKelas;
use App\Models\PengajuanIzin;
use App\Models\Presensi;
use App\Models\Siswa;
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
    public function dashboard()
    {
        $kelas = $this->getKelasBinaan();

        // Jika belum dimapping ke kelas manapun, berikan nilai default kosong
        if (! $kelas) {
            return view('portal.walikelas.dashboard', [
                'kelas' => 'Belum Dimapping',
                'totalSiswa' => 0,
                'hadirHariIni' => 0,
                'izinPending' => 0,
                'alpaHariIni' => 0,
                'siswas' => collect(),
            ]);
        }

        $siswas = Siswa::where('kelas', $kelas)->get();
        $siswaIds = $siswas->pluck('id');

        $totalSiswa = $siswas->count();
        $hadirHariIni = Presensi::whereIn('siswa_id', $siswaIds)->whereDate('tgl_presensi', now()->toDateString())->where('status', 'hadir')->count();
        $izinPending = PengajuanIzin::whereIn('siswa_id', $siswaIds)->whereIn('jenis_izin', ['izin', 'sakit'])->where('status_approval', 'Pending')->count();
        $alpaHariIni = Presensi::whereIn('siswa_id', $siswaIds)->whereDate('tgl_presensi', now()->toDateString())->where('status', 'alpa')->count();

        return view('portal.walikelas.dashboard', compact('kelas', 'totalSiswa', 'hadirHariIni', 'izinPending', 'alpaHariIni', 'siswas'));
    }

    // 2. Menu Approval Izin / Sakit
    public function izinSakit()
    {
        $kelas = $this->getKelasBinaan();
        $siswaIds = Siswa::where('kelas', $kelas)->pluck('id');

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
    public function rekapKelas()
    {
        $kelas = $this->getKelasBinaan();
        $siswas = Siswa::with(['presensis' => function ($q) {
            $q->whereDate('tgl_presensi', now()->toDateString());
        }])->where('kelas', $kelas)->get();

        return view('portal.walikelas.rekap', compact('siswas', 'kelas'));
    }

    public function status()
    {
        $kelas = $this->getKelasBinaan();

        if ($kelas === null) {
            return response()->json([
                'kelas' => null,
                'totalSiswa' => 0,
                'hadirHariIni' => 0,
                'alpaHariIni' => 0,
                'izinPending' => 0,
                'siswas' => [],
                'pengajuans' => [],
            ]);
        }

        $siswas = Siswa::where('kelas', $kelas)->get();
        $siswaIds = $siswas->pluck('id');

        $presensiHariIni = Presensi::whereIn('siswa_id', $siswaIds)
            ->whereDate('tgl_presensi', now()->toDateString())
            ->get();

        $hadirHariIni = $presensiHariIni->where('status', Presensi::STATUS_HADIR)->count();
        $alpaHariIni = $presensiHariIni->where('status', Presensi::STATUS_ALPA)->count();

        $izinPending = PengajuanIzin::whereIn('siswa_id', $siswaIds)
            ->whereIn('jenis_izin', ['izin', 'sakit'])
            ->where('status_approval', 'Pending')
            ->count();

        $presensiBySiswa = $presensiHariIni->groupBy('siswa_id');

        $siswasPayload = $siswas->map(function (Siswa $siswa) use ($presensiBySiswa) {
            $presensi = $presensiBySiswa->get($siswa->id)?->first();

            return [
                'id' => $siswa->id,
                'nama_lengkap' => $siswa->nama_lengkap,
                'nisn' => $siswa->nisn,
                'jenis_kelamin' => $siswa->jenis_kelamin,
                'no_hp' => $siswa->no_hp,
                'status' => $presensi?->status,
                'jam_masuk' => $presensi?->jam_masuk,
                'jam_pulang' => $presensi?->jam_pulang,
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
            'alpaHariIni' => $alpaHariIni,
            'izinPending' => $izinPending,
            'siswas' => $siswasPayload,
            'pengajuans' => $pengajuansPayload,
        ]);
    }
}
