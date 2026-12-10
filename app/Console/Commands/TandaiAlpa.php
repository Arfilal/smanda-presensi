<?php

namespace App\Console\Commands;

use App\Models\Presensi;
use App\Models\Siswa;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

#[Signature('presensi:tandai-alpa')]
#[Description('Sinkronkan status alpa harian untuk seluruh siswa')]
class TandaiAlpa extends Command
{
    public function handle(): int
    {
        $sekarang = Carbon::now();
        $jumlah = 0;

        Siswa::query()->chunkById(200, function ($siswas) use ($sekarang, &$jumlah) {
            foreach ($siswas as $siswa) {
                Presensi::sinkronkanHariIni($siswa, $sekarang);
                $jumlah++;
            }
        });

        $this->info('Sinkronisasi presensi selesai untuk '.$jumlah.' siswa.');

        return self::SUCCESS;
    }
}
