@extends('layouts.kesiswaan')
@section('title', 'Dashboard Kesiswaan')
@section('content')
<div class="mb-4">
    <h3 class="fw-bold text-dark">Dashboard Kesiswaan</h3>
    <p class="text-muted small">Monitor kehadiran harian siswa dan validasi pengajuan dispensasi sekolah secara terpusat.</p>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card card-stat p-3 bg-white">
            <small class="text-muted fw-bold">TOTAL SISWA</small>
            <h3 class="fw-bold text-dark mt-1" id="totalSiswa">{{ $totalSiswa }} <span class="fs-6 text-muted fw-normal">siswa</span></h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-stat p-3 bg-white">
            <small class="text-muted fw-bold">HADIR HARI INI</small>
            <h3 class="fw-bold text-success mt-1" id="totalHadirHariIni">{{ $totalHadirHariIni }} <span class="fs-6 text-muted fw-normal">hadir</span></h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-stat p-3 bg-white">
            <small class="text-muted fw-bold">DISPEN PENDING</small>
            <h3 class="fw-bold text-warning mt-1" id="totalDispenPending">{{ $totalDispenPending }} <span class="fs-6 text-muted fw-normal">pengajuan</span></h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-stat p-3 bg-white">
            <small class="text-muted fw-bold">STATUS ALPA</small>
            <h3 class="fw-bold text-danger mt-1" id="totalAlpha">{{ $totalAlpha }} <span class="fs-6 text-muted fw-normal">siswa</span></h3>
        </div>
    </div>
</div>

<div class="card card-stat p-4 bg-white">
    <h5 class="fw-bold mb-3">Antrean Pengajuan Dispensasi Terbaru</h5>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead class="table-light small text-muted">
                <tr>
                    <th>NAMA SISWA</th>
                    <th>KELAS</th>
                    <th>TANGGAL KEGIATAN</th>
                    <th>ALASAN / KEGIATAN</th>
                    <th>STATUS</th>
                </tr>
            </thead>
            <tbody id="recentDispenTableBody">
                @forelse($recentDispen as $d)
                <tr>
                    <td><strong>{{ $d->siswa->nama_lengkap ?? '-' }}</strong></td>
                    <td><span class="badge bg-secondary bg-opacity-15 text-dark">{{ $d->siswa->kelas ?? '-' }}</span></td>
                    <td>{{ $d->tgl_mulai }} s/d {{ $d->tgl_selesai }}</td>
                    <td>{{ $d->alasan }}</td>
                    <td>
                        @if($d->status_approval == 'Pending')
                            <span class="badge bg-warning text-dark px-2 py-1">Pending</span>
                        @elseif($d->status_approval == 'Disetujui')
                            <span class="badge bg-success px-2 py-1">Disetujui</span>
                        @else
                            <span class="badge bg-danger px-2 py-1">Ditolak</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center text-muted py-3">Belum ada pengajuan dispensasi.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    const statusUrl = @json(route('kesiswaan.status'));
    const totalSiswaEl = document.getElementById('totalSiswa');
    const totalHadirHariIniEl = document.getElementById('totalHadirHariIni');
    const totalDispenPendingEl = document.getElementById('totalDispenPending');
    const totalAlphaEl = document.getElementById('totalAlpha');
    const recentDispenTableBody = document.getElementById('recentDispenTableBody');

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (char) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[char];
        });
    }

    function renderStatusBadge(status) {
        if (status === 'Pending') {
            return '<span class="badge bg-warning text-dark px-2 py-1">Pending</span>';
        }
        if (status === 'Disetujui') {
            return '<span class="badge bg-success px-2 py-1">Disetujui</span>';
        }

        return '<span class="badge bg-danger px-2 py-1">Ditolak</span>';
    }

    function renderRecentDispenRow(d) {
        return '<tr>' +
            '<td><strong>' + escapeHtml(d.siswa?.nama_lengkap ?? '-') + '</strong></td>' +
            '<td><span class="badge bg-secondary bg-opacity-15 text-dark">' + escapeHtml(d.siswa?.kelas ?? '-') + '</span></td>' +
            '<td>' + escapeHtml(d.tgl_mulai) + ' s/d ' + escapeHtml(d.tgl_selesai) + '</td>' +
            '<td>' + escapeHtml(d.alasan) + '</td>' +
            '<td>' + renderStatusBadge(d.status_approval) + '</td>' +
            '</tr>';
    }

    function renderRecentDispenRows(recentDispen) {
        if (!recentDispen || recentDispen.length === 0) {
            return '<tr><td colspan="5" class="text-center text-muted py-3">Belum ada pengajuan dispensasi.</td></tr>';
        }

        return recentDispen.map(renderRecentDispenRow).join('');
    }

    async function muatStatus() {
        try {
            const res = await fetch(statusUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) return;

            const data = await res.json();

            if (totalSiswaEl) { totalSiswaEl.textContent = data.totalSiswa; }
            if (totalHadirHariIniEl) { totalHadirHariIniEl.textContent = data.totalHadirHariIni; }
            if (totalDispenPendingEl) { totalDispenPendingEl.textContent = data.totalDispenPending; }
            if (totalAlphaEl) { totalAlphaEl.textContent = data.totalAlpha; }
            if (recentDispenTableBody) { recentDispenTableBody.innerHTML = renderRecentDispenRows(data.recentDispen); }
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