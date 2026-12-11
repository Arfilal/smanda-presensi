@extends('layouts.siswa')
@section('title', 'Form Presensi Siswa')
@section('content')
<div class="card card-custom p-3 bg-white mb-3">
    <h6 class="fw-bold mb-1 text-dark" style="font-size: 14px;">FORM PRESENSI MANDIRI</h6>
    <small class="text-muted" style="font-size: 11px;">{{ $siswa->nama_lengkap ?? '-' }} | {{ $siswa->kelas ?? '-' }}</small>
    <small class="text-muted d-block mt-1" style="font-size: 11px;">
        @if($jadwalPresensi['libur'])
            {{ $teksStatusPresensi }}
        @else
            Sesi {{ strtoupper($sesiPresensi) }} | Jam presensi: {{ $jadwalPresensi['jam_masuk'] }} - {{ $jadwalPresensi['jam_pulang'] }}
        @endif
    </small>
</div>

<!-- Informasi Waktu Server Real-Time -->
<div class="card card-custom p-3 bg-white mb-3 text-center">
    <small class="text-muted fw-bold" style="font-size: 10px;">WAKTU SERVER (WIB)</small>
    <h4 class="fw-bold text-primary mt-1 mb-0" id="liveClock">--:--:--</h4>
    <small class="text-muted" style="font-size: 10px;" id="liveDate">-</small>
</div>

@if(! in_array($sesiPresensi, ['masuk', 'pulang'], true))
    <div class="alert alert-secondary small py-3 text-center" role="alert">
        <i class="fa-solid fa-circle-info me-1"></i>
        {{ $teksStatusPresensi }}. Form presensi tidak tersedia saat ini.
    </div>
    <div class="text-center mt-3">
        <a href="{{ route('siswa.dashboard') }}" class="text-muted small text-decoration-none">Kembali ke Halaman Utama</a>
    </div>
@else
<!-- 1. Verifikasi Geofencing -->
<div class="card card-custom p-3 bg-white mb-3 text-center">
    <small class="text-muted fw-bold" style="font-size: 10px;">1. VERIFIKASI GEOFENCING RADIUS</small>
    <div class="p-2 bg-light rounded-3 my-2 text-primary small fw-semibold" id="gpsPanel">
        <i class="fa-solid fa-location-crosshairs fa-spin me-1"></i> <span id="gpsStatus">Mencari Lokasi GPS...</span>
    </div>
    <small class="text-muted" style="font-size: 10px;" id="gpsDistance">Radius maksimal: {{ config('presensi.radius_meter') }} m dari titik sekolah.</small>
</div>

<!-- 2. Ambil Swafoto Wajah (Kamera Depan) -->
<div class="card card-custom p-3 bg-white mb-3 text-center">
    <small class="text-muted fw-bold mb-2 d-block" style="font-size: 10px;">2. AMBIL SWAFOTO WAJAH (SELFIE)</small>

    <div class="position-relative mx-auto overflow-hidden bg-dark shadow-sm" style="width: min(300px, 100%); aspect-ratio: 1 / 1; border-radius: 50%;">
        <video id="video" width="100%" height="100%" autoplay playsinline style="object-fit: cover;"></video>
        <canvas id="canvas" style="display:none;"></canvas>
    </div>

    <button type="button" id="snap" class="btn btn-sm btn-dark mt-2 rounded-pill px-4" style="font-size: 11px;">
        <i class="fa-solid fa-camera"></i> Ambil Foto
    </button>
    <div id="previewContainer" class="mt-2" style="display:none;">
        <span class="text-success small fw-bold"><i class="fa-solid fa-circle-check"></i> Foto Selfie Berhasil Diambil</span>
    </div>
</div>

<form action="{{ route('siswa.presensi.store') }}" method="POST" id="formPresensi">
    @csrf
    <input type="hidden" name="lokasi_lat" id="lokasi_lat">
    <input type="hidden" name="lokasi_long" id="lokasi_long">
    <input type="hidden" name="image" id="imageInput">
    <input type="hidden" name="device_time" id="deviceTimeInput">
    <input type="hidden" name="tipe" value="{{ $sesiPresensi }}">

    <div class="mb-3">
        <label class="form-label small fw-semibold">Sesi Presensi:</label>
        <input type="text" class="form-control form-control-sm" value="{{ $sesiPresensi === 'pulang' ? 'Presensi Pulang (Check-Out)' : 'Presensi Masuk (Check-In)' }}" readonly>
    </div>

    <div class="alert alert-warning small py-2 d-none" id="formNotice" role="alert"></div>

    <button type="submit" class="btn btn-primary w-100 fw-semibold py-2 rounded-pill shadow-sm" style="background-color: #1b3167; font-size: 13px;" id="btnKirim" disabled>
        {{ $sesiPresensi === 'pulang' ? 'Kirim Presensi Pulang' : 'Kirim Data Absensi' }}
    </button>
</form>

<div class="text-center mt-3">
    <a href="{{ route('siswa.dashboard') }}" class="text-muted small text-decoration-none">Kembali ke Halaman Utama</a>
</div>

<script>
(function () {
    const konfigurasi = {
        latSekolah: @json((float) config('presensi.sekolah_lat')),
        longSekolah: @json((float) config('presensi.sekolah_long')),
        radius: @json((int) config('presensi.radius_meter')),
        jamMasuk: @json($jadwalPresensi['jam_masuk']),
        jamPulang: @json($jadwalPresensi['jam_pulang']),
        statusUrl: @json(route('siswa.status')),
    };

    let offsetServer = 0;
    let dalamRadius = false;
    let fotoSiap = false;

    const liveClock = document.getElementById('liveClock');
    const liveDate = document.getElementById('liveDate');
    const gpsStatus = document.getElementById('gpsStatus');
    const gpsPanel = document.getElementById('gpsPanel');
    const gpsDistance = document.getElementById('gpsDistance');
    const btnKirim = document.getElementById('btnKirim');
    const formNotice = document.getElementById('formNotice');
    const latInput = document.getElementById('lokasi_lat');
    const longInput = document.getElementById('lokasi_long');
    const deviceTimeInput = document.getElementById('deviceTimeInput');

    function waktuServer() {
        return new Date(Date.now() + offsetServer);
    }

    function menitSekarang() {
        const teks = new Intl.DateTimeFormat('en-GB', {
            timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit', hour12: false
        }).format(waktuServer());
        const bagian = teks.split(':');
        return parseInt(bagian[0], 10) * 60 + parseInt(bagian[1], 10);
    }

    function menitDariJam(jam) {
        const bagian = jam.split(':');
        return parseInt(bagian[0], 10) * 60 + parseInt(bagian[1], 10);
    }

    function dalamJendela() {
        const sekarang = menitSekarang();
        return sekarang >= menitDariJam(konfigurasi.jamMasuk) && sekarang <= menitDariJam(konfigurasi.jamPulang);
    }

    function perbaruiTombol() {
        const siap = dalamRadius && fotoSiap && dalamJendela();
        btnKirim.disabled = !siap;

        let pesan = '';
        if (!dalamJendela()) {
            pesan = 'Presensi hanya tersedia pukul ' + konfigurasi.jamMasuk + ' - ' + konfigurasi.jamPulang + ' WIB.';
        } else if (!dalamRadius) {
            pesan = 'Anda berada di luar radius sekolah. Dekatkan diri ke titik sekolah.';
        } else if (!fotoSiap) {
            pesan = 'Ambil swafoto terlebih dahulu sebelum mengirim presensi.';
        }

        if (pesan === '') {
            formNotice.classList.add('d-none');
        } else {
            formNotice.textContent = pesan;
            formNotice.classList.remove('d-none');
        }
    }

    function perbaruiJam() {
        liveClock.textContent = new Intl.DateTimeFormat('en-GB', {
            timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false
        }).format(waktuServer());
        liveDate.textContent = new Intl.DateTimeFormat('id-ID', {
            timeZone: 'Asia/Jakarta', weekday: 'long', day: 'numeric', month: 'long', year: 'numeric'
        }).format(waktuServer());
        deviceTimeInput.value = new Intl.DateTimeFormat('en-GB', {
            timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false
        }).format(waktuServer());
        perbaruiTombol();
    }

    function jarakMeter(lat1, long1, lat2, long2) {
        const bumi = 6371000;
        const dLat = (lat2 - lat1) * Math.PI / 180;
        const dLong = (long2 - long1) * Math.PI / 180;
        const a = Math.sin(dLat / 2) ** 2
            + Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) * Math.sin(dLong / 2) ** 2;
        return bumi * (2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));
    }

    async function sinkronJam() {
        try {
            const res = await fetch(konfigurasi.statusUrl, {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin'
            });
            if (!res.ok) return;
            const data = await res.json();
            if (data.server_time) {
                offsetServer = new Date(data.server_time).getTime() - Date.now();
            }
        } catch (e) {
            return;
        }
    }

    sinkronJam().finally(function () {
        perbaruiJam();
        setInterval(perbaruiJam, 1000);
    });

    const video = document.getElementById('video');
    navigator.mediaDevices.getUserMedia({ video: { facingMode: "user" }, audio: false })
        .then(function (stream) { video.srcObject = stream; })
        .catch(function () { alert("Kamera depan tidak dapat diakses."); });

    document.getElementById('snap').addEventListener('click', function () {
        const canvas = document.getElementById('canvas');
        canvas.width = video.videoWidth || 300;
        canvas.height = video.videoHeight || 220;
        const ctx = canvas.getContext('2d');
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

        document.getElementById('imageInput').value = canvas.toDataURL('image/png');
        document.getElementById('previewContainer').style.display = 'block';
        fotoSiap = true;
        perbaruiTombol();
    });

    if (navigator.geolocation) {
        navigator.geolocation.watchPosition(function (pos) {
            const lat = pos.coords.latitude;
            const long = pos.coords.longitude;
            latInput.value = lat;
            longInput.value = long;

            const jarak = jarakMeter(lat, long, konfigurasi.latSekolah, konfigurasi.longSekolah);
            dalamRadius = jarak <= konfigurasi.radius;

            gpsDistance.textContent = 'Jarak Anda: ' + Math.round(jarak) + ' m dari titik sekolah (radius ' + konfigurasi.radius + ' m).';

            if (dalamRadius) {
                gpsStatus.textContent = 'ANDA BERADA DI DALAM RADIUS';
                gpsPanel.className = 'p-2 rounded-3 my-2 small fw-semibold bg-success text-white';
            } else {
                gpsStatus.textContent = 'ANDA DI LUAR RADIUS SEKOLAH';
                gpsPanel.className = 'p-2 rounded-3 my-2 small fw-semibold bg-danger text-white';
            }

            perbaruiTombol();
        }, function () {
            gpsStatus.textContent = 'Gagal mendeteksi GPS. Izinkan akses lokasi.';
            dalamRadius = false;
            perbaruiTombol();
        }, { enableHighAccuracy: true, maximumAge: 5000, timeout: 15000 });
    } else {
        gpsStatus.textContent = 'Perangkat tidak mendukung GPS.';
    }
})();
</script>
@endif
@endsection
