@extends('layouts.walikelas')
@section('title', 'Dashboard Wali Kelas')
@section('content')
<div class="mb-4">
    <h3 class="fw-bold text-dark">Dashboard Wali Kelas</h3>
    <p class="text-muted small">Monitor kehadiran dan rekapitulasi harian siswa untuk kelas binaan: <span class="fw-bold text-primary">{{ $kelas }}</span></p>
    <div class="btn-group mt-2" role="group" aria-label="Periode dashboard">
        @foreach (['minggu' => 'Minggu Ini', 'bulan' => 'Bulan Ini', 'semester' => 'Semester Ini'] as $kunci => $labelOpsi)
            <a href="{{ route('walikelas.dashboard', ['periode' => $kunci]) }}" class="btn btn-sm {{ ($periodeAktif ?? 'bulan') === $kunci ? 'btn-primary' : 'btn-outline-primary' }} px-3">{{ $labelOpsi }}</a>
        @endforeach
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card card-stat p-3 bg-white">
            <small class="text-muted fw-bold">SISWA BINAAN</small>
            <h3 class="fw-bold text-dark mt-1" id="totalSiswa">{{ $totalSiswa }} <span class="fs-6 text-muted fw-normal">siswa</span></h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-stat p-3 bg-white">
            <small class="text-muted fw-bold">HADIR {{ strtoupper($labelPeriode ?? 'Bulan Ini') }}</small>
            <h3 class="fw-bold text-success mt-1" id="hadirHariIni">{{ $hadirHariIni }} <span class="fs-6 text-muted fw-normal">hadir</span></h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-stat p-3 bg-white">
            <small class="text-muted fw-bold">IZIN / SAKIT PENDING</small>
            <h3 class="fw-bold text-warning mt-1" id="izinPending">{{ $izinPending }} <span class="fs-6 text-muted fw-normal">pengajuan</span></h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-stat p-3 bg-white">
            <small class="text-muted fw-bold">ALPA {{ strtoupper($labelPeriode ?? 'Bulan Ini') }}</small>
            <h3 class="fw-bold text-danger mt-1" id="alpaHariIni">{{ $alpaHariIni }} <span class="fs-6 text-muted fw-normal">siswa</span></h3>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card card-stat p-3 bg-white">
            <small class="text-muted fw-bold">TERLAMBAT {{ strtoupper($labelPeriode ?? 'Bulan Ini') }}</small>
            <h3 class="fw-bold text-warning mt-1" id="terlambatHariIni">{{ $terlambatHariIni }} <span class="fs-6 text-muted fw-normal">siswa</span></h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-stat p-3 bg-white">
            <small class="text-muted fw-bold">DISPEN {{ strtoupper($labelPeriode ?? 'Bulan Ini') }}</small>
            <h3 class="fw-bold text-info mt-1" id="dispenHariIni">{{ $dispenHariIni }} <span class="fs-6 text-muted fw-normal">siswa</span></h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-stat p-3 bg-white">
            <small class="text-muted fw-bold">IZIN {{ strtoupper($labelPeriode ?? 'Bulan Ini') }}</small>
            <h3 class="fw-bold text-primary mt-1" id="izinHariIni">{{ $izinHariIni }} <span class="fs-6 text-muted fw-normal">siswa</span></h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-stat p-3 bg-white">
            <small class="text-muted fw-bold">SAKIT {{ strtoupper($labelPeriode ?? 'Bulan Ini') }}</small>
            <h3 class="fw-bold text-secondary mt-1" id="sakitHariIni">{{ $sakitHariIni }} <span class="fs-6 text-muted fw-normal">siswa</span></h3>
        </div>
    </div>
</div>

<div class="card card-stat p-4 bg-white mb-4">
    <h5 class="fw-bold mb-3">Tren Kehadiran — {{ $labelPeriode ?? 'Bulan Ini' }}</h5>
    <canvas id="grafikDashboard" height="120"></canvas>
</div>

<div class="card card-stat p-4 bg-white">
    <h5 class="fw-bold mb-3">Daftar Siswa Kelas Binaan</h5>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead class="table-light small text-muted">
                <tr>
                    <th>NAMA LENGKAP SISWA</th>
                    <th>NISN</th>
                    <th>JENIS KELAMIN</th>
                    <th>NO HP</th>
                    <th>KEHADIRAN BULAN INI</th>
                    <th class="text-end">AKSI</th>
                </tr>
            </thead>
            <tbody id="siswaTableBody">
                @forelse($siswas as $s)
                <tr>
                    <td><strong>{{ $s->nama_lengkap }}</strong></td>
                    <td>{{ $s->nisn }}</td>
                    <td>{{ $s->jenis_kelamin }}</td>
                    <td>{{ $s->no_hp }}</td>
                    <td><span class="badge bg-primary bg-opacity-15 text-primary px-2 py-1">{{ $s->persentase_kehadiran ?? '-' }}</span></td>
                    <td class="text-end"><a href="{{ route('walikelas.siswa.detail', $s->id) }}" class="btn btn-sm btn-outline-primary px-3">Detail</a></td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center text-muted py-3">Belum ada data siswa untuk kelas binaan ini. (Pastikan Operator sudah melakukan mapping wali kelas ke kelas yang sesuai, cth: X MIPA 1).</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    const statusUrl = @json(route('walikelas.status'));
    const periodeAktif = @json($periodeAktif ?? 'bulan');
    const grafikAwal = @json($grafik ?? []);
    let grafikChart = null;

    function gambarGrafik(rows) {
        const canvas = document.getElementById('grafikDashboard');
        if (!window.Chart || !canvas) return;

        const labels = (rows || []).map(function (r) { return r.label; });
        const seri = function (key) { return (rows || []).map(function (r) { return r[key] ?? 0; }); };

        if (grafikChart) {
            grafikChart.data.labels = labels;
            grafikChart.data.datasets[0].data = seri('hadir');
            grafikChart.data.datasets[1].data = seri('terlambat');
            grafikChart.data.datasets[2].data = seri('alpa');
            grafikChart.update();
            return;
        }

        grafikChart = new Chart(canvas, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    { label: 'Hadir', data: seri('hadir'), backgroundColor: '#198754' },
                    { label: 'Terlambat', data: seri('terlambat'), backgroundColor: '#ffc107' },
                    { label: 'Alpa', data: seri('alpa'), backgroundColor: '#dc3545' },
                ],
            },
            options: {
                responsive: true,
                scales: {
                    x: { stacked: true },
                    y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } },
                },
            },
        });
    }

    gambarGrafik(grafikAwal);
    const totalSiswaEl = document.getElementById('totalSiswa');
    const hadirHariIniEl = document.getElementById('hadirHariIni');
    const terlambatHariIniEl = document.getElementById('terlambatHariIni');
    const dispenHariIniEl = document.getElementById('dispenHariIni');
    const izinHariIniEl = document.getElementById('izinHariIni');
    const sakitHariIniEl = document.getElementById('sakitHariIni');
    const izinPendingEl = document.getElementById('izinPending');
    const alpaHariIniEl = document.getElementById('alpaHariIni');
    const siswaTableBody = document.getElementById('siswaTableBody');

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (char) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[char];
        });
    }

    function renderSiswaRow(s) {
        return '<tr><td><strong>' + escapeHtml(s.nama_lengkap) + '</strong></td><td>' + escapeHtml(s.nisn) + '</td><td>' + escapeHtml(s.jenis_kelamin) + '</td><td>' + escapeHtml(s.no_hp) + '</td><td><span class="badge bg-primary bg-opacity-15 text-primary px-2 py-1">' + escapeHtml(s.persentase ?? '-') + '</span></td><td class="text-end"><a href="' + s.detail_url + '" class="btn btn-sm btn-outline-primary px-3">Detail</a></td></tr>';
    }

    function renderSiswas(siswas) {
        if (!siswas || siswas.length === 0) {
            return '<tr><td colspan="6" class="text-center text-muted py-3">Belum ada data siswa untuk kelas binaan ini.</td></tr>';
        }

        return siswas.map(renderSiswaRow).join('');
    }

    async function muatStatus() {
        try {
            const res = await fetch(statusUrl + '?periode=' + encodeURIComponent(periodeAktif), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) return;

            const data = await res.json();

            if (totalSiswaEl) { totalSiswaEl.textContent = data.totalSiswa; }
            if (hadirHariIniEl) { hadirHariIniEl.textContent = data.hadirHariIni; }
            if (terlambatHariIniEl) { terlambatHariIniEl.textContent = data.terlambatHariIni; }
            if (dispenHariIniEl) { dispenHariIniEl.textContent = data.dispenHariIni; }
            if (izinHariIniEl) { izinHariIniEl.textContent = data.izinHariIni; }
            if (sakitHariIniEl) { sakitHariIniEl.textContent = data.sakitHariIni; }
            if (izinPendingEl) { izinPendingEl.textContent = data.izinPending; }
            if (alpaHariIniEl) { alpaHariIniEl.textContent = data.alpaHariIni; }
            if (siswaTableBody) { siswaTableBody.innerHTML = renderSiswas(data.siswas); }
            gambarGrafik(data.grafik);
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