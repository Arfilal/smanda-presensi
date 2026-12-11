@extends('layouts.operator')
@section('title', 'Master Data Siswa')
@section('content')
<div class="mb-4">
    <h3 class="fw-bold text-dark">Master Data Siswa</h3>
    <p class="text-muted small">Kelola identitas, kelas, dan status akademik seluruh siswa SMAN 2 Cilacap.</p>
</div>

<div class="mb-4">
    @foreach (['aktif' => 'Siswa Aktif', 'lulus' => 'Lulus/Alumni', 'mutasi' => 'Pindah/Dikeluarkan'] as $kunci => $labelTab)
        <a href="{{ route('operator.siswa', ['status_siswa' => $kunci]) }}" class="btn btn-sm {{ $tabAktif === $kunci ? 'btn-primary' : 'btn-outline-secondary' }} px-3 mb-1">{{ $labelTab }}</a>
    @endforeach
</div>

@if($tabAktif === 'aktif')
<div class="card card-stat p-4 bg-white mb-4">
    <h5 class="fw-bold mb-3">Proses Kenaikan Kelas Massal</h5>
    <form action="{{ route('operator.siswa.naikKelas') }}" method="POST" class="row g-3" onsubmit="return confirm('Naikkan semua siswa aktif dari kelas asal (kecuali pengecualian)?');">
        @csrf
        <div class="col-md-3">
            <label class="form-label small fw-semibold" for="kelasAsal">Kelas Sebelumnya</label>
            <select id="kelasAsal" name="kelas_asal" class="form-select" required>
                <option value="">-- Pilih Kelas --</option>
                @foreach ($kelasList as $kelasOpsi)
                    <option value="{{ $kelasOpsi }}">{{ $kelasOpsi }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold" for="kelasTujuan">Kelas Tujuan</label>
            <input type="text" id="kelasTujuan" name="kelas_tujuan" class="form-control" placeholder="Cth: XI MIPA 1" required>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold" for="pengecualianNaik">Pengecualian NISN <span class="text-muted fw-normal">(pisahkan koma/spasi)</span></label>
            <input type="text" id="pengecualianNaik" name="pengecualian_nisn" class="form-control" placeholder="Cth: 12345, 12346">
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <button type="submit" class="btn btn-primary w-100 fw-semibold" style="background-color: #1b3167;">Naikkan Kelas</button>
        </div>
    </form>
</div>
@endif

@if($tabAktif === 'lulus')
<div class="card card-stat p-4 bg-white mb-4">
    <h5 class="fw-bold mb-3">Proses Kelulusan Massal</h5>
    <form action="{{ route('operator.siswa.luluskan') }}" method="POST" class="row g-3" onsubmit="return confirm('Luluskan semua siswa aktif pada kelas terpilih (kecuali pengecualian)?');">
        @csrf
        <div class="col-md-4">
            <label class="form-label small fw-semibold" for="kelasLulus">Kelas yang Diluluskan</label>
            <select id="kelasLulus" name="kelas_lulus" class="form-select" required>
                <option value="">-- Pilih Kelas XII --</option>
                @foreach ($kelasList as $kelasOpsi)
                    @if(str_starts_with(strtoupper($kelasOpsi), 'XII'))
                        <option value="{{ $kelasOpsi }}">{{ $kelasOpsi }}</option>
                    @endif
                @endforeach
            </select>
            @error('kelas_lulus')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label class="form-label small fw-semibold" for="pengecualianLulus">Pengecualian NISN <span class="text-muted fw-normal">(pisahkan koma/spasi)</span></label>
            <input type="text" id="pengecualianLulus" name="pengecualian_nisn" class="form-control" placeholder="Cth: 12345, 12346">
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <button type="submit" class="btn btn-success w-100 fw-semibold">Luluskan</button>
        </div>
    </form>
</div>
@endif

@if($tabAktif === 'mutasi')
<div class="card card-stat p-4 bg-white mb-4">
    <h5 class="fw-bold mb-3">Proses Mutasi / Keluarkan Siswa</h5>
    <form action="{{ route('operator.siswa.mutasi') }}" method="POST" class="row g-3" onsubmit="return confirm('Mutasikan siswa dengan NISN tersebut?');">
        @csrf
        <div class="col-md-5">
            <label class="form-label small fw-semibold" for="nisnMutasi">NISN Siswa</label>
            <input type="text" id="nisnMutasi" name="nisn" class="form-control" placeholder="Masukkan NISN" required>
            @error('nisn')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold" for="statusMutasi">Status</label>
            <select id="statusMutasi" name="status_mutasi" class="form-select" required>
                <option value="mutasi">Pindah / Dikeluarkan</option>
            </select>
        </div>
        <div class="col-md-3 d-flex align-items-end">
            <button type="submit" class="btn btn-danger w-100 fw-semibold">Mutasikan</button>
        </div>
    </form>
</div>
@endif

<div class="card card-stat p-4 bg-white">
    <h5 class="fw-bold mb-3">Daftar Siswa Terdaftar (Real-Time Database)</h5>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead class="table-light small text-muted">
                <tr>
                    <th>NAMA LENGKAP SISWA</th>
                    <th>NISN</th>
                    <th>ROMBEL KELAS</th>
                    <th>JENIS KELAMIN</th>
                    <th>NO HP</th>
                    <th>STATUS</th>
                </tr>
            </thead>
            <tbody id="siswaTableBody">
                @forelse($siswas as $s)
                <tr>
                    <td><strong>{{ $s->nama_lengkap }}</strong></td>
                    <td>{{ $s->nisn }}</td>
                    <td><span class="badge bg-info bg-opacity-15 text-dark px-2 py-1">{{ $s->kelas }}</span></td>
                    <td>{{ $s->jenis_kelamin }}</td>
                    <td>{{ $s->no_hp }}</td>
                    <td><span class="badge {{ $s->status_siswa === 'aktif' ? 'bg-success' : ($s->status_siswa === 'lulus' ? 'bg-primary' : 'bg-danger') }} px-2 py-1 text-uppercase">{{ $s->status_siswa }}</span></td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center text-muted py-3">Belum ada data siswa.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    const statusUrl = @json(route('operator.status'));
    const siswaTableBody = document.getElementById('siswaTableBody');

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (char) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[char];
        });
    }

    function renderSiswaRow(s) {
        const badgeStatus = s.status_siswa === 'aktif' ? 'bg-success' : (s.status_siswa === 'lulus' ? 'bg-primary' : 'bg-danger');

        return '<tr>' +
            '<td><strong>' + escapeHtml(s.nama_lengkap) + '</strong></td>' +
            '<td>' + escapeHtml(s.nisn) + '</td>' +
            '<td><span class="badge bg-info bg-opacity-15 text-dark px-2 py-1">' + escapeHtml(s.kelas) + '</span></td>' +
            '<td>' + escapeHtml(s.jenis_kelamin) + '</td>' +
            '<td>' + escapeHtml(s.no_hp) + '</td>' +
            '<td><span class="badge ' + badgeStatus + ' px-2 py-1 text-uppercase">' + escapeHtml(s.status_siswa) + '</span></td>' +
            '</tr>';
    }

    function renderSiswaRows(siswas) {
        if (!siswas || siswas.length === 0) {
            return '<tr><td colspan="6" class="text-center text-muted py-3">Belum ada data siswa.</td></tr>';
        }

        return siswas.map(renderSiswaRow).join('');
    }

    async function muatStatus() {
        try {
            const res = await fetch(statusUrl + window.location.search, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) return;

            const data = await res.json();

            if (siswaTableBody) { siswaTableBody.innerHTML = renderSiswaRows(data.siswas); }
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
