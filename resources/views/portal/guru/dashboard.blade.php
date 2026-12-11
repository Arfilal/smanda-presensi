@extends('layouts.gurumapel')
@section('title', 'Dashboard Guru Mapel')
@section('content')
<div class="mb-4">
    <h3 class="fw-bold text-dark">Dashboard Guru Mapel</h3>
    <p class="text-muted small">Ringkasan penugasan kelas mengajar dan verifikasi kehadiran fisik siswa.</p>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card card-stat p-3 bg-white">
            <small class="text-muted fw-bold">KELAS DIAMPU</small>
            <h3 class="fw-bold text-dark mt-1" id="totalKelas">{{ $totalKelas }} <span class="fs-6 text-muted fw-normal">rombel</span></h3>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-stat p-3 bg-white">
            <small class="text-muted fw-bold">TOTAL SISWA DIAJAR</small>
            <h3 class="fw-bold text-dark mt-1" id="totalSiswa">{{ $totalSiswa }} <span class="fs-6 text-muted fw-normal">siswa</span></h3>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-stat p-3 bg-white">
            <small class="text-muted fw-bold">VERIFIKASI KBM HARI INI</small>
            <h3 class="fw-bold text-success mt-1" id="totalVerifikasi">{{ $totalVerifikasi }} <span class="fs-6 text-muted fw-normal">tercatat</span></h3>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card card-stat p-3 h-100 {{ $statusSistem['libur'] ? 'bg-danger text-white' : 'bg-success text-white' }}" id="statusSistemPanel">
            <small class="fw-bold">STATUS SISTEM</small>
            <h5 class="fw-bold mt-1 mb-0" id="statusSistemText">{{ $statusSistem['teks'] }}</h5>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card card-stat p-3 bg-white h-100">
            <small class="text-muted fw-bold">LOKASI PRESENSI</small>
            <h5 class="fw-bold text-dark mt-1 mb-0" id="lokasiPresensi">{{ $lokasiPresensi }}</h5>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card card-stat p-3 bg-white">
            <small class="text-muted fw-bold">HADIR HARI INI</small>
            <h3 class="fw-bold text-success mt-1" id="totalHadirHariIni">{{ $totalHadirHariIni }} <span class="fs-6 text-muted fw-normal">siswa</span></h3>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card card-stat p-3 bg-white">
            <small class="text-muted fw-bold">TOTAL DISPEN / IZIN / SAKIT HARI INI</small>
            <h3 class="fw-bold text-warning mt-1" id="totalDispenIzinSakitHariIni">{{ $totalDispenIzinSakitHariIni }} <span class="fs-6 text-muted fw-normal">siswa</span></h3>
        </div>
    </div>
</div>

<div class="card card-stat p-4 bg-white">
    <h5 class="fw-bold mb-3">Daftar Rombel Kelas Penugasan Anda</h5>
    <ul class="list-group list-group-flush">
        @forelse($kelasDiampu as $kls)
            <li class="list-group-item d-flex justify-content-between align-items-center py-3">
                <span class="fw-semibold text-dark"><i class="fa-solid fa-chalkboard text-primary me-2"></i> {{ $kls }}</span>
                <a href="{{ route('gurumapel.kbm', ['kelas' => $kls]) }}" class="btn btn-sm btn-outline-primary px-3">Buka Verifikasi KBM</a>
            </li>
        @empty
            <li class="list-group-item text-center text-muted py-3">Belum ada kelas yang di-mapping ke akun Anda. (Pastikan Operator sudah menautkan mapping guru mapel).</li>
        @endforelse
    </ul>
</div>

<script>
(function () {
    const statusUrl = @json(route('gurumapel.status'));
    const totalKelasEl = document.getElementById('totalKelas');
    const totalSiswaEl = document.getElementById('totalSiswa');
    const totalVerifikasiEl = document.getElementById('totalVerifikasi');
    const totalHadirHariIniEl = document.getElementById('totalHadirHariIni');
    const totalDispenIzinSakitHariIniEl = document.getElementById('totalDispenIzinSakitHariIni');
    const statusSistemPanel = document.getElementById('statusSistemPanel');
    const statusSistemText = document.getElementById('statusSistemText');
    const lokasiPresensiEl = document.getElementById('lokasiPresensi');

    async function muatStatus() {
        try {
            const res = await fetch(statusUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) return;

            const data = await res.json();

            if (totalKelasEl) { totalKelasEl.textContent = data.totalKelas; }
            if (totalSiswaEl) { totalSiswaEl.textContent = data.totalSiswa; }
            if (totalVerifikasiEl) { totalVerifikasiEl.textContent = data.totalVerifikasi; }
            if (totalHadirHariIniEl) { totalHadirHariIniEl.textContent = data.totalHadirHariIni; }
            if (totalDispenIzinSakitHariIniEl) { totalDispenIzinSakitHariIniEl.textContent = data.totalDispenIzinSakitHariIni; }
            if (statusSistemText) { statusSistemText.textContent = data.status_sistem?.teks ?? statusSistemText.textContent; }
            if (statusSistemPanel) { statusSistemPanel.className = 'card card-stat p-3 h-100 ' + (data.status_sistem?.libur ? 'bg-danger text-white' : 'bg-success text-white'); }
            if (lokasiPresensiEl) { lokasiPresensiEl.textContent = data.lokasi_presensi ?? lokasiPresensiEl.textContent; }
        } catch (e) {
            return;
        }
    }

    let timer = null;

    function mulai() {
        if (timer !== null) return;
        muatStatus();
        timer = setInterval(muatStatus, 30000);
    }

    function hentikan() {
        if (timer === null) return;
        clearInterval(timer);
        timer = null;
    }

    document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
            hentikan();
        } else {
            mulai();
        }
    });

    mulai();
})();
</script>
@endsection