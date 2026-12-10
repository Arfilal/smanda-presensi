<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Lokasi & Radius Geofencing Sekolah
    |--------------------------------------------------------------------------
    |
    | Presensi hanya diterima bila koordinat perangkat siswa berada di dalam
    | radius (meter) dari titik sekolah. Nilai dapat ditimpa lewat .env.
    |
    */

    'sekolah_lat' => (float) env('PRESENSI_SEKOLAH_LAT', -7.6864444),

    'sekolah_long' => (float) env('PRESENSI_SEKOLAH_LONG', 109.0359562),

    'radius_meter' => (int) env('PRESENSI_RADIUS_METER', 50),

    'toleransi_terlambat' => (int) env('PRESENSI_TOLERANSI_TERLAMBAT', 75),

    'toleransi_pulang_cepat' => (int) env('PRESENSI_TOLERANSI_PULANG_CEPAT', 15),

    'max_foto_kb' => (int) env('PRESENSI_MAX_FOTO_KB', 2048),

];
