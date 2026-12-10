@extends('layouts.siswa')
@section('title', 'Profil Siswa')
@section('content')
<div class="card card-custom p-4 bg-white text-center mb-3">
    <div class="mx-auto mb-2 bg-light rounded-circle shadow-sm d-flex align-items-center justify-content-center overflow-hidden" style="width: 80px; height: 80px;">
        @if($siswa && $siswa->foto)
            <img src="{{ asset('storage/' . $siswa->foto) }}" alt="Foto Profil" style="width: 100%; height: 100%; object-fit: cover;">
        @else
            <i class="fa-solid fa-user-graduate text-primary fs-2"></i>
        @endif
    </div>
    <h6 class="fw-bold text-dark mb-1">{{ $siswa->nama_lengkap ?? '-' }}</h6>
    <span class="text-muted" style="font-size: 11px;">SISWA AKTIF AKADEMIK</span>
</div>

<div class="card card-custom p-3 bg-white mb-3">
    <h6 class="fw-bold mb-3 text-muted" style="font-size: 11px;">EDIT DATA PROFIL</h6>

    <form action="{{ route('siswa.profile.update') }}" method="POST" enctype="multipart/form-data">
        @csrf

        <div class="mb-2">
            <label class="form-label small fw-semibold text-muted">Nama Lengkap</label>
            <input type="text" name="nama_lengkap" value="{{ old('nama_lengkap', $siswa->nama_lengkap ?? '') }}" class="form-control form-control-sm" maxlength="50" required>
        </div>

        <div class="mb-2">
            <label class="form-label small fw-semibold text-muted">No. HP</label>
            <input type="text" name="no_hp" value="{{ old('no_hp', $siswa->no_hp ?? '') }}" class="form-control form-control-sm" maxlength="20" required>
        </div>

        <div class="mb-2">
            <label class="form-label small fw-semibold text-muted">Alamat</label>
            <textarea name="alamat" rows="2" class="form-control form-control-sm" maxlength="255" placeholder="Tulis alamat tempat tinggal...">{{ old('alamat', $siswa->alamat ?? '') }}</textarea>
        </div>

        <div class="mb-3">
            <label class="form-label small fw-semibold text-muted">Foto Profil (opsional, maks. 2 MB)</label>
            <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm">
        </div>

        <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold py-2 rounded-pill" style="background-color: #1b3167;">
            Simpan Perubahan
        </button>
    </form>
</div>

<div class="card card-custom p-3 bg-white mb-3">
    <h6 class="fw-bold mb-2 text-muted" style="font-size: 11px;">DETAIL INFORMASI BIODATA INDUK</h6>

    <div class="d-flex justify-content-between py-2 border-bottom small">
        <span class="text-muted">Nomor Induk (NISN)</span>
        <strong class="text-dark">{{ $siswa->nisn ?? '-' }}</strong>
    </div>
    <div class="d-flex justify-content-between py-2 border-bottom small">
        <span class="text-muted">Kelas / Rombel</span>
        <strong class="text-primary">{{ $siswa->kelas ?? '-' }}</strong>
    </div>
    <div class="d-flex justify-content-between py-2 border-bottom small">
        <span class="text-muted">Alamat Email</span>
        <strong>{{ Auth::user()->email }}</strong>
    </div>
    <div class="d-flex justify-content-between py-2 small">
        <span class="text-muted">Otoritas Akun</span>
        <span class="badge bg-success">SISWA</span>
    </div>
</div>

<div class="text-center mt-3">
    <a href="{{ route('siswa.dashboard') }}" class="btn btn-sm btn-light text-muted w-100 py-2">Kembali ke Dashboard Utama</a>
</div>
@endsection
