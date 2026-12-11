@extends('layouts.kesiswaan')
@section('title', 'Approval Dispensasi Siswa')
@section('content')
<div class="mb-4">
    <h3 class="fw-bold text-dark">Approval Dispensasi Siswa</h3>
    <p class="text-muted small">Verifikasi, setujui, atau tolak pengajuan izin dispensasi (lomba, kegiatan dinas, dll) dari siswa.</p>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card card-stat p-3 bg-white">
            <small class="text-muted fw-bold">PENDING</small>
            <h3 class="fw-bold text-warning mt-1" id="ringkasanPending">{{ $ringkasan['pending'] }} <span class="fs-6 text-muted fw-normal">pengajuan</span></h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-stat p-3 bg-white">
            <small class="text-muted fw-bold">DISETUJUI</small>
            <h3 class="fw-bold text-success mt-1" id="ringkasanDisetujui">{{ $ringkasan['disetujui'] }} <span class="fs-6 text-muted fw-normal">pengajuan</span></h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-stat p-3 bg-white">
            <small class="text-muted fw-bold">DITOLAK</small>
            <h3 class="fw-bold text-danger mt-1" id="ringkasanDitolak">{{ $ringkasan['ditolak'] }} <span class="fs-6 text-muted fw-normal">pengajuan</span></h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-stat p-3 bg-white">
            <small class="text-muted fw-bold">TOTAL DISPEN</small>
            <h3 class="fw-bold text-dark mt-1" id="ringkasanTotal">{{ $ringkasan['total'] }} <span class="fs-6 text-muted fw-normal">pengajuan</span></h3>
        </div>
    </div>
</div>

<form action="{{ route('kesiswaan.dispen') }}" method="GET" class="card card-stat p-3 bg-white mb-4">
    <div class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold text-muted mb-1" for="filterStatus">Status</label>
            <select name="status" id="filterStatus" class="form-select form-select-sm">
                <option value="">Semua Status</option>
                @foreach (['Pending', 'Disetujui', 'Ditolak'] as $statusOpsi)
                    <option value="{{ $statusOpsi }}" {{ ($filter['status'] ?? '') === $statusOpsi ? 'selected' : '' }}>{{ $statusOpsi }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold text-muted mb-1" for="filterKelas">Kelas</label>
            <select name="kelas" id="filterKelas" class="form-select form-select-sm">
                <option value="">Semua Kelas</option>
                @foreach ($kelasList as $kelasOpsi)
                    <option value="{{ $kelasOpsi }}" {{ ($filter['kelas'] ?? '') === $kelasOpsi ? 'selected' : '' }}>{{ $kelasOpsi }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold text-muted mb-1" for="filterTanggal">Tanggal</label>
            <input type="date" name="tanggal" id="filterTanggal" value="{{ $filter['tanggal'] ?? '' }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-sm w-100 fw-semibold" style="background-color: #1b3167; color: #fff;">Cari</button>
        </div>
    </div>
</form>

<div class="card card-stat p-4 bg-white">
    <h5 class="fw-bold mb-3">Daftar Pengajuan Dispensasi Masuk (Real-Time)</h5>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead class="table-light small text-muted">
                <tr>
                    <th>NAMA SISWA</th>
                    <th>KELAS</th>
                    <th>TANGGAL MULAI & SELESAI</th>
                    <th>ALASAN KEGIATAN</th>
                    <th>BUKTI</th>
                    <th>STATUS SAAT INI</th>
                    <th class="text-end">AKSI APPROVAL</th>
                </tr>
            </thead>
            <tbody id="dispenTableBody">
                @forelse($pengajuans as $p)
                <tr>
                    <td><strong>{{ $p->siswa->nama_lengkap ?? '-' }}</strong></td>
                    <td><span class="badge bg-info bg-opacity-15 text-dark px-2 py-1">{{ $p->siswa->kelas ?? '-' }}</span></td>
                    <td>{{ $p->tgl_mulai }} s/d {{ $p->tgl_selesai }}</td>
                    <td>{{ $p->alasan }}</td>
                    <td>
                        @if($p->bukti_dokumen)
                            <a href="{{ asset('storage/'.$p->bukti_dokumen) }}" target="_blank" rel="noopener" class="fw-semibold" style="font-size: 11px;"><i class="fa-solid fa-eye me-1"></i>Lihat Berkas</a>
                        @else
                            -
                        @endif
                    </td>
                    <td>
                        @if($p->status_approval == 'Pending')
                            <span class="badge bg-warning text-dark px-2 py-1">Pending</span>
                        @elseif($p->status_approval == 'Disetujui')
                            <span class="badge bg-success px-2 py-1">Disetujui</span>
                        @else
                            <span class="badge bg-danger px-2 py-1">Ditolak</span>
                        @endif
                    </td>
                    <td>
                        @if($p->status_approval == 'Pending')
                            <form action="{{ route('kesiswaan.dispen.update', $p->id) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" name="status_approval" value="Disetujui" class="btn btn-sm btn-success py-0 px-2" style="font-size: 11px;">Setujui</button>
                                <button type="submit" name="status_approval" value="Ditolak" class="btn btn-sm btn-danger py-0 px-2" style="font-size: 11px;">Tolak</button>
                            </form>
                        @else
                            <span class="text-success small fw-semibold"><i class="fa-solid fa-circle-check me-1"></i>Selesai Diperiksa</span>
                        @endif
                        @if($p->status_approval == 'Pending' && ! $p->bukti_dokumen)
                            <div class="text-warning small mt-1">Belum ada berkas</div>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="text-center text-muted py-3">Tidak ada antrean dispensasi siswa saat ini.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    const statusUrl = @json(route('kesiswaan.status'));
    const csrfToken = @json(csrf_token());
    const dispenTableBody = document.getElementById('dispenTableBody');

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

    function renderAksi(p) {
        if (p.status_approval !== 'Pending') {
            return '<span class="text-success small fw-semibold"><i class="fa-solid fa-circle-check me-1"></i>Selesai Diperiksa</span>';
        }

        return '<form action="' + p.url + '" method="POST" class="d-inline">' +
            '<input type="hidden" name="_token" value="' + csrfToken + '">' +
            '<button type="submit" name="status_approval" value="Disetujui" class="btn btn-sm btn-success py-0 px-2" style="font-size: 11px;">Setujui</button>' +
            '<button type="submit" name="status_approval" value="Ditolak" class="btn btn-sm btn-danger py-0 px-2" style="font-size: 11px;">Tolak</button>' +
            '</form>' +
            (p.bukti_url ? '' : '<div class="text-warning small mt-1">Belum ada berkas</div>');
    }

    function renderDispenRow(p) {
        return '<tr>' +
            '<td><strong>' + escapeHtml(p.siswa?.nama_lengkap ?? '-') + '</strong></td>' +
            '<td><span class="badge bg-info bg-opacity-15 text-dark">' + escapeHtml(p.siswa?.kelas ?? '-') + '</span></td>' +
            '<td>' + escapeHtml(p.tgl_mulai) + ' s/d ' + escapeHtml(p.tgl_selesai) + '</td>' +
            '<td>' + escapeHtml(p.alasan) + '</td>' +
            '<td>' + (p.bukti_url ? '<a href="' + p.bukti_url + '" target="_blank" rel="noopener" class="fw-semibold" style="font-size: 11px;"><i class="fa-solid fa-eye me-1"></i>Lihat Berkas</a>' : '-') + '</td>' +
            '<td>' + renderStatusBadge(p.status_approval) + '</td>' +
            '<td>' + renderAksi(p) + '</td>' +
            '</tr>';
    }

    function renderDispenRows(dispen) {
        if (!dispen || dispen.length === 0) {
            return '<tr><td colspan="7" class="text-center text-muted py-3">Tidak ada antrean dispensasi siswa saat ini.</td></tr>';
        }

        return dispen.map(renderDispenRow).join('');
    }

    function urlStatusTerfilter() {
        const params = new URLSearchParams();

        ['filterStatus', 'filterKelas', 'filterTanggal'].forEach(function (id, index) {
            const el = document.getElementById(id);
            const nama = ['status', 'kelas', 'tanggal'][index];
            if (el && el.value) { params.set(nama, el.value); }
        });

        const query = params.toString();

        return query ? statusUrl + '?' + query : statusUrl;
    }

    async function muatStatus() {
        try {
            const res = await fetch(urlStatusTerfilter(), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) return;

            const data = await res.json();

            if (dispenTableBody) { dispenTableBody.innerHTML = renderDispenRows(data.dispen); }

            const ringkasanEls = {
                ringkasanPending: data.ringkasan_dispen?.pending,
                ringkasanDisetujui: data.ringkasan_dispen?.disetujui,
                ringkasanDitolak: data.ringkasan_dispen?.ditolak,
                ringkasanTotal: data.ringkasan_dispen?.total,
            };

            Object.entries(ringkasanEls).forEach(function ([id, value]) {
                const el = document.getElementById(id);
                if (el && value !== undefined) { el.textContent = value; }
            });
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