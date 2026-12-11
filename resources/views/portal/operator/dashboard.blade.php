@extends('layouts.operator')
@section('title', 'Dashboard Operator')
@section('content')
<div class="mb-4">
    <h3 class="fw-bold text-dark">Dashboard Operator</h3>
    <p class="text-muted small">Manajemen basis data inti, hak akses pengguna, dan kontrol pemetaan wali kelas serta guru mapel.</p>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card card-stat p-3 bg-white">
            <small class="text-muted fw-bold">TOTAL ACCOUNTS</small>
            <h3 class="fw-bold text-dark mt-1" id="totalUsers">{{ $totalUsers }} <span class="fs-6 text-muted fw-normal">row</span></h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-stat p-3 bg-white">
            <small class="text-muted fw-bold">SISWA TERDAFTAR (AKTIF)</small>
            <h3 class="fw-bold text-dark mt-1" id="totalSiswa">{{ $totalSiswa }} <span class="fs-6 text-muted fw-normal">siswa</span></h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-stat p-3 bg-white">
            <small class="text-muted fw-bold">TENAGA PENDIDIK</small>
            <h3 class="fw-bold text-dark mt-1" id="totalGuruMapel">{{ $totalGuruMapel }} <span class="fs-6 text-muted fw-normal">user</span></h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-stat p-3 bg-white">
            <small class="text-muted fw-bold">TOTAL ROMBEL</small>
            <h3 class="fw-bold text-dark mt-1" id="totalRombel">{{ $totalRombel }} <span class="fs-6 text-muted fw-normal">grup</span></h3>
        </div>
    </div>
</div>

<div class="card card-stat p-4 bg-white">
    <h5 class="fw-bold mb-3">Log Aktivitas Pemetaan Terpadu</h5>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead class="table-light small text-muted">
                <tr>
                    <th>NAMA PENDIDIK / AKUN</th>
                    <th>ID USER</th>
                    <th>KELAS DITUJU</th>
                    <th>STATUS SISTEM</th>
                </tr>
            </thead>
            <tbody id="operatorLogsTableBody">
                @forelse($logs as $log)
                <tr>
                    <td><strong>{{ $log->user->name ?? '-' }}</strong></td>
                    <td>#{{ $log->user_id }}</td>
                    <td><span class="badge bg-primary text-white px-2 py-1">{{ $log->nama_kelas }}</span></td>
                    <td>
                        @if($log->user && $log->user->role === 'guru_mapel')
                            <span class="badge bg-success text-white">Aktif Mengajar</span>
                        @else
                            <span class="badge bg-danger text-white">Tidak Aktif</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="text-center text-muted py-3">Belum ada aktivitas pemetaan.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    const statusUrl = @json(route('operator.status'));
    const totalUsersEl = document.getElementById('totalUsers');
    const totalSiswaEl = document.getElementById('totalSiswa');
    const totalGuruMapelEl = document.getElementById('totalGuruMapel');
    const totalRombelEl = document.getElementById('totalRombel');
    const operatorLogsTableBody = document.getElementById('operatorLogsTableBody');

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (char) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[char];
        });
    }

    function renderLogRow(log) {
        return '<tr>' +
            '<td><strong>' + escapeHtml(log.user_name) + '</strong></td>' +
            '<td>#' + escapeHtml(log.user_id) + '</td>' +
            '<td><span class="badge bg-primary text-white px-2 py-1">' + escapeHtml(log.nama_kelas) + '</span></td>' +
            '<td>' + (log.aktif
                ? '<span class="badge bg-success text-white">Aktif Mengajar</span>'
                : '<span class="badge bg-danger text-white">Tidak Aktif</span>') + '</td>' +
            '</tr>';
    }

    function renderLogRows(logs) {
        if (!logs || logs.length === 0) {
            return '<tr><td colspan="4" class="text-center text-muted py-3">Belum ada aktivitas pemetaan.</td></tr>';
        }

        return logs.map(renderLogRow).join('');
    }

    async function muatStatus() {
        try {
            const res = await fetch(statusUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) return;

            const data = await res.json();

            if (totalUsersEl) { totalUsersEl.textContent = data.totalUsers; }
            if (totalSiswaEl) { totalSiswaEl.textContent = data.totalSiswa; }
            if (totalGuruMapelEl) { totalGuruMapelEl.textContent = data.totalGuruMapel; }
            if (totalRombelEl) { totalRombelEl.textContent = data.totalRombel; }
            if (operatorLogsTableBody) { operatorLogsTableBody.innerHTML = renderLogRows(data.logs); }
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