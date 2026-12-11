@extends('layouts.kesiswaan')
@section('title', 'Rekap Global Presensi')
@section('content')
<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <h3 class="fw-bold text-dark">Rekap Presensi Global</h3>
        <p class="text-muted small mb-0">Akumulasi kehadiran semua kelas periode {{ $periode }}.</p>
    </div>
    <a href="{{ route('kesiswaan.rekap.export', ['bulan' => $bulan, 'tahun' => $tahun, 'kelas' => $kelasDipilih]) }}" class="btn btn-success fw-semibold px-3">
        <i class="fa-solid fa-file-excel me-1"></i> Unduh Excel
    </a>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card card-stat p-3 bg-white">
            <small class="text-muted fw-bold">TOTAL HADIR</small>
            <h3 class="fw-bold text-success mt-1">{{ $ringkasan['hadir'] }} <span class="fs-6 text-muted fw-normal">catatan</span></h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-stat p-3 bg-white">
            <small class="text-muted fw-bold">TOTAL SAKIT</small>
            <h3 class="fw-bold text-secondary mt-1">{{ $ringkasan['sakit'] }} <span class="fs-6 text-muted fw-normal">catatan</span></h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-stat p-3 bg-white">
            <small class="text-muted fw-bold">TOTAL IZIN</small>
            <h3 class="fw-bold text-primary mt-1">{{ $ringkasan['izin'] }} <span class="fs-6 text-muted fw-normal">catatan</span></h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-stat p-3 bg-white">
            <small class="text-muted fw-bold">TOTAL ALPA</small>
            <h3 class="fw-bold text-danger mt-1">{{ $ringkasan['alpa'] }} <span class="fs-6 text-muted fw-normal">catatan</span></h3>
        </div>
    </div>
</div>

<form action="{{ route('kesiswaan.rekap') }}" method="GET" class="card card-stat p-3 bg-white mb-4">
    <div class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold text-muted mb-1" for="pilihBulan">Pilih Bulan</label>
            <select name="bulan" id="pilihBulan" class="form-select form-select-sm" required>
                @foreach ($daftarBulan as $nomor => $namaBulan)
                    <option value="{{ $nomor }}" {{ $bulan === $nomor ? 'selected' : '' }}>{{ $namaBulan }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold text-muted mb-1" for="pilihTahun">Pilih Tahun</label>
            <select name="tahun" id="pilihTahun" class="form-select form-select-sm" required>
                @foreach ($daftarTahun as $tahunOpsi)
                    <option value="{{ $tahunOpsi }}" {{ $tahun === $tahunOpsi ? 'selected' : '' }}>{{ $tahunOpsi }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold text-muted mb-1" for="spesifikasiKelas">Spesifikasi Kelas</label>
            <select name="kelas" id="spesifikasiKelas" class="form-select form-select-sm">
                <option value="">Semua Kelas</option>
                @foreach ($kelasList as $kelasOpsi)
                    <option value="{{ $kelasOpsi }}" {{ $kelasDipilih === $kelasOpsi ? 'selected' : '' }}>{{ $kelasOpsi }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-sm w-100 fw-semibold py-2" style="background-color: #1b3167; color: #fff;">Terapkan</button>
        </div>
    </div>
</form>

<div class="card card-stat p-4 bg-white">
    <h5 class="fw-bold mb-3">Rangkuman Akumulasi Kehadiran Bulanan</h5>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead class="table-light small text-muted">
                <tr>
                    <th>KELAS</th>
                    <th>JUMLAH SISWA</th>
                    <th>HADIR</th>
                    <th>TERLAMBAT</th>
                    <th>DISPEN</th>
                    <th>IZIN</th>
                    <th>SAKIT</th>
                    <th>ALPA</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($barisKelas as $baris)
                <tr>
                    <td><strong>{{ $baris['kelas'] }}</strong></td>
                    <td>{{ $baris['jumlah_siswa'] }}</td>
                    <td>{{ $baris['hadir'] }}</td>
                    <td>{{ $baris['terlambat'] }}</td>
                    <td>{{ $baris['dispen'] }}</td>
                    <td>{{ $baris['izin'] }}</td>
                    <td>{{ $baris['sakit'] }}</td>
                    <td>{{ $baris['alpa'] }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center text-muted py-3">Belum ada data kelas.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
