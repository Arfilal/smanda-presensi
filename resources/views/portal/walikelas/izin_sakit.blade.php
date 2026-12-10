@extends('layouts.walikelas')
@section('title', 'Approval Izin & Sakit Siswa')
@section('content')
<div class="mb-4">
    <h3 class="fw-bold text-dark">Approval Izin & Sakit Siswa</h3>
    <p class="text-muted small">Verifikasi surat izin atau keterangan sakit dari siswa di kelas binaan Anda.</p>
</div>

<div class="card card-stat p-4 bg-white">
    <h5 class="fw-bold mb-3">Daftar Pengajuan Izin / Sakit Masuk (Real-Time)</h5>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead class="table-light small text-muted">
                <tr>
                    <th>NAMA SISWA</th>
                    <th>JENIS</th>
                    <th>TANGGAL MULAI & SELESAI</th>
                    <th>ALASAN</th>
                    <th>BUKTI</th>
                    <th>STATUS</th>
                    <th class="text-end">AKSI</th>
                </tr>
            </thead>
            <tbody id="pengajuanTableBody">
                @forelse($pengajuans as $p)
                <tr>
                    <td><strong>{{ $p->siswa->nama_lengkap ?? '-' }}</strong></td>
                    <td><span class="badge bg-secondary text-uppercase">{{ $p->jenis_izin }}</span></td>
                    <td>{{ $p->tgl_mulai }} s/d {{ $p->tgl_selesai }}</td>
                    <td>{{ $p->alasan }}</td>
                    <td>
                        @if($p->bukti_dokumen)
                            <a href="{{ asset('storage/'.$p->bukti_dokumen) }}" target="_blank" rel="noopener" class="fw-semibold" style="font-size: 11px;">Lihat Bukti</a>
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
                            <form action="{{ route('walikelas.izin.update', $p->id) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" name="status_approval" value="Disetujui" class="btn btn-sm btn-success py-0 px-2" style="font-size: 11px;">Setujui</button>
                                <button type="submit" name="status_approval" value="Ditolak" class="btn btn-sm btn-danger py-0 px-2" style="font-size: 11px;">Tolak</button>
                            </form>
                        @else
                            <span class="text-muted small fst-italic">Selesai diproses</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="text-center text-muted py-3">Tidak ada pengajuan izin atau sakit dari kelas binaan.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    const statusUrl = @json(route('walikelas.status'));
    const csrfToken = @json(csrf_token());
    const pengajuanTableBody = document.getElementById('pengajuanTableBody');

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
            return '<span class="text-muted small fst-italic">Selesai diproses</span>';
        }

        return '<form action="' + p.url + '" method="POST" class="d-inline">' +
            '<input type="hidden" name="_token" value="' + csrfToken + '">' +
            '<button type="submit" name="status_approval" value="Disetujui" class="btn btn-sm btn-success py-0 px-2" style="font-size: 11px;">Setujui</button>' +
            '<button type="submit" name="status_approval" value="Ditolak" class="btn btn-sm btn-danger py-0 px-2" style="font-size: 11px;">Tolak</button>' +
            '</form>';
    }

    function renderPengajuanRow(p) {
        return '<tr>' +
            '<td><strong>' + escapeHtml(p.nama_lengkap) + '</strong></td>' +
            '<td><span class="badge bg-secondary text-uppercase">' + escapeHtml(p.jenis_izin) + '</span></td>' +
            '<td>' + escapeHtml(p.tgl_mulai) + ' s/d ' + escapeHtml(p.tgl_selesai) + '</td>' +
            '<td>' + escapeHtml(p.alasan) + '</td>' +
            '<td>' + (p.bukti_url ? '<a href="' + p.bukti_url + '" target="_blank" rel="noopener" class="fw-semibold" style="font-size: 11px;">Lihat Bukti</a>' : '-') + '</td>' +
            '<td>' + renderStatusBadge(p.status_approval) + '</td>' +
            '<td>' + renderAksi(p) + '</td>' +
            '</tr>';
    }

    function renderPengajuans(pengajuans) {
        if (!pengajuans || pengajuans.length === 0) {
            return '<tr><td colspan="6" class="text-center text-muted py-3">Tidak ada pengajuan izin atau sakit dari kelas binaan.</td></tr>';
        }

        return pengajuans.map(renderPengajuanRow).join('');
    }

    async function muatStatus() {
        try {
            const res = await fetch(statusUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) return;

            const data = await res.json();

            if (pengajuanTableBody) { pengajuanTableBody.innerHTML = renderPengajuans(data.pengajuans); }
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