@extends('layouts.operator')
@section('title', 'Mapping Guru Mapel')
@section('content')
<div class="mb-4">
    <h3 class="fw-bold text-dark">Mapping Guru Mapel</h3>
    <p class="text-muted small">Kelola hak penugasan akun pengguna ke dalam fungsionalitas Guru Mata Pelajaran.</p>
</div>

<div class="row g-4">
    <div class="col-md-4">
        <div class="card card-stat p-4 bg-white">
            <h5 class="fw-bold mb-3">Tambah Relasi Guru Mapel</h5>
            <form action="{{ route('operator.mapping.guru.store') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Pilih Tenaga Pendidik / Guru</label>
                    <select name="user_id" class="form-select" required>
                        <option value="">-- Pilih Guru --</option>
                        @foreach($gurus as $g)
                            <option value="{{ $g->id }}">{{ $g->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Rombel Kelas Diampu</label>
                    <input type="text" name="nama_kelas" class="form-control" placeholder="Cth: X MIPA 1" required>
                </div>
                <button type="submit" class="btn btn-primary w-100 fw-semibold" style="background-color: #1b3167;">Simpan Tautan Relasi</button>
            </form>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card card-stat p-4 bg-white">
            <h5 class="fw-bold mb-3">Relasi Akun Pengampu Guru Mapel</h5>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead class="table-light small text-muted">
                        <tr>
                            <th>NAMA PENDIDIK / GURU</th>
                            <th>EMAIL</th>
                            <th>KELAS</th>
                            <th class="text-end">AKSI</th>
                        </tr>
                    </thead>
                    <tbody id="mappingGuruTableBody">
                        @forelse($mappings as $m)
                        <tr>
                            <td><strong>{{ $m->user->name ?? '-' }}</strong></td>
                            <td>{{ $m->user->email ?? '-' }}</td>
                            <td><span class="badge bg-primary bg-opacity-15 text-primary px-2 py-1">{{ $m->nama_kelas }}</span></td>
                            <td class="text-end">
                                <form action="{{ route('operator.mapping.guru.destroy', $m->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Putus relasi guru mapel ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger px-3">Putus</button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-3">Belum ada relasi guru mapel.</td>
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
    const mappingGuruTableBody = document.getElementById('mappingGuruTableBody');

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (char) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[char];
        });
    }

    function renderMappingRow(m) {
        return '<tr>' +
            '<td><strong>' + escapeHtml(m.user_name) + '</strong></td>' +
            '<td>' + escapeHtml(m.user_email) + '</td>' +
            '<td><span class="badge bg-primary bg-opacity-15 text-primary px-2 py-1">' + escapeHtml(m.nama_kelas) + '</span></td>' +
            '<td class="text-end"><form action="' + m.delete_url + '" method="POST" class="d-inline" onsubmit="return confirm(\'Putus relasi guru mapel ini?\');"><input type="hidden" name="_token" value="' + csrfToken + '"><input type="hidden" name="_method" value="DELETE"><button type="submit" class="btn btn-sm btn-outline-danger px-3">Putus</button></form></td>' +
            '</tr>';
    }

    function renderMappingRows(mappings) {
        if (!mappings || mappings.length === 0) {
            return '<tr><td colspan="4" class="text-center text-muted py-3">Belum ada relasi guru mapel.</td></tr>';
        }

        return mappings.map(renderMappingRow).join('');
    }

    async function muatStatus() {
        try {
            const res = await fetch(statusUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) return;

            const data = await res.json();

            if (mappingGuruTableBody) { mappingGuruTableBody.innerHTML = renderMappingRows(data.mappingsGuru); }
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