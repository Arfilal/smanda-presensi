@extends('layouts.kesiswaan')
@section('title', 'Monitoring & Rekapitulasi Presensi')
@section('content')
<div class="mb-4">
    <h3 class="fw-bold text-dark">Monitoring & Rekapitulasi Presensi</h3>
    <p class="text-muted small">Pantau log riwayat kehadiran, waktu masuk/pulang, serta koordinat GPS siswa secara real-time.</p>
</div>

<div class="card card-stat p-4 bg-white">
    <h5 class="fw-bold mb-3">Log Kehadiran Siswa Terkini</h5>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead class="table-light small text-muted">
                <tr>
                    <th>NAMA SISWA</th>
                    <th>KELAS</th>
                    <th>TANGGAL PRESENSI</th>
                    <th>JAM MASUK</th>
                    <th>JAM PULANG</th>
                    <th>STATUS KEHADIRAN</th>
                </tr>
            </thead>
            <tbody id="monitoringTableBody">
                @forelse($presensis as $pr)
                <tr>
                    <td><strong>{{ $pr->siswa->nama_lengkap ?? '-' }}</strong></td>
                    <td><span class="badge bg-secondary bg-opacity-15 text-dark px-2 py-1">{{ $pr->siswa->kelas ?? '-' }}</span></td>
                    <td>{{ $pr->tgl_presensi }}</td>
                    <td>{{ $pr->jam_masuk ?? '-' }}</td>
                    <td>{{ $pr->jam_pulang ?? '-' }}</td>
                    <td>
                        @if($pr->status == 'hadir')
                            <span class="badge bg-success px-2 py-1">Hadir</span>
                        @elseif($pr->status == 'terlambat')
                            <span class="badge bg-warning text-dark px-2 py-1">Terlambat</span>
                        @elseif($pr->status == 'pulang_cepat')
                            <span class="badge bg-secondary px-2 py-1">Pulang Cepat</span>
                        @else
                            <span class="badge bg-danger px-2 py-1">{{ ucfirst($pr->status) }}</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center text-muted py-3">Belum ada riwayat data presensi siswa tercatat.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    const statusUrl = @json(route('kesiswaan.status'));
    const monitoringTableBody = document.getElementById('monitoringTableBody');

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (char) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[char];
        });
    }

    function renderStatusCell(pr) {
        if (pr.status === 'hadir') {
            return '<span class="badge bg-success px-2 py-1">Hadir</span>';
        }
        if (pr.status === 'terlambat') {
            return '<span class="badge bg-warning text-dark px-2 py-1">Terlambat</span>';
        }
        if (pr.status === 'pulang_cepat') {
            return '<span class="badge bg-secondary px-2 py-1">Pulang Cepat</span>';
        }

        return '<span class="badge bg-danger px-2 py-1">' + escapeHtml(pr.status.charAt(0).toUpperCase() + pr.status.slice(1)) + '</span>';
    }

    function renderMonitoringRow(pr) {
        return '<tr>' +
            '<td><strong>' + escapeHtml(pr.siswa?.nama_lengkap ?? '-') + '</strong></td>' +
            '<td><span class="badge bg-secondary bg-opacity-15 text-dark">' + escapeHtml(pr.siswa?.kelas ?? '-') + '</span></td>' +
            '<td>' + escapeHtml(pr.tgl_presensi) + '</td>' +
            '<td>' + escapeHtml(pr.jam_masuk ?? '-') + '</td>' +
            '<td>' + escapeHtml(pr.jam_pulang ?? '-') + '</td>' +
            '<td>' + renderStatusCell(pr) + '</td>' +
            '</tr>';
    }

    function renderMonitoringRows(monitoring) {
        if (!monitoring || monitoring.length === 0) {
            return '<tr><td colspan="6" class="text-center text-muted py-3">Belum ada riwayat data presensi siswa tercatat.</td></tr>';
        }

        return monitoring.map(renderMonitoringRow).join('');
    }

    async function muatStatus() {
        try {
            const res = await fetch(statusUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) return;

            const data = await res.json();

            if (monitoringTableBody) { monitoringTableBody.innerHTML = renderMonitoringRows(data.monitoring); }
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