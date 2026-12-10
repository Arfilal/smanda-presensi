@extends('layouts.walikelas')
@section('title', 'Dashboard Wali Kelas')
@section('content')
<div class="mb-4">
    <h3 class="fw-bold text-dark">Dashboard Wali Kelas</h3>
    <p class="text-muted small">Monitor kehadiran dan rekapitulasi harian siswa untuk kelas binaan: <span class="fw-bold text-primary">{{ $kelas }}</span></p>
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
            <small class="text-muted fw-bold">HADIR HARI INI</small>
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
            <small class="text-muted fw-bold">STATUS ALPA</small>
            <h3 class="fw-bold text-danger mt-1" id="alpaHariIni">{{ $alpaHariIni }} <span class="fs-6 text-muted fw-normal">siswa</span></h3>
        </div>
    </div>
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
                </tr>
            </thead>
            <tbody id="siswaTableBody">
                @forelse($siswas as $s)
                <tr>
                    <td><strong>{{ $s->nama_lengkap }}</strong></td>
                    <td>{{ $s->nisn }}</td>
                    <td>{{ $s->jenis_kelamin }}</td>
                    <td>{{ $s->no_hp }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="text-center text-muted py-3">Belum ada data siswa untuk kelas binaan ini. (Pastikan Operator sudah melakukan mapping wali kelas ke kelas yang sesuai, cth: X MIPA 1).</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    const statusUrl = @json(route('walikelas.status'));
    const totalSiswaEl = document.getElementById('totalSiswa');
    const hadirHariIniEl = document.getElementById('hadirHariIni');
    const izinPendingEl = document.getElementById('izinPending');
    const alpaHariIniEl = document.getElementById('alpaHariIni');
    const siswaTableBody = document.getElementById('siswaTableBody');

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (char) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[char];
        });
    }

    function renderSiswaRow(s) {
        return '<tr><td><strong>' + escapeHtml(s.nama_lengkap) + '</strong></td><td>' + escapeHtml(s.nisn) + '</td><td>' + escapeHtml(s.jenis_kelamin) + '</td><td>' + escapeHtml(s.no_hp) + '</td></tr>';
    }

    function renderSiswas(siswas) {
        if (!siswas || siswas.length === 0) {
            return '<tr><td colspan="4" class="text-center text-muted py-3">Belum ada data siswa untuk kelas binaan ini.</td></tr>';
        }

        return siswas.map(renderSiswaRow).join('');
    }

    async function muatStatus() {
        try {
            const res = await fetch(statusUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) return;

            const data = await res.json();

            if (totalSiswaEl) { totalSiswaEl.textContent = data.totalSiswa; }
            if (hadirHariIniEl) { hadirHariIniEl.textContent = data.hadirHariIni; }
            if (izinPendingEl) { izinPendingEl.textContent = data.izinPending; }
            if (alpaHariIniEl) { alpaHariIniEl.textContent = data.alpaHariIni; }
            if (siswaTableBody) { siswaTableBody.innerHTML = renderSiswas(data.siswas); }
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