@extends('layouts.operator')
@section('title', 'Master Data Users')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-dark">Master Data Users</h3>
        <p class="text-muted small mb-0">Kelola seluruh akun pengguna (role) yang memiliki akses ke dalam sistem.</p>
    </div>
</div>

<div class="card card-stat p-4 bg-white mb-4">
    <h5 class="fw-bold mb-3">Tambah Akun Pengguna Baru</h5>
    <form action="{{ route('operator.users.store') }}" method="POST" class="row g-3">
        @csrf
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Nama Lengkap</label>
            <input type="text" name="name" class="form-control" required>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Email</label>
            <input type="email" name="email" class="form-control" required>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Password</label>
            <input type="password" name="password" class="form-control" required>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Role / Akses</label>
            <select name="role" class="form-select" required>
                <option value="siswa">Siswa</option>
                <option value="guru_mapel">Guru Mapel</option>
                <option value="wali_kelas">Wali Kelas</option>
                <option value="kesiswaan">Kesiswaan</option>
                <option value="operator">Operator</option>
            </select>
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <button type="submit" class="btn btn-primary w-100 fw-semibold" style="background-color: #1b3167;">Simpan Akun</button>
        </div>
    </form>
</div>

<div class="card card-stat p-4 bg-white mb-4">
    <form action="{{ route('operator.users') }}" method="GET" class="row g-2 align-items-end">
        @if($roleAktif)
            <input type="hidden" name="role" value="{{ $roleAktif }}">
        @endif
        <div class="col-md-9">
            <label class="form-label small fw-semibold" for="cariPengguna">Cari Pengguna</label>
            <input type="search" id="cariPengguna" name="q" value="{{ $q }}" class="form-control" placeholder="Cari berdasarkan nama atau email...">
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-primary w-100 fw-semibold" style="background-color: #1b3167;">Cari</button>
        </div>
    </form>
    <div class="mt-3">
        <a href="{{ route('operator.users', $q !== '' ? ['q' => $q] : []) }}" class="btn btn-sm {{ $roleAktif === '' && ($statusAkunAktif ?? '') === '' ? 'btn-primary' : 'btn-outline-secondary' }} px-3 mb-1">Semua Role</a>
        @foreach ($roles as $roleOpsi)
            <a href="{{ route('operator.users', array_merge($q !== '' ? ['q' => $q] : [], ['role' => $roleOpsi])) }}" class="btn btn-sm {{ $roleAktif === $roleOpsi ? 'btn-primary' : 'btn-outline-secondary' }} px-3 mb-1">{{ ucfirst(str_replace('_', ' ', $roleOpsi)) }}</a>
        @endforeach
        <a href="{{ route('operator.users', array_merge($q !== '' ? ['q' => $q] : [], ['status_akun' => 'pensiun_mutasi'])) }}" class="btn btn-sm {{ ($statusAkunAktif ?? '') === 'pensiun_mutasi' ? 'btn-danger' : 'btn-outline-danger' }} px-3 mb-1">Pensiun/Mutasi</a>
    </div>
</div>

<div class="card card-stat p-4 bg-white">
    <h5 class="fw-bold mb-3">Data Akun Pengguna (Real-Time)</h5>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead class="table-light small text-muted">
                <tr>
                    <th>ID / NAMA PENGGUNA</th>
                    <th>ALAMAT EMAIL</th>
                    <th>HAK AKSES (ROLE)</th>
                    <th>STATUS AKUN</th>
                    <th class="text-end">AKSI</th>
                </tr>
            </thead>
            <tbody id="usersTableBody">
                @forelse($users as $u)
                <tr>
                    <td>
                        <strong>{{ $u->name }}</strong><br>
                        <small class="text-muted">User ID: #{{ $u->id }}</small>
                    </td>
                    <td>{{ $u->email }}</td>
                    <td><span class="badge bg-secondary px-2 py-1 text-uppercase" style="font-size: 11px;">{{ $u->role }}</span></td>
                    <td><span class="badge {{ ($u->status_akun ?? 'aktif') === 'aktif' ? 'bg-success' : 'bg-danger' }} px-2 py-1 text-uppercase" style="font-size: 11px;">{{ str_replace('_', ' ', $u->status_akun ?? 'aktif') }}</span></td>
                    <td class="text-end"><a href="{{ route('operator.users.edit', $u->id) }}" class="btn btn-sm btn-outline-primary px-3">Edit</a></td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center text-muted py-3">Tidak ada pengguna yang sesuai pencarian.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    const statusUrl = @json(route('operator.status'));
    const usersTableBody = document.getElementById('usersTableBody');

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (char) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[char];
        });
    }

    function renderUserRow(u) {
        return '<tr>' +
            '<td><strong>' + escapeHtml(u.name) + '</strong><br><small class="text-muted">User ID: #' + escapeHtml(u.id) + '</small></td>' +
            '<td>' + escapeHtml(u.email) + '</td>' +
            '<td><span class="badge bg-secondary px-2 py-1 text-uppercase" style="font-size: 11px;">' + escapeHtml(u.role) + '</span></td>' +
            '<td><span class="badge ' + (u.status_akun === 'aktif' ? 'bg-success' : 'bg-danger') + ' px-2 py-1 text-uppercase" style="font-size: 11px;">' + escapeHtml(String(u.status_akun ?? 'aktif').replaceAll('_', ' ')) + '</span></td>' +
            '<td class="text-end"><a href="' + u.edit_url + '" class="btn btn-sm btn-outline-primary px-3">Edit</a></td>' +
            '</tr>';
    }

    function renderUserRows(users) {
        if (!users || users.length === 0) {
            return '<tr><td colspan="5" class="text-center text-muted py-3">Tidak ada pengguna yang sesuai pencarian.</td></tr>';
        }

        return users.map(renderUserRow).join('');
    }

    async function muatStatus() {
        try {
            const res = await fetch(statusUrl + window.location.search, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) return;

            const data = await res.json();

            if (usersTableBody) { usersTableBody.innerHTML = renderUserRows(data.users); }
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