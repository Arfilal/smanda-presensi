@extends('layouts.operator')
@section('title', 'Edit Akun Pengguna')
@section('content')
<div class="mb-4">
    <h3 class="fw-bold text-dark">Edit Akun Pengguna</h3>
    <p class="text-muted small">Perbarui identitas dan peran akun #{{ $user->id }}.</p>
</div>

<div class="card card-stat p-4 bg-white">
    <form action="{{ route('operator.users.update', $user->id) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="mb-3">
            <label class="form-label small fw-semibold" for="name">Nama Lengkap</label>
            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" class="form-control" maxlength="50" required>
            @error('name')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label small fw-semibold" for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" class="form-control" required>
            @error('email')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label small fw-semibold" for="password">Password Baru <span class="text-muted fw-normal">(kosongkan bila tidak diubah)</span></label>
            <input type="password" id="password" name="password" class="form-control" minlength="6" autocomplete="new-password">
            @error('password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label small fw-semibold" for="status_akun">Status Akun</label>
            <select id="status_akun" name="status_akun" class="form-select" required>
                <option value="aktif" {{ old('status_akun', $user->status_akun ?? 'aktif') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                <option value="pensiun_mutasi" {{ old('status_akun', $user->status_akun ?? 'aktif') === 'pensiun_mutasi' ? 'selected' : '' }}>Pensiun / Mutasi (login diblokir)</option>
            </select>
            @error('status_akun')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>
        <div class="mb-4">
            <span class="form-label small fw-semibold d-block">Role / Akses (bisa lebih dari satu)</span>
            @foreach ($roles as $role)
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" name="roles[]" id="role-{{ $role }}" value="{{ $role }}" {{ in_array($role, old('roles', $rolesTerpilih)) ? 'checked' : '' }}>
                    <label class="form-check-label" for="role-{{ $role }}">{{ ucfirst(str_replace('_', ' ', $role)) }}</label>
                </div>
            @endforeach
            @error('roles')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            @error('roles.*')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>
        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary fw-semibold px-4" style="background-color: #1b3167;">Simpan Perubahan</button>
            <a href="{{ route('operator.users') }}" class="btn btn-outline-secondary px-4">Kembali</a>
        </div>
    </form>
</div>
@endsection
