@extends('layouts.operator')
@section('title', 'Audit Log')
@section('content')
<div class="mb-4">
    <h3 class="fw-bold text-dark">Audit Log</h3>
    <p class="text-muted small">Riwayat 100 aktivitas terakhir: pengajuan izin dan keputusan approval.</p>
</div>

<div class="card card-stat p-4 bg-white">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead class="table-light small text-muted">
                <tr>
                    <th>WAKTU</th>
                    <th>AKTOR</th>
                    <th>AKSI</th>
                    <th>SUBJEK</th>
                    <th>DETAIL</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                <tr>
                    <td class="small text-nowrap">{{ $log->created_at->format('d/m/Y H:i') }}</td>
                    <td class="small">{{ $log->user?->name ?? 'Sistem' }}</td>
                    <td>
                        <span class="badge {{ str_contains($log->action, 'approval') ? 'bg-primary bg-opacity-15 text-primary' : 'bg-secondary bg-opacity-15 text-secondary' }} px-2 py-1">
                            {{ $log->action }}
                        </span>
                    </td>
                    <td class="small">
                        {{ $log->subject_type ? class_basename($log->subject_type).' #'.$log->subject_id : '-' }}
                    </td>
                    <td class="small text-muted">
                        {{ collect($log->metadata ?? [])->map(fn ($nilai, $kunci) => $kunci.': '.$nilai)->implode(' | ') ?: '-' }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center text-muted py-3">Belum ada aktivitas tercatat.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
