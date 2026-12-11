<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\GuruMapelController;
use App\Http\Controllers\KesiswaanController;
use App\Http\Controllers\OperatorController;
use App\Http\Controllers\SiswaController;
use App\Http\Controllers\WaliKelasController;
use Illuminate\Support\Facades\Route;

// ======================================================
// ROUTE TAMU / LOGIN
// ======================================================

Route::get('/', [AuthController::class, 'showLogin'])->name('login');

Route::post('/login', [AuthController::class, 'login'])
    ->name('login.process');

Route::post('/logout', [AuthController::class, 'logout'])
    ->name('logout');

// ======================================================
// ROUTE YANG MEMBUTUHKAN LOGIN
// ======================================================

Route::middleware(['auth'])->group(function () {

    // ==================================================
    // PORTAL SISWA
    // ==================================================

    Route::middleware(['role:siswa'])
        ->prefix('siswa')
        ->name('siswa.')
        ->group(function () {

            // Dashboard
            Route::get('/dashboard', [SiswaController::class, 'dashboard'])
                ->name('dashboard');

            Route::get('/status', [SiswaController::class, 'status'])
                ->name('status');

            // ==================================================
            // 1. PRESENSI
            // ==================================================

            Route::get('/presensi', [SiswaController::class, 'presensiForm'])
                ->name('presensi');

            Route::post('/presensi/store', [SiswaController::class, 'storePresensi'])
                ->middleware('throttle:presensi')
                ->name('presensi.store');

            // ==================================================
            // 2. IZIN / SAKIT
            // ==================================================

            Route::get('/izin', [SiswaController::class, 'izinForm'])
                ->name('izin');

            Route::post('/izin/store', [SiswaController::class, 'storeIzin'])
                ->middleware('throttle:izin')
                ->name('izin.store');

            Route::get('/izin/status', [SiswaController::class, 'statusPengajuan'])
                ->name('izin.status');

            // ==================================================
            // 3. RIWAYAT
            // ==================================================

            Route::get('/riwayat', [SiswaController::class, 'riwayat'])
                ->name('riwayat');

            Route::get('/riwayat/detail/{id}', [SiswaController::class, 'detailPresensi'])
                ->name('riwayat.detail');

            // ==================================================
            // 4. PROFILE
            // ==================================================

            Route::get('/profile', [SiswaController::class, 'profile'])
                ->name('profile');

            Route::post('/profile/update', [SiswaController::class, 'updateProfile'])
                ->name('profile.update');
        });

    // ==================================================
    // PORTAL GURU MAPEL
    // ==================================================

    Route::middleware(['role:guru_mapel'])
        ->prefix('guru')
        ->name('gurumapel.')
        ->group(function () {

            // Dashboard
            Route::get('/dashboard', [GuruMapelController::class, 'dashboard'])
                ->name('dashboard');

            // ==================================================
            // 1. VERIFIKASI KBM
            // ==================================================

            Route::get('/verifikasi-kbm', [GuruMapelController::class, 'verifikasiKbm'])
                ->name('kbm');

            Route::post('/verifikasi-kbm/store', [GuruMapelController::class, 'storeVerifikasiKbm'])
                ->name('kbm.store');

            Route::get('/status', [GuruMapelController::class, 'status'])
                ->name('status');
        });

    // ==================================================
    // PORTAL WALI KELAS
    // ==================================================

    Route::middleware(['role:wali_kelas'])
        ->prefix('walikelas')
        ->name('walikelas.')
        ->group(function () {

            // Dashboard
            Route::get('/dashboard', [WaliKelasController::class, 'dashboard'])
                ->name('dashboard');

            // ==================================================
            // 1. IZIN / SAKIT
            // ==================================================

            Route::get('/izin-sakit', [WaliKelasController::class, 'izinSakit'])
                ->name('izin');

            Route::post('/izin-sakit/{id}/update', [WaliKelasController::class, 'updateIzin'])
                ->name('izin.update');

            // ==================================================
            // 2. REKAP KELAS
            // ==================================================

            Route::get('/rekap', [WaliKelasController::class, 'rekapKelas'])
                ->name('rekap');

            Route::get('/rekap/export', [WaliKelasController::class, 'exportRekap'])
                ->name('rekap.export');

            Route::get('/status', [WaliKelasController::class, 'status'])
                ->name('status');

            Route::get('/siswa/{id}', [WaliKelasController::class, 'detailSiswa'])
                ->name('siswa.detail');
        });

    // ==================================================
    // PORTAL KESISWAAN
    // ==================================================

    Route::middleware(['role:kesiswaan'])
        ->prefix('kesiswaan')
        ->name('kesiswaan.')
        ->group(function () {

            // Dashboard
            Route::get('/dashboard', [KesiswaanController::class, 'dashboard'])
                ->name('dashboard');

            // ==================================================
            // 1. DISPEN / IZIN / SAKIT
            // ==================================================

            Route::get('/dispen', [KesiswaanController::class, 'dispen'])
                ->name('dispen');

            Route::post('/dispen/{id}/update', [KesiswaanController::class, 'updateDispen'])
                ->name('dispen.update');

            // ==================================================
            // 2. MONITORING
            // ==================================================

            Route::get('/monitoring', [KesiswaanController::class, 'monitoring'])
                ->name('monitoring');

            Route::get('/status', [KesiswaanController::class, 'status'])
                ->name('status');

            Route::get('/rekap', [KesiswaanController::class, 'rekap'])
                ->name('rekap');

            Route::get('/rekap/export', [KesiswaanController::class, 'exportRekap'])
                ->name('rekap.export');
        });

    // ==================================================
    // PORTAL OPERATOR / ADMIN
    // ==================================================

    Route::middleware(['role:operator'])
        ->prefix('operator')
        ->name('operator.')
        ->group(function () {

            // Dashboard
            Route::get('/dashboard', [OperatorController::class, 'dashboard'])
                ->name('dashboard');

            // ==================================================
            // 1. MANAJEMEN USERS
            // ==================================================

            Route::get('/users', [OperatorController::class, 'users'])
                ->name('users');

            Route::post('/users', [OperatorController::class, 'storeUser'])
                ->name('users.store');

            Route::get('/users/{id}/edit', [OperatorController::class, 'editUser'])
                ->name('users.edit');

            Route::put('/users/{id}', [OperatorController::class, 'updateUser'])
                ->name('users.update');

            // ==================================================
            // 2. DATA SISWA
            // ==================================================

            Route::get('/siswa', [OperatorController::class, 'siswa'])
                ->name('siswa');

            Route::post('/siswa/naik-kelas', [OperatorController::class, 'naikKelasMassal'])
                ->name('siswa.naikKelas');

            Route::post('/siswa/luluskan', [OperatorController::class, 'luluskanMassal'])
                ->name('siswa.luluskan');

            Route::post('/siswa/mutasi', [OperatorController::class, 'mutasiSiswa'])
                ->name('siswa.mutasi');

            // ==================================================
            // 3. MAPPING GURU
            // ==================================================

            Route::get('/mapping-guru', [OperatorController::class, 'mappingGuru'])
                ->name('mapping.guru');

            Route::post('/mapping-guru', [OperatorController::class, 'storeMappingGuru'])
                ->name('mapping.guru.store');

            Route::delete('/mapping-guru/{id}', [OperatorController::class, 'destroyMappingGuru'])
                ->name('mapping.guru.destroy');

            // ==================================================
            // 4. MAPPING WALI KELAS
            // ==================================================

            Route::get('/mapping-wali', [OperatorController::class, 'mappingWali'])
                ->name('mapping.wali');

            Route::post('/mapping-wali', [OperatorController::class, 'storeMappingWali'])
                ->name('mapping.wali.store');

            Route::delete('/mapping-wali/{id}', [OperatorController::class, 'destroyMappingWali'])
                ->name('mapping.wali.destroy');

            // ==================================================
            // 5. JADWAL
            // ==================================================

            Route::get('/jadwal', [OperatorController::class, 'jadwal'])
                ->name('jadwal');

            Route::post('/jadwal', [OperatorController::class, 'storeJadwal'])
                ->name('jadwal.store');

            // ==================================================
            // 6. HARI LIBUR
            // ==================================================

            Route::get('/hari-libur', [OperatorController::class, 'hariLibur'])
                ->name('libur');

            Route::post('/hari-libur', [OperatorController::class, 'storeHariLibur'])
                ->name('libur.store');

            Route::delete('/hari-libur/{id}', [OperatorController::class, 'destroyLibur'])
                ->name('libur.destroy');

            Route::get('/status', [OperatorController::class, 'status'])
                ->name('status');
        });
});
