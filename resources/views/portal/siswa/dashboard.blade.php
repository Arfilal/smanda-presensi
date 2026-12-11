@extends('layouts.siswa')
@section('title', 'Dashboard Siswa')
@section('content')
<!-- Header Profil Card -->
<div class="card card-custom p-4 bg-white mb-3">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <span class="text-muted" style="font-size: 12px;">SELAMAT PAGI,</span>
            <h5 class="fw-bold text-dark mb-1">{{ $siswa->nama_lengkap ?? Auth::user()->name }}</h5>
            <div>
                <!-- Perbaikan: Menampilkan teks nama kelas dari database secara langsung -->
                <span class="fw-bold text-primary" style="font-size: 12px;">{{ $siswa->kelas ?? '-' }}</span>
                <small class="text-muted ms-1" style="font-size: 11px;">| SMAN 2 Cilacap</small>
            </div>
        </div>
        <div class="text-center bg-light p-3 rounded-circle shadow-sm" style="width: 55px; height: 55px; display: flex; align-items: center; justify-content: center;">
            <i class="fa-solid fa-graduation-cap text-primary fs-4"></i>
        </div>
    </div>
</div>

<!-- Status Kehadiran Hari Ini -->
@php
    $statusColor = in_array($sesiPresensi, ['libur', 'izin'], true)
        ? 'text-muted'
        : (in_array($sesiPresensi, ['pulang', 'selesai'], true) ? 'text-success' : 'text-danger');
@endphp
<div class="card card-custom p-3 bg-white mb-3 border-start border-4 border-primary">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <span class="text-muted" style="font-size: 11px; font-weight:700;">STATUS KEHADIRAN HARI INI</span>
            <h6 id="statusText" class="fw-bold mb-0 mt-1 {{ $statusColor }}">{{ $teksStatusPresensi }}</h6>
            <small id="jadwalText" class="text-muted d-block mt-1" style="font-size: 10px;">
                @if($jadwalPresensi['libur'])
                    {{ $jadwalPresensi['keterangan'] ?? 'Hari Libur' }}
                @else
                    Jam presensi: {{ $jadwalPresensi['jam_masuk'] }} - {{ $jadwalPresensi['jam_pulang'] }}
                @endif
            </small>
        </div>
        <i class="fa-solid fa-circle-check text-success fs-3"></i>
    </div>
</div>

<!-- Kartu Statistik Bulanan -->
<div class="row g-2 mb-3">
    <div class="col-md-6 col-6">
        <div class="card card-custom p-3 bg-primary text-white h-100">
            <small style="font-size: 11px; opacity: 0.8;">HADIR BULAN INI</small>
            <h3 class="fw-bold mb-0 mt-1"><span id="totalHadir">{{ $totalHadir }}</span> <span class="fs-6 fw-normal">Hari</span></h3>
        </div>
    </div>
    <div class="col-md-6 col-6">
        <div class="card card-custom p-3 bg-white border h-100">
            <small class="text-muted" style="font-size: 11px;">TERLAMBAT</small>
            <h3 class="fw-bold text-dark mb-0 mt-1"><span id="totalTerlambat">{{ $totalTerlambat }}</span> <span class="fs-6 text-muted fw-normal">Kali</span></h3>
        </div>
    </div>
    <div class="col-6 col-md">
        <div class="card card-custom p-2 bg-white text-center border">
            <small class="text-muted" style="font-size: 10px;">DISPEN</small>
            <h5 class="fw-bold text-primary mb-0"><span id="totalDispen">{{ $totalDispen }}</span></h5>
        </div>
    </div>
    <div class="col-6 col-md">
        <div class="card card-custom p-2 bg-white text-center border">
            <small class="text-muted" style="font-size: 10px;">SAKIT</small>
            <h5 class="fw-bold text-success mb-0"><span id="totalSakit">{{ $totalSakit }}</span></h5>
        </div>
    </div>
    <div class="col-6 col-md">
        <div class="card card-custom p-2 bg-white text-center border">
            <small class="text-muted" style="font-size: 10px;">IZIN</small>
            <h5 class="fw-bold text-warning mb-0"><span id="totalIzin">{{ $totalIzin }}</span></h5>
        </div>
    </div>
    <div class="col-6 col-md">
        <div class="card card-custom p-2 bg-white text-center border">
            <small class="text-muted" style="font-size: 10px;">ALPA</small>
            <h5 class="fw-bold text-danger mb-0"><span id="totalAlpha">{{ $totalAlpha }}</span></h5>
        </div>
    </div>
    <div class="col-6 col-md">
        <div class="card card-custom p-2 bg-white text-center border">
            <small class="text-muted" style="font-size: 10px;">PULANG CEPAT</small>
            <h5 class="fw-bold text-secondary mb-0"><span id="totalPulangCepat">{{ $totalPulangCepat }}</span></h5>
        </div>
    </div>
</div>

<div class="mb-3">
    <a href="{{ route('siswa.riwayat') }}" class="btn btn-outline-primary w-100 py-2 fw-semibold" style="font-size: 13px;">
        <i class="fa-solid fa-clock-rotate-left me-1"></i> Lihat Semua Histori Absensi
    </a>
</div>

<!-- Tombol Aksi Cepat -->
<div class="row g-2">
    <div class="col-6">
        <a href="{{ route('siswa.presensi') }}" id="btnPresensi" class="btn btn-primary w-100 py-2 fw-semibold rounded-3 shadow-sm {{ in_array($sesiPresensi, ['selesai', 'libur', 'izin'], true) ? 'disabled pe-none opacity-50' : '' }}" style="font-size: 13px; background-color: #1b3167;">
            <i class="fa-solid fa-camera me-1"></i> <span id="btnPresensiLabel">{{ $teksTombolPresensi }}</span>
        </a>
    </div>
    <div class="col-6">
        <a href="{{ route('siswa.izin') }}" class="btn btn-outline-primary w-100 py-2 fw-semibold rounded-3 shadow-sm" style="font-size: 13px;">
            <i class="fa-solid fa-file-pen me-1"></i> Ajukan Izin/Dispen
            <span id="izinPendingBadge" class="badge bg-warning text-dark ms-1 d-none"></span>
        </a>
    </div>
</div>

<script>
(function () {
    const statusUrl = @json(route('siswa.status'));
    const statusText = document.getElementById('statusText');
    const jadwalText = document.getElementById('jadwalText');
    const btnPresensi = document.getElementById('btnPresensi');
    const btnLabel = document.getElementById('btnPresensiLabel');
    const izinBadge = document.getElementById('izinPendingBadge');
    const totals = {
        totalHadir: document.getElementById('totalHadir'),
        totalTerlambat: document.getElementById('totalTerlambat'),
        totalDispen: document.getElementById('totalDispen'),
        totalSakit: document.getElementById('totalSakit'),
        totalIzin: document.getElementById('totalIzin'),
        totalAlpha: document.getElementById('totalAlpha'),
        totalPulangCepat: document.getElementById('totalPulangCepat'),
    };

    function warnaStatus(sesi) {
        if (['libur', 'izin'].includes(sesi)) return 'text-muted';
        if (['pulang', 'selesai'].includes(sesi)) return 'text-success';
        return 'text-danger';
    }

    function nonaktif(sesi) {
        return ['selesai', 'libur', 'izin'].includes(sesi);
    }

    async function muatStatus() {
        try {
            const res = await fetch(statusUrl, {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin'
            });
            if (!res.ok) return;

            const data = await res.json();
            if (!data.siswa) return;

            statusText.textContent = data.status_teks;
            statusText.className = 'fw-bold mb-0 mt-1 ' + warnaStatus(data.sesi);

            jadwalText.textContent = data.jadwal.libur
                ? (data.jadwal.keterangan || 'Hari Libur')
                : 'Jam presensi: ' + data.jadwal.jam_masuk + ' - ' + data.jadwal.jam_pulang;

            btnLabel.textContent = data.teks_tombol;
            btnPresensi.classList.toggle('disabled', nonaktif(data.sesi));
            btnPresensi.classList.toggle('pe-none', nonaktif(data.sesi));
            btnPresensi.classList.toggle('opacity-50', nonaktif(data.sesi));

            Object.entries(totals).forEach(function (entry) {
                const el = entry[1];
                if (el && data.ringkasan[entry[0]] !== undefined) {
                    el.textContent = data.ringkasan[entry[0]];
                }
            });

            if (izinBadge) {
                if (data.izin_pending > 0) {
                    izinBadge.textContent = data.izin_pending;
                    izinBadge.classList.remove('d-none');
                } else {
                    izinBadge.classList.add('d-none');
                }
            }

            if (data.sesi === 'selesai') {
                hentikan();
            }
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