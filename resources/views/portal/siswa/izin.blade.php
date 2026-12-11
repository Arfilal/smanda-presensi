@extends('layouts.siswa')
@section('title', 'Form Pengajuan Izin / Dispen')
@section('content')
<div class="card card-custom p-3 bg-white mb-3">
    <h6 class="fw-bold mb-3" style="font-size: 13px;">Form Pengajuan Dokumen Informasi</h6>
    
    <form action="{{ route('siswa.izin.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="mb-2">
            <label class="form-label small fw-semibold text-muted">Pilih Jenis Pengajuan:</label>
            <select name="jenis_izin" class="form-select form-select-sm" required>
                <option value="dispen">Dispensasi (Lomba / Kegiatan)</option>
                <option value="sakit">Sakit/Medis</option>
                <option value="izin">Izin Keluar</option>
            </select>
        </div>
        <div class="mb-2">
            <label class="form-label small fw-semibold text-muted">Tanggal Mulai</label>
            <input type="date" name="tgl_mulai" class="form-control form-control-sm" min="{{ now()->toDateString() }}" required>
        </div>
        <div class="mb-2">
            <label class="form-label small fw-semibold text-muted">Tanggal Selesai</label>
            <input type="date" name="tgl_selesai" class="form-control form-control-sm" min="{{ now()->toDateString() }}" required>
        </div>
        <div class="mb-2">
            <label class="form-label small fw-semibold text-muted">Alasan / Keterangan</label>
            <textarea name="alasan" class="form-control form-control-sm" rows="2" placeholder="Tuliskan keterangan secara detail..." required></textarea>
        </div>
        <div class="mb-3">
            <label class="form-label small fw-semibold text-muted">Bukti Dokumen <span class="text-muted fw-normal">(opsional, JPG/JPEG/PNG/WEBP/PDF maks 2 MB)</span></label>
            <input type="file" name="bukti_dokumen" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp,.pdf">
        </div>
        <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold py-2 rounded-pill" style="background-color: #1b3167;">Kirim Form Pengajuan Izin</button>
    </form>
</div>

<div class="card card-custom p-3 bg-white">
    <h6 class="fw-bold mb-2" style="font-size: 13px;">Riwayat Ajuan Anda</h6>
    @forelse($pengajuans as $p)
        <div class="p-2 border-bottom small" data-pengajuan-id="{{ $p->id }}">
            <div class="d-flex justify-content-between">
                <span class="fw-bold text-uppercase text-primary" style="font-size: 11px;">Jenis: {{ $p->jenis_izin }}</span>
                <span data-badge class="badge {{ $p->status_approval == 'Disetujui' ? 'bg-success' : ($p->status_approval == 'Pending' ? 'bg-warning text-dark' : 'bg-danger') }}" style="font-size: 9px;">{{ $p->status_approval }}</span>
            </div>
            <span class="text-muted" style="font-size: 10px;">{{ $p->tgl_mulai }} s/d {{ $p->tgl_selesai }}</span><br>
            <span class="text-dark" style="font-size: 11px;">Ket: {{ $p->alasan }}</span>
            @if($p->bukti_dokumen)
                <br><a href="{{ asset('storage/'.$p->bukti_dokumen) }}" target="_blank" rel="noopener" class="fw-semibold" style="font-size: 11px;">Lihat Bukti Dokumen</a>
            @endif
        </div>
    @empty
        <p class="text-center text-muted small py-2">Belum ada riwayat ajuan.</p>
    @endforelse
</div>

<div class="toast-container position-fixed bottom-0 end-0 p-3">
    <div id="toastStatus" class="toast align-items-center text-bg-primary border-0" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body" id="toastStatusBody"></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Tutup"></button>
        </div>
    </div>
</div>

<script>
(function () {
    const statusUrl = @json(route('siswa.izin.status'));
    const toastEl = document.getElementById('toastStatus');
    const toastBody = document.getElementById('toastStatusBody');
    const toast = (toastEl && window.bootstrap) ? new bootstrap.Toast(toastEl, { delay: 6000 }) : null;
    const statusSebelumnya = {};
    let timer = null;

    function kelasBadge(status) {
        if (status === 'Disetujui') return 'bg-success';
        if (status === 'Pending') return 'bg-warning text-dark';
        return 'bg-danger';
    }

    function labelJenis(jenis) {
        if (jenis === 'dispen') return 'Dispensasi';
        if (jenis === 'sakit') return 'Sakit';
        return 'Izin';
    }

    function tampilkanToast(pesan) {
        if (!toast) return;
        toastBody.textContent = pesan;
        toast.show();
    }

    async function muatStatus() {
        try {
            const res = await fetch(statusUrl, {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin'
            });
            if (!res.ok) return;

            const data = await res.json();
            (data.pengajuans || []).forEach(function (p) {
                const item = document.querySelector('[data-pengajuan-id="' + p.id + '"]');
                if (item) {
                    const badge = item.querySelector('[data-badge]');
                    if (badge) {
                        badge.textContent = p.status_approval;
                        badge.className = 'badge ' + kelasBadge(p.status_approval);
                    }
                }

                const lama = statusSebelumnya[p.id];
                if (lama === 'Pending' && p.status_approval !== 'Pending') {
                    tampilkanToast('Pengajuan ' + labelJenis(p.jenis_izin) + ' Anda telah ' + p.status_approval.toLowerCase() + '.');
                }
                statusSebelumnya[p.id] = p.status_approval;
            });
        } catch (e) {
            return;
        }
    }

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