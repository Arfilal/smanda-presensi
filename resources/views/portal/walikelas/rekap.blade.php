@extends('layouts.walikelas')
@section('title', 'Rekap Absen Kelas Binaan')
@section('content')
<style>
    @media print {
        .sidebar, .no-print { display: none !important; }
        .main-content { margin-left: 0 !important; }
    }
</style>

<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <h3 class="fw-bold text-dark">Rekap Absen Kelas Binaan</h3>
        <p class="text-muted small mb-0">Rekapitulasi kehadiran kelas <span class="fw-bold text-primary">{{ $kelas ?? '-' }}</span> periode {{ $periode }}.</p>
    </div>
    <div class="d-flex gap-2 no-print">
        <a href="{{ route('walikelas.rekap.export', ['periode' => $periode]) }}" class="btn btn-success fw-semibold px-3">
            <i class="fa-solid fa-file-excel me-1"></i> Unduh Excel
        </a>
        <button type="button" class="btn btn-success fw-semibold px-3" onclick="window.print()">
            <i class="fa-solid fa-print me-1"></i> Cetak Laporan
        </button>
    </div>
</div>

<form action="{{ route('walikelas.rekap') }}" method="GET" class="card card-stat p-3 bg-white mb-4 no-print">
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold text-muted mb-1" for="filterBulan">Pilih Bulan</label>
            <select name="bulan" id="filterBulan" class="form-select form-select-sm" required>
                @foreach ($daftarBulan as $nomor => $namaBulan)
                    <option value="{{ $nomor }}" {{ $bulan === $nomor ? 'selected' : '' }}>{{ $namaBulan }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold text-muted mb-1" for="filterTahun">Pilih Tahun</label>
            <select name="tahun" id="filterTahun" class="form-select form-select-sm" required>
                @foreach ($daftarTahun as $tahunOpsi)
                    <option value="{{ $tahunOpsi }}" {{ $tahun === $tahunOpsi ? 'selected' : '' }}>{{ $tahunOpsi }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold py-2" style="background-color: #1b3167;">Terapkan Filter</button>
        </div>
    </div>
</form>

<div class="card card-stat p-4 bg-white">
    <h5 class="fw-bold mb-3">Rekapitulasi Kehadiran — {{ $periode }}</h5>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead class="table-light small text-muted">
                <tr>
                    <th>NAMA SISWA</th>
                    <th>NISN</th>
                    <th>HADIR</th>
                    <th>TERLAMBAT</th>
                    <th>DISPEN</th>
                    <th>IZIN</th>
                    <th>SAKIT</th>
                    <th>ALPA</th>
                    <th>% KEHADIRAN</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rekapRows as $row)
                <tr>
                    <td><strong>{{ $row['siswa']->nama_lengkap }}</strong></td>
                    <td>{{ $row['siswa']->nisn }}</td>
                    <td>{{ $row['hadir'] }}</td>
                    <td>{{ $row['terlambat'] }}</td>
                    <td>{{ $row['dispen'] }}</td>
                    <td>{{ $row['izin'] }}</td>
                    <td>{{ $row['sakit'] }}</td>
                    <td>{{ $row['alpa'] }}</td>
                    <td><span class="badge bg-primary bg-opacity-15 text-primary px-2 py-1">{{ $row['persentase'] }}</span></td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="text-center text-muted py-3">Belum ada data siswa.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
