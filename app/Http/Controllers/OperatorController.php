<?php

namespace App\Http\Controllers;

use App\Models\HariLibur;
use App\Models\MappingGuru;
use App\Models\MappingWaliKelas;
use App\Models\PengaturanJam;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OperatorController extends Controller
{
    // 1. Dashboard Operator
    public function dashboard()
    {
        $totalUsers = User::count();
        $totalSiswa = Siswa::count();
        $totalGuruMapel = $this->queryPemilikRole('guru_mapel')->count();
        $totalRombel = Siswa::distinct('kelas')->count('kelas');
        $logs = MappingGuru::with('user')->latest()->take(5)->get();

        return view('portal.operator.dashboard', compact('totalUsers', 'totalSiswa', 'totalGuruMapel', 'totalRombel', 'logs'));
    }

    // 2. Master Data Users
    public function users(Request $request)
    {
        $q = $request->query('q', '');
        $roleAktif = $request->query('role', '');

        if (! in_array($roleAktif, ['siswa', 'guru_mapel', 'wali_kelas', 'kesiswaan', 'operator'], true)) {
            $roleAktif = '';
        }

        $statusAkunAktif = $request->query('status_akun') === 'pensiun_mutasi' ? 'pensiun_mutasi' : '';

        $users = $this->queryUsers($request)->orderBy('id')->get();

        $roles = ['siswa', 'guru_mapel', 'wali_kelas', 'kesiswaan', 'operator'];

        return view('portal.operator.users', compact('users', 'q', 'roleAktif', 'statusAkunAktif', 'roles'));
    }

    public function storeUser(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:50',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:6',
            'role' => 'required|in:siswa,guru_mapel,wali_kelas,kesiswaan,operator',
        ]);

        $userBaru = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
        ]);

        $userBaru->userRoles()->create(['role' => $request->role]);

        return back()->with('success', 'Akun pengguna berhasil ditambahkan.');
    }

    public function editUser($id)
    {
        $user = User::findOrFail($id);
        $roles = ['siswa', 'guru_mapel', 'wali_kelas', 'kesiswaan', 'operator'];
        $rolesTerpilih = $user->daftarRole();

        return view('portal.operator.users_edit', compact('user', 'roles', 'rolesTerpilih'));
    }

    public function updateUser(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:50',
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => 'nullable|string|min:6',
            'status_akun' => 'required|in:aktif,pensiun_mutasi',
            'roles' => 'required|array|min:1',
            'roles.*' => 'required|in:siswa,guru_mapel,wali_kelas,kesiswaan,operator',
        ]);

        $urutanPrioritas = ['operator', 'kesiswaan', 'wali_kelas', 'guru_mapel', 'siswa'];
        $rolesTerpilih = collect($validated['roles'])->unique()->values();

        $roleUtama = collect($urutanPrioritas)->first(
            fn (string $role) => $rolesTerpilih->contains($role)
        ) ?? $rolesTerpilih->first();

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $roleUtama,
            'status_akun' => $validated['status_akun'],
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        DB::transaction(function () use ($user, $data, $rolesTerpilih) {
            $user->update($data);
            $user->userRoles()->delete();
            $rolesTerpilih->each(fn (string $role) => $user->userRoles()->create(['role' => $role]));
        });

        return redirect()->route('operator.users')->with('success', 'Akun pengguna berhasil diperbarui.');
    }

    // 3. Master Data Siswa
    public function siswa(Request $request)
    {
        $tabAktif = $request->query('status_siswa', Siswa::STATUS_AKTIF);

        if (! in_array($tabAktif, [Siswa::STATUS_AKTIF, Siswa::STATUS_LULUS, Siswa::STATUS_MUTASI], true)) {
            $tabAktif = Siswa::STATUS_AKTIF;
        }

        $siswas = Siswa::with('user')->where('status_siswa', $tabAktif)->orderBy('nama_lengkap')->get();

        $kelasList = Siswa::distinct()->orderBy('kelas')->pluck('kelas');

        return view('portal.operator.siswa', compact('siswas', 'tabAktif', 'kelasList'));
    }

    public function naikKelasMassal(Request $request)
    {
        $validated = $request->validate([
            'kelas_asal' => 'required|string',
            'kelas_tujuan' => 'required|string|max:50',
            'pengecualian_nisn' => 'nullable|string',
        ]);

        $pengecualian = $this->parseNisn($validated['pengecualian_nisn'] ?? null);

        $jumlah = DB::transaction(function () use ($validated, $pengecualian) {
            return Siswa::where('kelas', $validated['kelas_asal'])
                ->aktif()
                ->when($pengecualian !== [], fn ($q) => $q->whereNotIn('nisn', $pengecualian))
                ->update(['kelas' => $validated['kelas_tujuan']]);
        });

        return back()->with('success', $jumlah.' siswa naik kelas ke '.$validated['kelas_tujuan'].'.');
    }

    public function luluskanMassal(Request $request)
    {
        $validated = $request->validate([
            'kelas_lulus' => 'required|string',
            'pengecualian_nisn' => 'nullable|string',
        ]);

        if (! str_starts_with(strtoupper($validated['kelas_lulus']), 'XII')) {
            throw ValidationException::withMessages([
                'kelas_lulus' => 'Kelulusan massal hanya untuk kelas 12 (XII).',
            ]);
        }

        $pengecualian = $this->parseNisn($validated['pengecualian_nisn'] ?? null);

        $jumlah = DB::transaction(function () use ($validated, $pengecualian) {
            return Siswa::where('kelas', $validated['kelas_lulus'])
                ->aktif()
                ->when($pengecualian !== [], fn ($q) => $q->whereNotIn('nisn', $pengecualian))
                ->update(['status_siswa' => Siswa::STATUS_LULUS]);
        });

        return back()->with('success', $jumlah.' siswa kelas '.$validated['kelas_lulus'].' diluluskan.');
    }

    public function mutasiSiswa(Request $request)
    {
        $validated = $request->validate([
            'nisn' => 'required|string|exists:siswas,nisn',
            'status_mutasi' => 'required|in:mutasi',
        ]);

        Siswa::where('nisn', $validated['nisn'])->update(['status_siswa' => Siswa::STATUS_MUTASI]);

        return back()->with('success', 'Siswa dengan NISN '.$validated['nisn'].' dipindahkan ke status mutasi.');
    }

    // 4. Mapping Guru Mapel
    public function mappingGuru()
    {
        $gurus = $this->queryPemilikRole('guru_mapel')->orderBy('name')->get();
        $mappings = MappingGuru::with('user')->get();

        return view('portal.operator.mapping_guru', compact('gurus', 'mappings'));
    }

    public function storeMappingGuru(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'nama_kelas' => [
                'required',
                'string',
                Rule::unique('mapping_guru', 'nama_kelas')->where('user_id', $request->input('user_id')),
            ],
        ]);

        if (! User::findOrFail($validated['user_id'])->hasRole('guru_mapel')) {
            throw ValidationException::withMessages([
                'user_id' => 'Pengguna yang dipilih tidak memiliki role guru mapel.',
            ]);
        }

        MappingGuru::create($validated);

        return back()->with('success', 'Relasi Guru Mapel berhasil ditambahkan.');
    }

    public function destroyMappingGuru($id)
    {
        MappingGuru::findOrFail($id)->delete();

        return back()->with('success', 'Relasi Guru Mapel berhasil diputus.');
    }

    // 5. Mapping Wali Kelas
    public function mappingWali()
    {
        $walikelas = $this->queryPemilikRole('wali_kelas')->orderBy('name')->get();
        $mappings = MappingWaliKelas::with('user')->get();

        return view('portal.operator.mapping_wali', compact('walikelas', 'mappings'));
    }

    public function storeMappingWali(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'nama_kelas' => 'required|string|unique:mapping_wali_kelas,nama_kelas',
        ]);

        if (! User::findOrFail($validated['user_id'])->hasRole('wali_kelas')) {
            throw ValidationException::withMessages([
                'user_id' => 'Pengguna yang dipilih tidak memiliki role wali kelas.',
            ]);
        }

        MappingWaliKelas::create($validated);

        return back()->with('success', 'Relasi Wali Kelas berhasil ditambahkan.');
    }

    public function destroyMappingWali($id)
    {
        MappingWaliKelas::findOrFail($id)->delete();

        return back()->with('success', 'Relasi Wali Kelas berhasil diputus.');
    }

    // 6. Jadwal Presensi Khusus
    public function jadwal()
    {
        $jadwals = PengaturanJam::orderByDesc('tanggal')->get();

        return view('portal.operator.jadwal', compact('jadwals'));
    }

    public function storeJadwal(Request $request)
    {
        $validated = $request->validate([
            'tanggal' => 'required|date|unique:pengaturan_jam,tanggal',
            'jam_masuk' => 'required',
            'jam_pulang' => 'required',
            'keterangan' => 'nullable|string',
        ]);

        PengaturanJam::create($validated);

        return back()->with('success', 'Jadwal khusus berhasil disimpan.');
    }

    // 7. Hari Libur
    public function hariLibur()
    {
        $liburs = HariLibur::orderByDesc('tanggal')->get();

        return view('portal.operator.hari_libur', compact('liburs'));
    }

    public function storeHariLibur(Request $request)
    {
        $validated = $request->validate([
            'tanggal' => 'required|date|unique:hari_liburs',
            'keterangan' => 'required|string|max:50',
        ]);

        HariLibur::create($validated);

        return back()->with('success', 'Hari libur berhasil ditambahkan.');
    }

    public function destroyLibur($id)
    {
        HariLibur::findOrFail($id)->delete();

        return back()->with('success', 'Hari libur berhasil dihapus.');
    }

    public function status(Request $request)
    {
        $totalUsers = User::count();
        $totalSiswa = Siswa::count();
        $totalGuruMapel = $this->queryPemilikRole('guru_mapel')->count();
        $totalRombel = Siswa::distinct('kelas')->count('kelas');

        $logs = MappingGuru::with('user')->latest()->take(5)->get()
            ->map(fn (MappingGuru $mapping) => [
                'user_name' => $mapping->user?->name ?? '-',
                'user_id' => $mapping->user_id,
                'nama_kelas' => $mapping->nama_kelas,
                'aktif' => $mapping->user !== null && $mapping->user->role === 'guru_mapel',
            ])
            ->values()
            ->all();

        $users = $this->queryUsers($request)->orderBy('id')->get()
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'roles' => $user->daftarRole(),
                'status_akun' => $user->status_akun ?? 'aktif',
                'edit_url' => route('operator.users.edit', $user->id),
            ])
            ->values()
            ->all();

        $statusSiswaFilter = $request->query('status_siswa');

        $siswas = Siswa::orderBy('nama_lengkap')
            ->when(
                in_array($statusSiswaFilter, [Siswa::STATUS_AKTIF, Siswa::STATUS_LULUS, Siswa::STATUS_MUTASI], true),
                fn ($q) => $q->where('status_siswa', $statusSiswaFilter)
            )
            ->get()
            ->map(fn (Siswa $siswa) => [
                'id' => $siswa->id,
                'nama_lengkap' => $siswa->nama_lengkap,
                'nisn' => $siswa->nisn,
                'kelas' => $siswa->kelas,
                'jenis_kelamin' => $siswa->jenis_kelamin,
                'no_hp' => $siswa->no_hp,
                'status_siswa' => $siswa->status_siswa,
            ])
            ->values()
            ->all();

        $mappingsGuru = MappingGuru::with('user')->latest()->get()
            ->map(fn (MappingGuru $mapping) => [
                'id' => $mapping->id,
                'user_name' => $mapping->user?->name ?? '-',
                'user_email' => $mapping->user?->email ?? '-',
                'nama_kelas' => $mapping->nama_kelas,
                'delete_url' => route('operator.mapping.guru.destroy', $mapping->id),
            ])
            ->values()
            ->all();

        $mappingsWali = MappingWaliKelas::with('user')->latest()->get()
            ->map(fn (MappingWaliKelas $mapping) => [
                'id' => $mapping->id,
                'user_name' => $mapping->user?->name ?? '-',
                'user_email' => $mapping->user?->email ?? '-',
                'nama_kelas' => $mapping->nama_kelas,
                'delete_url' => route('operator.mapping.wali.destroy', $mapping->id),
            ])
            ->values()
            ->all();

        $jadwals = PengaturanJam::orderByDesc('tanggal')->get()
            ->map(fn (PengaturanJam $jadwal) => [
                'tanggal' => $jadwal->tanggal,
                'jam_masuk' => $jadwal->jam_masuk,
                'jam_pulang' => $jadwal->jam_pulang,
                'keterangan' => $jadwal->keterangan,
            ])
            ->values()
            ->all();

        $liburs = HariLibur::orderByDesc('tanggal')->get()
            ->map(fn (HariLibur $libur) => [
                'id' => $libur->id,
                'tanggal' => $libur->tanggal,
                'keterangan' => $libur->keterangan,
                'delete_url' => route('operator.libur.destroy', $libur->id),
            ])
            ->values()
            ->all();

        return response()->json([
            'totalUsers' => $totalUsers,
            'totalSiswa' => $totalSiswa,
            'totalGuruMapel' => $totalGuruMapel,
            'totalRombel' => $totalRombel,
            'logs' => $logs,
            'users' => $users,
            'siswas' => $siswas,
            'mappingsGuru' => $mappingsGuru,
            'mappingsWali' => $mappingsWali,
            'jadwals' => $jadwals,
            'liburs' => $liburs,
        ]);
    }

    private function queryUsers(Request $request)
    {
        $query = User::query();

        $role = $request->query('role', '');

        if (in_array($role, ['siswa', 'guru_mapel', 'wali_kelas', 'kesiswaan', 'operator'], true)) {
            $query->where(function ($constraints) use ($role) {
                $constraints->where('role', $role)
                    ->orWhereHas('userRoles', fn ($q) => $q->where('role', $role));
            });
        }

        if ($request->query('status_akun') === 'pensiun_mutasi') {
            $query->where('status_akun', 'pensiun_mutasi');
        }

        $q = trim((string) $request->query('q', ''));

        if ($q !== '') {
            $query->where(function ($constraints) use ($q) {
                $constraints->where('name', 'like', '%'.$q.'%')
                    ->orWhere('email', 'like', '%'.$q.'%');
            });
        }

        return $query;
    }

    private function queryPemilikRole(string $role)
    {
        return User::query()->where(function ($query) use ($role) {
            $query->where('role', $role)
                ->orWhereHas('userRoles', fn ($q) => $q->where('role', $role));
        });
    }

    private function parseNisn(?string $teks): array
    {
        if ($teks === null || trim($teks) === '') {
            return [];
        }

        return collect(preg_split('/[\s,;]+/', $teks))
            ->map(fn (string $nisn) => trim($nisn))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
