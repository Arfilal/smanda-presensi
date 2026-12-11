@extends('layouts.siswa')
@section('title', 'Riwayat Absensi')
@section('content')
<div class="card card-custom p-3 bg-white mb-3">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <span class="text-muted" style="font-size: 10px;">HISTORI KEHADIRAN SAYA,</span>
            <h6 class="fw-bold text-dark mb-0">{{ $siswa->nama_lengkap ?? '-' }}</h6>
            <small class="text-primary" style="font-size: 10px;">Kelas: {{ $siswa->kelas ?? '-' }} | Periode: {{ $periode }}</small>
        </div>
        <i class="fa-solid fa-clock-rotate-left text-primary fs-4"></i>
    </div>
</div>

<!-- Filter Periode Bulan -->
<form action="{{ route('siswa.riwayat') }}" method="GET" class="card card-custom p-3 bg-white mb-3">
    <label class="form-label small fw-semibold text-muted mb-1">Pilih Periode Bulan:</label>
    <div class="input-group input-group-sm">
        <input type="month" name="periode" value="{{ $periode }}" class="form-control" required>
        <button type="submit" class="btn btn-primary px-3" style="background-color: #1b3167;">Cari</button>
    </div>
</form>

<div class="row g-2 mb-3">
    <div class="col-6 col-md-3">
        <div class="card card-custom p-3 bg-success text-white h-100">
            <small style="font-size: 10px; opacity: 0.85;">TEPAT WAKTU</small>
            <h4 class="fw-bold mb-0 mt-1">{{ $statistik['tepatWaktu'] ?? 0 }} <span class="fs-6 fw-normal">hari</span></h4>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card card-custom p-3 bg-white border h-100">
            <small class="text-muted" style="font-size: 10px;">TELAT</small>
            <h4 class="fw-bold text-dark mb-0 mt-1">{{ $statistik['telat'] ?? 0 }} <span class="fs-6 fw-normal">kali</span></h4>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card card-custom p-3 bg-white border h-100">
            <small class="text-muted" style="font-size: 10px;">IZIN / SAKIT</small>
            <h4 class="fw-bold text-primary mb-0 mt-1">{{ $statistik['izinSakit'] ?? 0 }} <span class="fs-6 fw-normal">hari</span></h4>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card card-custom p-3 bg-white border h-100">
            <small class="text-muted" style="font-size: 10px;">ALPA</small>
            <h4 class="fw-bold text-danger mb-0 mt-1">{{ $statistik['alpa'] ?? 0 }} <span class="fs-6 fw-normal">hari</span></h4>
        </div>
    </div>
</div>

<div class="card card-custom p-3 bg-white">
    <h6 class="fw-bold mb-3" style="font-size: 13px;">Daftar Aktivitas Presensi</h6>
    
    @forelse($riwayats as $r)
    <div class="p-3 mb-2 border rounded-3 bg-light small d-flex justify-content-between align-items-center">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <strong class="text-dark">{{ $r->tgl_presensi }}</strong>
                <span class="badge {{ $r->badgeClass() }}" style="font-size: 9px;">{{ strtoupper($r->labelStatus()) }}</span>
            </div>
            <div class="text-muted" style="font-size: 11px;">
                Masuk: {{ $r->jam_masuk ?? '-' }} | Pulang: {{ $r->jam_pulang ?? '-' }}
            </div>
        </div>
        <div class="d-flex align-items-center gap-2">
            @if($r->foto_selfie)
                <button type="button" class="border-0 p-0 rounded overflow-hidden" data-bs-toggle="modal" data-bs-target="#fotoModal" data-foto-url="{{ asset('storage/uploads/'.$r->foto_selfie) }}" title="Perbesar foto selfie" style="width: 44px; height: 44px;">
                    <img src="{{ asset('storage/uploads/'.$r->foto_selfie) }}" alt="Foto selfie {{ $r->tgl_presensi }}" style="width: 100%; height: 100%; object-fit: cover;">
                </button>
            @endif
            <a href="{{ route('siswa.riwayat.detail', $r->id) }}" class="btn btn-sm btn-primary py-1 px-3" style="font-size: 11px; background-color: #1b3167;">
                Detail <i class="fa-solid fa-chevron-right ms-1"></i>
            </a>
        </div>
    </div>
    @empty
    <p class="text-center text-muted small py-3">Tidak ada riwayat presensi pada periode ini.</p>
    @endforelse
</div>

<div class="text-center mt-3">
    <a href="{{ route('siswa.dashboard') }}" class="text-muted small text-decoration-none">Kembali ke Halaman Utama</a>
</div>

<div class="modal fade" id="fotoModal" tabindex="-1" aria-labelledby="fotoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="fotoModalLabel">Foto Selfie Presensi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body text-center">
                <img id="fotoModalImg" src="" alt="Foto selfie presensi" class="img-fluid rounded">
            </div>
        </div>
    </div>
</div>

<script>
    document.getElementById('fotoModal').addEventListener('show.bs.modal', function (event) {
        document.getElementById('fotoModalImg').src = event.relatedTarget?.dataset.fotoUrl ?? '';
    });
</script>
@endsection