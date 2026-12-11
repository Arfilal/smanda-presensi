@extends('layouts.operator')
@section('title', 'Manajemen Jadwal Khusus')
@section('content')
<div class="mb-4">
    <h3 class="fw-bold text-dark">Manajemen Jadwal Khusus</h3>
    <p class="text-muted small">Atur jadwal presensi darurat atau kegiatan khusus secara fleksibel.</p>
</div>

<div class="card card-stat p-4 bg-white mb-4">
    <h5 class="fw-bold mb-3">Tambah Jadwal Khusus</h5>
    <form action="{{ route('operator.jadwal.store') }}" method="POST" class="row g-3">
        @csrf
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Tanggal</label>
            <input type="date" name="tanggal" class="form-control" required>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Jam Masuk</label>
            <input type="time" name="jam_masuk" class="form-control" required>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Jam Pulang</label>
            <input type="time" name="jam_pulang" class="form-control" required>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Keterangan</label>
            <input type="text" name="keterangan" class="form-control" placeholder="Cth: Upacara / Rapat Guru">
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <button type="submit" class="btn btn-success w-100 fw-semibold text-white">Simpan Jadwal</button>
        </div>
    </form>
</div>

<div class="card card-stat p-4 bg-white">
    <h5 class="fw-bold mb-3">Daftar Jadwal Khusus (Real-Time)</h5>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead class="table-light small text-muted">
                <tr>
                    <th>TANGGAL</th>
                    <th>JAM MASUK</th>
                    <th>JAM PULANG</th>
                    <th>KETERANGAN</th>
                </tr>
            </thead>
            <tbody id="jadwalTableBody">
                @forelse($jadwals as $j)
                <tr>
                    <td><strong>{{ $j->tanggal }}</strong></td>
                    <td>{{ $j->jam_masuk }}</td>
                    <td>{{ $j->jam_pulang }}</td>
                    <td>{{ $j->keterangan }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="text-center text-muted py-3">Belum ada jadwal khusus yang diatur.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    const statusUrl = @json(route('operator.status'));
    const jadwalTableBody = document.getElementById('jadwalTableBody');

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (char) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[char];
        });
    }

    function renderJadwalRow(j) {
        return '<tr>' +
            '<td><strong>' + escapeHtml(j.tanggal) + '</strong></td>' +
            '<td>' + escapeHtml(j.jam_masuk) + '</td>' +
            '<td>' + escapeHtml(j.jam_pulang) + '</td>' +
            '<td>' + escapeHtml(j.keterangan ?? '') + '</td>' +
            '</tr>';
    }

    function renderJadwalRows(jadwals) {
        if (!jadwals || jadwals.length === 0) {
            return '<tr><td colspan="4" class="text-center text-muted py-3">Belum ada jadwal khusus yang diatur.</td></tr>';
        }

        return jadwals.map(renderJadwalRow).join('');
    }

    async function muatStatus() {
        try {
            const res = await fetch(statusUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) return;

            const data = await res.json();

            if (jadwalTableBody) { jadwalTableBody.innerHTML = renderJadwalRows(data.jadwals); }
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