@extends('layouts.gurumapel')
@section('title', 'Verifikasi Fisik KBM')
@section('content')
<div class="mb-4">
    <h3 class="fw-bold text-dark">Verifikasi Kehadiran Fisik KBM</h3>
    <p class="text-muted small">Validasi kehadiran fisik siswa secara langsung di dalam kelas saat jam mata pelajaran berlangsung.</p>
</div>

<!-- Filter Kelas -->
<div class="card card-stat p-3 bg-white mb-4">
    <form action="{{ route('gurumapel.kbm') }}" method="GET" class="row align-items-center">
        <div class="col-md-4">
            <label class="form-label small fw-semibold text-muted mb-1">Pilih Rombel Kelas Diampu:</label>
            <select name="kelas" class="form-select" onchange="this.form.submit()">
                @foreach($kelasDiampu as $k)
                    <option value="{{ $k }}" {{ $kelasPilihan == $k ? 'selected' : '' }}>{{ $k }}</option>
                @endforeach
            </select>
        </div>
    </form>
</div>

<div class="row g-2 mb-3">
    <div class="col-6 col-md">
        <div class="card card-stat p-2 bg-white text-center border">
            <small class="text-muted" style="font-size: 10px;">TEPAT WAKTU</small>
            <h5 class="fw-bold text-success mb-0" id="metrikTepatWaktu">{{ $metrik['tepatWaktu'] }}</h5>
        </div>
    </div>
    <div class="col-6 col-md">
        <div class="card card-stat p-2 bg-white text-center border">
            <small class="text-muted" style="font-size: 10px;">TERLAMBAT</small>
            <h5 class="fw-bold text-warning mb-0" id="metrikTerlambat">{{ $metrik['terlambat'] }}</h5>
        </div>
    </div>
    <div class="col-6 col-md">
        <div class="card card-stat p-2 bg-white text-center border">
            <small class="text-muted" style="font-size: 10px;">SAKIT</small>
            <h5 class="fw-bold text-info mb-0" id="metrikSakit">{{ $metrik['sakit'] }}</h5>
        </div>
    </div>
    <div class="col-6 col-md">
        <div class="card card-stat p-2 bg-white text-center border">
            <small class="text-muted" style="font-size: 10px;">IZIN</small>
            <h5 class="fw-bold text-primary mb-0" id="metrikIzin">{{ $metrik['izin'] }}</h5>
        </div>
    </div>
    <div class="col-6 col-md">
        <div class="card card-stat p-2 bg-white text-center border">
            <small class="text-muted" style="font-size: 10px;">BELUM ABSEN</small>
            <h5 class="fw-bold text-danger mb-0" id="metrikBelumAbsen">{{ $metrik['belumAbsen'] }}</h5>
        </div>
    </div>
</div>

<div class="card card-stat p-4 bg-white">
    <h5 class="fw-bold mb-3">Daftar Siswa Kelas: <span class="text-primary">{{ $kelasPilihan ?? 'Tidak ada' }}</span></h5>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead class="table-light small text-muted">
                <tr>
                    <th>NAMA SISWA</th>
                    <th>NISN</th>
                    <th>STATUS PRESENSI GPS</th>
                    <th>STATUS FISIK KBM (VALIDASI GURU)</th>
                </tr>
            </thead>
            <tbody id="verifikasiTableBody">
                @forelse($siswas as $s)
                @php
                    $presensiGPS = $s->presensis->first();
                    $rekapFisik = $s->rekapKbms->first();
                    $gpsHadir = \App\Models\Presensi::sudahPresensiMasuk($presensiGPS);
                    $fisikHadir = $rekapFisik !== null && in_array($rekapFisik->status_fisik, ['hadir', 'hadir_manual'], true);
                    $mismatch = ($presensiGPS !== null || $rekapFisik !== null) && $gpsHadir !== $fisikHadir;
                @endphp
                <tr data-siswa-id="{{ $s->id }}" @class(['table-warning' => $mismatch])>
                    <td><strong>{{ $s->nama_lengkap }}</strong></td>
                    <td>{{ $s->nisn }}</td>
                    <td data-gps-cell>
                        @if($presensiGPS)
                            <span class="badge {{ $presensiGPS->badgeClass() }} px-2 py-1">GPS: {{ $presensiGPS->labelStatus() }}</span>
                        @else
                            <span class="badge bg-secondary px-2 py-1">Belum Absen GPS</span>
                        @endif
                    </td>
                    <td>
                        <form action="{{ route('gurumapel.kbm.store') }}" method="POST" class="d-flex gap-2 align-items-center">
                            @csrf
                            <input type="hidden" name="siswa_id" value="{{ $s->id }}">
                            <input type="hidden" name="kelas" value="{{ $kelasPilihan }}">
                            
                            <button type="submit" name="status_fisik" value="hadir" class="btn btn-sm px-2 {{ optional($rekapFisik)->status_fisik == 'hadir' ? 'btn-success' : 'btn-outline-secondary' }}">Di Kelas</button>
                            <button type="submit" name="status_fisik" value="bolos" class="btn btn-sm px-2 {{ optional($rekapFisik)->status_fisik == 'bolos' ? 'btn-danger' : 'btn-outline-secondary' }}">Bolos</button>
                            <button type="submit" name="status_fisik" value="hadir_manual" class="btn btn-sm px-2 {{ optional($rekapFisik)->status_fisik == 'hadir_manual' ? 'btn-warning text-dark' : 'btn-outline-secondary' }}">Hadir Manual</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="text-center text-muted py-3">Tidak ada data siswa pada kelas ini.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    const statusUrl = @json(route('gurumapel.status'));
    const storeUrl = @json(route('gurumapel.kbm.store'));
    const csrfToken = @json(csrf_token());
    const kelasPilihan = @json($kelasPilihan);
    const verifikasiTableBody = document.getElementById('verifikasiTableBody');

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (char) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[char];
        });
    }

    function renderGpsCell(s) {
        if (!s.presensi_status) {
            return '<span class="badge bg-secondary px-2 py-1">Belum Absen GPS</span>';
        }

        return '<span class="badge ' + escapeHtml(s.presensi_badge ?? 'bg-secondary') + ' px-2 py-1">GPS: ' + escapeHtml(s.presensi_label ?? s.presensi_status) + '</span>';
    }

    function aksiClass(value, current, activeClass) {
        return value === current ? activeClass : 'btn-outline-secondary';
    }

    function renderVerifikasiRow(s) {
        return '<tr data-siswa-id="' + s.id + '"' + (s.mismatch ? ' class="table-warning"' : '') + '>' +
            '<td><strong>' + escapeHtml(s.nama_lengkap) + '</strong></td>' +
            '<td>' + escapeHtml(s.nisn) + '</td>' +
            '<td data-gps-cell>' + renderGpsCell(s) + '</td>' +
            '<td><form action="' + storeUrl + '" method="POST" class="d-flex gap-2 align-items-center">' +
            '<input type="hidden" name="_token" value="' + csrfToken + '">' +
            '<input type="hidden" name="siswa_id" value="' + s.id + '">' +
            '<input type="hidden" name="kelas" value="' + escapeHtml(kelasPilihan ?? '') + '">' +
            '<button type="submit" name="status_fisik" value="hadir" class="btn btn-sm px-2 ' + aksiClass('hadir', s.status_fisik, 'btn-success') + '">Di Kelas</button>' +
            '<button type="submit" name="status_fisik" value="bolos" class="btn btn-sm px-2 ' + aksiClass('bolos', s.status_fisik, 'btn-danger') + '">Bolos</button>' +
            '<button type="submit" name="status_fisik" value="hadir_manual" class="btn btn-sm px-2 ' + aksiClass('hadir_manual', s.status_fisik, 'btn-warning text-dark') + '">Hadir Manual</button>' +
            '</form></td>' +
            '</tr>';
    }

    function renderVerifikasiRows(siswas) {
        if (!siswas || siswas.length === 0) {
            return '<tr><td colspan="4" class="text-center text-muted py-3">Tidak ada data siswa pada kelas ini.</td></tr>';
        }

        return siswas.map(renderVerifikasiRow).join('');
    }

    async function muatStatus() {
        if (verifikasiTableBody && document.activeElement && verifikasiTableBody.contains(document.activeElement)) {
            return;
        }

        try {
            const url = kelasPilihan ? statusUrl + '?kelas=' + encodeURIComponent(kelasPilihan) : statusUrl;
            const res = await fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) return;

            const data = await res.json();

            if (verifikasiTableBody) { verifikasiTableBody.innerHTML = renderVerifikasiRows(data.siswas); }

            const metrikEls = {
                metrikTepatWaktu: data.metrik?.tepatWaktu,
                metrikTerlambat: data.metrik?.terlambat,
                metrikSakit: data.metrik?.sakit,
                metrikIzin: data.metrik?.izin,
                metrikBelumAbsen: data.metrik?.belumAbsen,
            };

            Object.entries(metrikEls).forEach(function ([id, value]) {
                const el = document.getElementById(id);
                if (el && value !== undefined) { el.textContent = value; }
            });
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