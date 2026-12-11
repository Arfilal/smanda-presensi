<?php

namespace App\Support;

use App\Models\Presensi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class AbsensiExcel
{
    private const NAMA_BULAN = [
        1 => 'JANUARI',
        2 => 'FEBRUARI',
        3 => 'MARET',
        4 => 'APRIL',
        5 => 'MEI',
        6 => 'JUNI',
        7 => 'JULI',
        8 => 'AGUSTUS',
        9 => 'SEPTEMBER',
        10 => 'OKTOBER',
        11 => 'NOVEMBER',
        12 => 'DESEMBER',
    ];

    public static function bulanDariRequest(Request $request): Carbon
    {
        $periode = $request->query('periode');

        if (is_string($periode) && preg_match('/^\d{4}-\d{2}$/', $periode)) {
            return Carbon::createFromFormat('!Y-m', $periode)->startOfMonth();
        }

        $bulan = filter_var($request->query('bulan'), FILTER_VALIDATE_INT);
        $tahun = filter_var($request->query('tahun'), FILTER_VALIDATE_INT);

        if ($bulan !== false && $tahun !== false && $bulan >= 1 && $bulan <= 12) {
            return Carbon::create($tahun, $bulan, 1)->startOfMonth();
        }

        return now()->copy()->startOfMonth();
    }

    public static function tahunPelajaran(Carbon $bulan): string
    {
        return $bulan->month >= 7
            ? $bulan->year.'/'.($bulan->year + 1)
            : ($bulan->year - 1).'/'.$bulan->year;
    }

    public static function judulBulan(Carbon $bulan): string
    {
        return self::NAMA_BULAN[$bulan->month].' '.$bulan->year;
    }

    public static function namaBulan(int $bulan): string
    {
        return ucfirst(strtolower(self::NAMA_BULAN[$bulan] ?? ''));
    }

    /**
     * @param  Collection<int, array{kelas: string, siswas: Collection}>  $blokKelas
     */
    public static function bangunBlok(Collection $blokKelas, Carbon $bulan): array
    {
        $hariDalamBulan = (int) $bulan->copy()->endOfMonth()->day;
        $hariIni = now()->startOfDay();

        $statusLibur = [];

        for ($hari = 1; $hari <= $hariDalamBulan; $hari++) {
            $statusLibur[$hari] = Presensi::jadwalPresensi($bulan->copy()->day($hari))['libur'];
        }

        return $blokKelas->map(function (array $blok) use ($bulan, $hariDalamBulan, $hariIni, $statusLibur) {
            $baris = $blok['siswas']->values()->map(function ($siswa, $indeks) use ($bulan, $hariDalamBulan, $hariIni, $statusLibur) {
                $presensiPerTanggal = $siswa->presensis->keyBy(
                    fn (Presensi $presensi) => Carbon::parse($presensi->tgl_presensi)->toDateString()
                );

                $sel = [];

                for ($hari = 1; $hari <= $hariDalamBulan; $hari++) {
                    $tanggal = $bulan->copy()->day($hari);
                    $kunci = $tanggal->toDateString();

                    if ($statusLibur[$hari]) {
                        $sel[$hari] = ['kode' => '', 'libur' => true];
                    } elseif ($tanggal->greaterThan($hariIni)) {
                        $sel[$hari] = ['kode' => '', 'libur' => false];
                    } elseif ($presensiPerTanggal->has($kunci)) {
                        $sel[$hari] = ['kode' => self::kodeStatus($presensiPerTanggal->get($kunci)->status), 'libur' => false];
                    } elseif ($siswa->created_at && $tanggal->lt($siswa->created_at->copy()->startOfDay())) {
                        $sel[$hari] = ['kode' => '', 'libur' => false];
                    } else {
                        $sel[$hari] = ['kode' => 'A', 'libur' => false];
                    }
                }

                $ket = ['S' => 0, 'I' => 0, 'A' => 0];

                foreach ($sel as $selHari) {
                    if (array_key_exists($selHari['kode'], $ket)) {
                        $ket[$selHari['kode']]++;
                    }
                }

                return [
                    'no_urut' => $indeks + 1,
                    'nisn' => $siswa->nisn,
                    'nama' => $siswa->nama_lengkap,
                    'jk' => $siswa->jenis_kelamin,
                    'sel' => $sel,
                    'ket' => $ket,
                ];
            })->all();

            return [
                'kelas' => $blok['kelas'],
                'hari' => range(1, $hariDalamBulan),
                'baris' => $baris,
            ];
        })->all();
    }

    private static function kodeStatus(?string $status): string
    {
        return match ($status) {
            Presensi::STATUS_HADIR, Presensi::STATUS_PULANG_CEPAT => 'H',
            Presensi::STATUS_TERLAMBAT => 'T',
            Presensi::STATUS_SAKIT => 'S',
            Presensi::STATUS_IZIN => 'I',
            Presensi::STATUS_DISPEN => 'D',
            Presensi::STATUS_ALPA => 'A',
            default => '',
        };
    }
}
