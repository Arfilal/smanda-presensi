<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PengajuanIzin;
use App\Models\Presensi;
use App\Models\Siswa;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SiswaController extends Controller
{
    private function getDataSiswa()
    {
        return Siswa::where('user_id', Auth::id())->first();
    }

    public function dashboard()
    {
        $siswa = $this->getDataSiswa();
        $sekarang = Carbon::now();

        if (! $siswa) {
            return view('portal.siswa.dashboard', [
                'siswa' => null,
                'presensiHariIni' => null,
                'jadwalPresensi' => Presensi::jadwalPresensi($sekarang),
                'sesiPresensi' => 'masuk',
                'teksStatusPresensi' => 'Belum Absen',
                'teksTombolPresensi' => 'Presensi Masuk',
                'totalHadir' => 0,
                'totalTerlambat' => 0,
                'totalPulangCepat' => 0,
                'totalDispen' => 0,
                'totalSakit' => 0,
                'totalIzin' => 0,
                'totalAlpha' => 0,
            ]);
        }

        Presensi::sinkronkanPengajuanBulanan($siswa, $sekarang);
        Presensi::sinkronkanAlpaBulanan($siswa, $sekarang, $sekarang);
        Presensi::sinkronkanHariIni($siswa, $sekarang);

        $statusPresensi = Presensi::statusBeranda($siswa, $sekarang);
        $ringkasan = Presensi::ringkasanBulanan($siswa, $sekarang);

        return view('portal.siswa.dashboard', array_merge([
            'siswa' => $siswa,
            'presensiHariIni' => $statusPresensi['presensi'],
            'jadwalPresensi' => $statusPresensi['jadwal'],
            'sesiPresensi' => $statusPresensi['sesi'],
            'teksStatusPresensi' => $statusPresensi['status_teks'],
            'teksTombolPresensi' => $statusPresensi['teks_tombol'],
        ], $ringkasan));
    }

    public function presensiForm()
    {
        $siswa = $this->getDataSiswa();
        $sekarang = Carbon::now();

        if (! $siswa) {
            return view('portal.siswa.presensi', [
                'siswa' => null,
                'jadwalPresensi' => Presensi::jadwalPresensi($sekarang),
                'sesiPresensi' => 'masuk',
                'teksStatusPresensi' => 'Belum Absen',
            ]);
        }

        Presensi::sinkronkanHariIni($siswa, $sekarang);
        $statusPresensi = Presensi::statusBeranda($siswa, $sekarang);

        return view('portal.siswa.presensi', [
            'siswa' => $siswa,
            'jadwalPresensi' => $statusPresensi['jadwal'],
            'sesiPresensi' => $statusPresensi['sesi'],
            'teksStatusPresensi' => $statusPresensi['status_teks'],
        ]);
    }

    public function storePresensi(Request $request)
    {
        $siswa = $this->getDataSiswa();
        if (! $siswa) {
            return back()->with('error', 'Siswa tidak ditemukan.');
        }

        if ($siswa->status_siswa !== Siswa::STATUS_AKTIF) {
            return back()->with('error', 'Akun siswa tidak aktif, presensi tidak tersedia.');
        }

        $validated = $request->validate([
            'lokasi_lat' => 'required|numeric|between:-90,90',
            'lokasi_long' => 'required|numeric|between:-180,180',
            'tipe' => 'required|in:masuk,pulang',
            'image' => 'required',
            'device_time' => 'required',
        ]);

        $sekarang = Carbon::now();
        $jadwal = Presensi::jadwalPresensi($sekarang);

        if ($jadwal['libur']) {
            return back()->with('error', 'Hari ini adalah hari libur, presensi tidak tersedia.');
        }

        $jamBuka = Presensi::waktuPresensi($sekarang, $jadwal['jam_masuk']);
        $jamTutup = Presensi::waktuPresensi($sekarang, $jadwal['jam_pulang']);

        if ($sekarang->lessThan($jamBuka) || $sekarang->greaterThan($jamTutup)) {
            return back()->with('error', 'Presensi hanya tersedia pukul '.$jadwal['jam_masuk'].' sampai '.$jadwal['jam_pulang'].'.');
        }

        $jarak = $this->jarakMeter(
            (float) $validated['lokasi_lat'],
            (float) $validated['lokasi_long'],
            (float) config('presensi.sekolah_lat'),
            (float) config('presensi.sekolah_long'),
        );

        if ($jarak > (float) config('presensi.radius_meter')) {
            return back()->with('error', 'Presensi gagal: Anda berada di luar radius sekolah ('.round($jarak).' m dari titik sekolah).');
        }

        $statusPresensi = Presensi::statusBeranda($siswa, $sekarang);

        if ($statusPresensi['sesi'] === 'izin') {
            return back()->with('error', 'Anda sedang izin/dispen hari ini.');
        }

        if ($validated['tipe'] !== $statusPresensi['sesi']) {
            $pesan = $statusPresensi['sesi'] === 'pulang'
                ? 'Anda sudah melakukan presensi masuk hari ini.'
                : 'Anda belum melakukan presensi masuk.';

            return back()->with('error', $pesan);
        }

        $image = $this->decodeSelfie($validated['image']);

        if ($image === null) {
            return back()->with('error', 'Format foto selfie tidak valid atau ukuran melebihi batas.');
        }

        $fileName = 'selfie_'.$siswa->id.'_'.time().'.'.$image['ext'];
        Storage::disk('public')->put('uploads/'.$fileName, $image['data']);

        $jamServer = $sekarang->format('H:i:s');
        $tipePresensi = $validated['tipe'];

        $hasil = DB::transaction(function () use ($siswa, $sekarang, $tipePresensi, $jamServer, $validated, $fileName, $jadwal) {
            $presensi = Presensi::whereBelongsTo($siswa)
                ->whereDate('tgl_presensi', $sekarang->toDateString())
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($tipePresensi === 'masuk') {
                if (Presensi::sudahPresensiMasuk($presensi)) {
                    return ['error' => 'Anda sudah melakukan presensi masuk hari ini.'];
                }

                $dataPresensi = [
                    'siswa_id' => $siswa->id,
                    'tgl_presensi' => $sekarang->toDateString(),
                    'jam_masuk' => $jamServer,
                    'lokasi_lat' => $validated['lokasi_lat'],
                    'lokasi_long' => $validated['lokasi_long'],
                    'foto_selfie' => $fileName,
                    'status' => $sekarang->greaterThan(Presensi::batasTerlambat($sekarang, $jadwal))
                        ? Presensi::STATUS_TERLAMBAT
                        : Presensi::STATUS_HADIR,
                ];

                if ($presensi?->status === Presensi::STATUS_ALPA) {
                    $presensi->update($dataPresensi);
                } else {
                    try {
                        Presensi::create($dataPresensi);
                    } catch (QueryException) {
                        return ['error' => 'Anda sudah melakukan presensi masuk hari ini.'];
                    }
                }

                return ['success' => 'Presensi masuk berhasil direkam.'];
            }

            if (! Presensi::sudahPresensiMasuk($presensi)) {
                return ['error' => 'Anda belum melakukan presensi masuk.'];
            }

            $dataPulang = ['jam_pulang' => $jamServer];

            if ($sekarang->lessThan(Presensi::batasPulangCepat($sekarang, $jadwal))) {
                $dataPulang['status'] = Presensi::STATUS_PULANG_CEPAT;
            }

            $presensi->update($dataPulang);

            return ['success' => 'Presensi pulang berhasil direkam.'];
        });

        if (isset($hasil['error'])) {
            Storage::disk('public')->delete('uploads/'.$fileName);
        }

        return redirect()->route('siswa.dashboard')->with(
            isset($hasil['success']) ? 'success' : 'error',
            $hasil['success'] ?? $hasil['error']
        );
    }

    public function riwayat(Request $request)
    {
        $siswa = $this->getDataSiswa();
        $periode = $request->input('periode', date('Y-m'));

        if (! is_string($periode) || ! preg_match('/^\d{4}-\d{2}$/', $periode)) {
            $periode = Carbon::now()->format('Y-m');
        }

        $bulan = Carbon::createFromFormat('!Y-m', $periode)->startOfMonth();

        $riwayats = collect();
        if ($siswa) {
            Presensi::sinkronkanPengajuanBulanan($siswa, $bulan);
            Presensi::sinkronkanAlpaBulanan($siswa, $bulan, Carbon::now());
            $riwayats = Presensi::where('siswa_id', $siswa->id)
                ->where('tgl_presensi', 'LIKE', '%'.$periode.'%')
                ->latest()
                ->get();
        }

        $statistik = [
            'tepatWaktu' => $riwayats->where('status', Presensi::STATUS_HADIR)->count(),
            'telat' => $riwayats->where('status', Presensi::STATUS_TERLAMBAT)->count(),
            'izinSakit' => $riwayats->whereIn('status', [Presensi::STATUS_IZIN, Presensi::STATUS_SAKIT])->count(),
            'alpa' => $riwayats->where('status', Presensi::STATUS_ALPA)->count(),
        ];

        return view('portal.siswa.riwayat', compact('siswa', 'riwayats', 'periode', 'statistik'));
    }

    public function izinForm()
    {
        $siswa = $this->getDataSiswa();
        $pengajuans = collect();
        if ($siswa) {
            $pengajuans = PengajuanIzin::where('siswa_id', $siswa->id)->latest()->get();
        }

        return view('portal.siswa.izin', compact('siswa', 'pengajuans'));
    }

    public function storeIzin(Request $request)
    {
        $siswa = $this->getDataSiswa();
        if (! $siswa) {
            return back()->with('error', 'Siswa tidak ditemukan.');
        }

        if ($siswa->status_siswa !== Siswa::STATUS_AKTIF) {
            return back()->with('error', 'Akun siswa tidak aktif, pengajuan tidak tersedia.');
        }

        $validated = $request->validate([
            'jenis_izin' => 'required|in:dispen,sakit,izin',
            'tgl_mulai' => 'required|date|after_or_equal:today',
            'tgl_selesai' => 'required|date|after_or_equal:tgl_mulai',
            'alasan' => 'required|string|max:1000',
            'bukti_dokumen' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:2048',
        ]);

        $bentrok = PengajuanIzin::whereBelongsTo($siswa)
            ->whereIn('status_approval', ['Pending', 'Disetujui'])
            ->whereDate('tgl_mulai', '<=', $validated['tgl_selesai'])
            ->whereDate('tgl_selesai', '>=', $validated['tgl_mulai'])
            ->exists();

        if ($bentrok) {
            return back()
                ->withInput()
                ->with('error', 'Anda masih memiliki pengajuan aktif pada rentang tanggal tersebut.');
        }

        $bukti = $request->hasFile('bukti_dokumen')
            ? $request->file('bukti_dokumen')->store('uploads/bukti-izin', 'public')
            : null;

        $izin = PengajuanIzin::create([
            'siswa_id' => $siswa->id,
            'tgl_pengajuan' => now()->toDateString(),
            'tgl_mulai' => $validated['tgl_mulai'],
            'tgl_selesai' => $validated['tgl_selesai'],
            'jenis_izin' => $validated['jenis_izin'],
            'alasan' => $validated['alasan'],
            'bukti_dokumen' => $bukti,
            'status_approval' => 'Pending',
        ]);

        AuditLog::catat('izin.pengajuan', $izin, [
            'jenis_izin' => $izin->jenis_izin,
            'tgl_mulai' => $izin->tgl_mulai,
            'tgl_selesai' => $izin->tgl_selesai,
        ]);

        return back()->with('success', 'Pengajuan berhasil dikirim (Dispen ke Kesiswaan, Izin/Sakit ke Wali Kelas).');
    }

    public function profile()
    {
        $siswa = $this->getDataSiswa();

        return view('portal.siswa.profile', compact('siswa'));
    }

    public function detailPresensi($id)
    {
        $siswa = $this->getDataSiswa();

        if (! $siswa) {
            return redirect()->route('siswa.dashboard')->with('error', 'Data siswa tidak ditemukan.');
        }

        $presensi = Presensi::where('id', $id)->where('siswa_id', $siswa->id)->firstOrFail();

        return view('portal.siswa.detail_presensi', compact('siswa', 'presensi'));
    }

    public function updateProfile(Request $request)
    {
        $siswa = $this->getDataSiswa();

        if (! $siswa) {
            return redirect()->route('siswa.dashboard')->with('error', 'Data siswa tidak ditemukan.');
        }

        $validated = $request->validate([
            'nama_lengkap' => 'required|string|max:50',
            'no_hp' => 'required|string|max:20',
            'alamat' => 'nullable|string|max:255',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        DB::transaction(function () use ($siswa, $request, $validated) {
            $siswa->user()->update(['name' => $validated['nama_lengkap']]);

            $data = [
                'nama_lengkap' => $validated['nama_lengkap'],
                'no_hp' => $validated['no_hp'],
                'alamat' => $validated['alamat'] ?? null,
            ];

            if ($request->hasFile('foto')) {
                if ($siswa->foto) {
                    Storage::disk('public')->delete($siswa->foto);
                }

                $data['foto'] = $request->file('foto')->store('uploads', 'public');
            }

            $siswa->update($data);
        });

        return redirect()->route('siswa.profile')->with('success', 'Profil berhasil diperbarui.');
    }

    public function status()
    {
        $siswa = $this->getDataSiswa();
        $sekarang = Carbon::now();

        if (! $siswa) {
            return response()->json(['siswa' => false]);
        }

        $statusPresensi = Presensi::statusBeranda($siswa, $sekarang);

        return response()->json([
            'siswa' => true,
            'sesi' => $statusPresensi['sesi'],
            'status_teks' => $statusPresensi['status_teks'],
            'teks_tombol' => $statusPresensi['teks_tombol'],
            'jadwal' => $statusPresensi['jadwal'],
            'server_time' => $sekarang->toIso8601String(),
            'server_time_display' => $sekarang->format('H:i:s'),
            'ringkasan' => Presensi::ringkasanBulanan($siswa, $sekarang),
            'izin_pending' => PengajuanIzin::where('siswa_id', $siswa->id)
                ->where('status_approval', 'Pending')
                ->count(),
        ]);
    }

    public function statusPengajuan()
    {
        $siswa = $this->getDataSiswa();

        if (! $siswa) {
            return response()->json(['pengajuans' => [], 'pending' => 0]);
        }

        $pengajuans = PengajuanIzin::where('siswa_id', $siswa->id)
            ->latest()
            ->get()
            ->map(fn (PengajuanIzin $izin) => [
                'id' => $izin->id,
                'jenis_izin' => $izin->jenis_izin,
                'status_approval' => $izin->status_approval,
            ]);

        return response()->json([
            'pengajuans' => $pengajuans,
            'pending' => PengajuanIzin::where('siswa_id', $siswa->id)
                ->where('status_approval', 'Pending')
                ->count(),
        ]);
    }

    private function jarakMeter(float $lat1, float $long1, float $lat2, float $long2): float
    {
        $bumi = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLong = deg2rad($long2 - $long1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLong / 2) ** 2;

        return $bumi * (2 * atan2(sqrt($a), sqrt(1 - $a)));
    }

    private function decodeSelfie(string $payload): ?array
    {
        if (! preg_match('#^data:image/(png|jpe?g|webp);base64,#i', $payload, $cocok)) {
            return null;
        }

        $mime = strtolower($cocok[1]);
        $data = base64_decode(substr($payload, strlen($cocok[0])), true);

        if ($data === false || $data === '') {
            return null;
        }

        if (strlen($data) > (int) config('presensi.max_foto_kb') * 1024) {
            return null;
        }

        if (@getimagesizefromstring($data) === false) {
            return null;
        }

        $ext = match ($mime) {
            'jpeg', 'jpg' => 'jpg',
            'webp' => 'webp',
            default => 'png',
        };

        return ['data' => $data, 'ext' => $ext];
    }
}
