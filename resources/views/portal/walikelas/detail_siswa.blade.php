@extends('layouts.walikelas')
@section('title', 'Detail Siswa Binaan')
@section('content')
<div class="mb-4">
    <h3 class="fw-bold text-dark">Detail Siswa Binaan</h3>
    <p class="text-muted small">Kelas {{ $kelas }} — persentase kehadiran bulan ini: <span class="fw-bold text-primary">{{ $persentase === null ? '-' : number_format($persentase, 1).'%' }}</span></p>
</div>

<div class="card card-stat p-4 bg-white mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h5 class="fw-bold mb-1">{{ $siswa->nama_lengkap }}</h5>
            <small class="text-muted">NISN: {{ $siswa->nisn }} | {{ $siswa->kelas }} | {{ $siswa->jenis_kelamin }} | {{ $siswa->no_hp ?? '-' }}</small>
        </div>
        <a href="{{ route('walikelas.dashboard') }}" class="btn btn-sm btn-outline-primary px-3">Kembali ke Dashboard</a>
    </div>
</div>

<div class="row g-2 mb-4">
    @foreach ([
        'Hadir' => $statistik->get(\App\Models\Presensi::STATUS_HADIR, 0),
        'Terlambat' => $statistik->get(\App\Models\Presensi::STATUS_TERLAMBAT, 0),
        'Dispen' => $statistik->get(\App\Models\Presensi::STATUS_DISPEN, 0),
        'Izin' => $statistik->get(\App\Models\Presensi::STATUS_IZIN, 0),
        'Sakit' => $statistik->get(\App\Models\Presensi::STATUS_SAKIT, 0),
        'Alpa' => $statistik->get(\App\Models\Presensi::STATUS_ALPA, 0),
        'Pulang Cepat' => $statistik->get(\App\Models\Presensi::STATUS_PULANG_CEPAT, 0),
    ] as $label => $jumlah)
        <div class="col-6 col-md">
            <div class="card card-stat p-2 bg-white text-center border">
                <small class="text-muted" style="font-size: 10px;">{{ strtoupper($label) }}</small>
                <h5 class="fw-bold text-primary mb-0">{{ $jumlah }}</h5>
            </div>
        </div>
    @endforeach
</div>

<div class="card card-stat p-4 bg-white">
    <h5 class="fw-bold mb-3">Presensi Terakhir</h5>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead class="table-light small text-muted">
                <tr>
                    <th>TANGGAL</th>
                    <th>JAM MASUK</th>
                    <th>JAM PULANG</th>
                    <th>STATUS</th>
                    <th>SELFIE</th>
                </tr>
            </thead>
            <tbody>
                @forelse($presensis as $presensi)
                <tr>
                    <td><strong>{{ $presensi->tgl_presensi }}</strong></td>
                    <td>{{ $presensi->jam_masuk ?? '-' }}</td>
                    <td>{{ $presensi->jam_pulang ?? '-' }}</td>
                    <td><span class="badge {{ $presensi->badgeClass() }} px-2 py-1">{{ $presensi->labelStatus() }}</span></td>
                    <td>
                        @if($presensi->foto_selfie)
                            <img src="{{ asset('storage/uploads/'.$presensi->foto_selfie) }}" alt="Selfie {{ $presensi->tgl_presensi }}" style="width: 44px; height: 44px; object-fit: cover;" class="rounded">
                        @else
                            -
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center text-muted py-3">Belum ada data presensi.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
