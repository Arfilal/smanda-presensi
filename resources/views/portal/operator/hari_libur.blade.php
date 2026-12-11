@extends('layouts.operator')
@section('title', 'Master Data Hari Libur')
@section('content')
<div class="mb-4">
    <h3 class="fw-bold text-dark">Master Data Hari Libur</h3>
    <p class="text-muted small">Kelola tanggal merah dan hari libur nasional untuk mencegah sistem mencatat Alpa.</p>
</div>

<div class="row g-4">
    <div class="col-md-4">
        <div class="card card-stat p-4 bg-white">
            <h5 class="fw-bold mb-3">Tambah Hari Libur Baru</h5>
            <form action="{{ route('operator.libur.store') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Tanggal Libur</label>
                    <input type="date" name="tanggal" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Keterangan / Nama Libur</label>
                    <input type="text" name="keterangan" class="form-control" placeholder="Cth: Libur Idul Fitri" required>
                </div>
                <button type="submit" class="btn btn-primary w-100 fw-semibold" style="background-color: #1b3167;">Simpan Hari Libur</button>
            </form>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card card-stat p-4 bg-white">
            <h5 class="fw-bold mb-3">Daftar Tanggal Merah & Hari Libur</h5>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead class="table-light small text-muted">
                        <tr>
                            <th>TANGGAL</th>
                            <th>KETERANGAN</th>
                            <th class="text-end">AKSI</th>
                        </tr>
                    </thead>
                    <tbody id="liburTableBody">
                        @forelse($liburs as $l)
                        <tr>
                            <td><strong>{{ $l->tanggal }}</strong></td>
                            <td><span class="badge bg-danger bg-opacity-15 text-danger px-2 py-1">{{ $l->keterangan }}</span></td>
                            <td class="text-end">
                                <form action="{{ route('operator.libur.destroy', $l->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus hari libur ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger px-3">Hapus</button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="3" class="text-center text-muted py-3">Belum ada data hari libur yang ditambahkan.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const statusUrl = @json(route('operator.status'));
    const csrfToken = @json(csrf_token());
    const liburTableBody = document.getElementById('liburTableBody');

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (char) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[char];
        });
    }

    function renderLiburRow(l) {
        return '<tr>' +
            '<td><strong>' + escapeHtml(l.tanggal) + '</strong></td>' +
            '<td><span class="badge bg-danger bg-opacity-15 text-danger px-2 py-1">' + escapeHtml(l.keterangan) + '</span></td>' +
            '<td class="text-end"><form action="' + l.delete_url + '" method="POST" class="d-inline" onsubmit="return confirm(\'Hapus hari libur ini?\');"><input type="hidden" name="_token" value="' + csrfToken + '"><input type="hidden" name="_method" value="DELETE"><button type="submit" class="btn btn-sm btn-outline-danger px-3">Hapus</button></form></td>' +
            '</tr>';
    }

    function renderLiburRows(liburs) {
        if (!liburs || liburs.length === 0) {
            return '<tr><td colspan="3" class="text-center text-muted py-3">Belum ada data hari libur yang ditambahkan.</td></tr>';
        }

        return liburs.map(renderLiburRow).join('');
    }

    async function muatStatus() {
        try {
            const res = await fetch(statusUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) return;

            const data = await res.json();

            if (liburTableBody) { liburTableBody.innerHTML = renderLiburRows(data.liburs); }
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