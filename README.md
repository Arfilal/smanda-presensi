# Presensi

> Sistem Presensi Digital berbasis Web dan Mobile-First UI yang dikembangkan menggunakan **Laravel 13**, **Bootstrap 5**, dan **MySQL**. Sistem ini dirancang untuk mendukung manajemen kehadiran siswa secara real-time dengan verifikasi geofencing GPS, swafoto wajah (*selfie*), serta manajemen multi-role yang terintegrasi.

---

## Hak Akses (Multi-Role RBAC)

Sistem ini memiliki 5 level peran (*role*) utama yang saling terhubung secara *real-time*:

1. **Operator**: Mengelola master data pengguna dan siswa, pemetaan guru mapel dan wali kelas, jadwal presensi khusus, hari libur, kenaikan kelas/kelulusan/mutasi massal, serta akun multi-role dan berstatus pensiun/mutasi.
2. **Kesiswaan**: Menyetujui atau menolak pengajuan dispensasi (*dispen*) siswa, memantau dashboard per tanggal, grafik tren mingguan, dan Rekap Global semua kelas (termasuk export absensi).
3. **Wali Kelas**: Menyetujui atau menolak permohonan izin pribadi dan sakit siswa kelas binaan, memantau statistik dan persentase kehadiran, serta mencetak dan mengekspor rekap absensi bulanan kelas binaannya.
4. **Guru Mapel**: Memverifikasi kehadiran fisik siswa di kelas (Di Kelas/Bolos/Hadir Manual) dan membandingkannya dengan status presensi GPS.
5. **Siswa**: Melakukan presensi harian via GPS & kamera depan (*swafoto*), mengajukan izin/sakit/dispen dengan bukti dokumen, melihat statistik dan histori kehadiran, memperbesar foto selfie, serta mengelola profil.

### Real-time

Seluruh halaman utama memperbarui datanya melalui *polling* `fetch` setiap 30 detik (tanpa WebSocket/Reverb), misalnya status presensi siswa, keputusan approval, verifikasi KBM guru, rekap kesiswaan, sampai tabel master data operator.

---

## Tech Stack

* **Framework Backend**: Laravel 13 (PHP ^8.3)
* **Database**: MySQL / MariaDB (Eloquent ORM)
* **Frontend UI**: Bootstrap 5, FontAwesome 6, Chart.js, Custom Mobile-Responsive Layout
* **Fitur Utama**:
  * Geofencing Lokasi GPS (radius dari titik sekolah)
  * *Live Webcam Face Capture* (swafoto wajah)
  * Sistem Approval Berjenjang (Kesiswaan & Wali Kelas) dengan bukti dokumen
  * Sinkronisasi waktu server (WIB) dan penandaan Alpa otomatis via scheduler
  * Rekap & export absensi bulanan format spreadsheet (`.xls`) per kelas
  * Audit log internal untuk seluruh aksi pengajuan dan approval

---

## Panduan Instalasi & Menjalankan Project

Ikuti langkah-langkah di bawah ini untuk menjalankan project ini di komputer lokal Anda:

### Persyaratan

* PHP ^8.3 dengan ekstensi bawaan Laravel
* Composer
* Node.js dan npm
* MySQL / MariaDB yang sedang berjalan

### 1. Kloning Repository

Buka terminal/command prompt, lalu jalankan perintah berikut:

```bash
git clone https://github.com/Arfilal/smanda-presensi.git
cd smanda-presensi
```

### 2. Install Dependensi

```bash
composer install
npm install
```

### 3. Siapkan File Environment

```bash
cp .env.example .env
php artisan key:generate
```

Pada Windows PowerShell, gunakan `Copy-Item .env.example .env` sebagai pengganti `cp`.

Lalu buat database kosong di MySQL, misalnya `smanda_presensi`, dan sesuaikan `.env` (bagian MySQL di `.env.example` masih terkomentari):

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=smanda_presensi
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Migrasi & Seed Data Awal

```bash
php artisan migrate
php artisan db:seed
php artisan storage:link
```

Perintah pertama membuat seluruh tabel. `php artisan db:seed` menjalankan `DatabaseSeeder` (akun operator, kesiswaan, wali kelas, guru mapel, dan satu siswa contoh). Untuk data demo lengkap (5 siswa, statistik Desember 2026, mapping, dan verifikasi KBM), jalankan juga:

```bash
php artisan db:seed --class=DummyDataSeeder --no-interaction
```

Seeder data demo bersifat *idempotent* dan aman dijalankan ulang.

### 5. Build Frontend

```bash
npm run build
```

### 6. Jalankan Aplikasi

Buka **dua terminal**:

Terminal 1 — server web:

```bash
php artisan serve
```

Terminal 2 — scheduler (wajib agar penandaan Alpa otomatis berjalan):

```bash
php artisan schedule:work
```

Lalu buka http://127.0.0.1:8000 dan login. Gunakan `127.0.0.1`/`localhost` — kamera dan GPS pada browser hanya bekerja pada konteks aman (`localhost` atau HTTPS).

---

## Konfigurasi Presensi

Pengaturan geofencing dan toleransi waktu berada di `config/presensi.php` dan dapat ditimpa melalui `.env`:

| Variabel | Default | Keterangan |
| --- | --- | --- |
| `PRESENSI_SEKOLAH_LAT` | `-7.6864444` | Latitude titik sekolah |
| `PRESENSI_SEKOLAH_LONG` | `109.0359562` | Longitude titik sekolah |
| `PRESENSI_RADIUS_METER` | `50` | Radius maksimal presensi (meter) |
| `PRESENSI_TOLERANSI_TERLAMBAT` | `75` | Toleransi menit setelah jam masuk |
| `PRESENSI_TOLERANSI_PULANG_CEPAT` | `15` | Selisih menit sebelum jam pulang yang menjadi "pulang cepat" |
| `PRESENSI_MAX_FOTO_KB` | `2048` | Ukuran maksimal foto selfie (KB) |

Jam presensi normal adalah **06:00–16:00** (WIB), dapat ditimpa per tanggal melalui menu Jadwal Presensi operator. Hari libur dan akhir pekan tidak menghasilkan catatan Alpa.

---

## Akun Demo

> ⚠️ Password `password` hanya untuk dicoba di lokal. Jangan pernah memakai akun demo di server production — ganti password setelah login pertama pemakaian nyata.

| Role | Email | Password |
| --- | --- | --- |
| Operator | `operator@smanda.com` | `password` |
| Kesiswaan | `kesiswaan.demo@smanda.com` | `password` |
| Wali Kelas (X MIPA 1) | `walikelas1@smanda.com` | `password` |
| Wali Kelas (X MIPA 2) | `walikelas2@smanda.com` | `password` |
| Guru Mapel (X MIPA 1 & 2) | `gurumapel1@smanda.com` | `password` |
| Guru Mapel (X MIPA 1) | `gurumapel2@smanda.com` | `password` |
| Guru Mapel | `ahmadfauzi@smanda.com` | `password` |
| Siswa (X MIPA 1) | `andi@smanda.com` | `password` |
| Siswa (X MIPA 1) | `bunga@smanda.com` | `password` |
| Siswa (X MIPA 1) | `citra@smanda.com` | `password` |
| Siswa (X MIPA 2) | `dimas@smanda.com` | `password` |
| Siswa (X MIPA 2) | `eka@smanda.com` | `password` |

Akun operator, kesiswaan lama, wali kelas lama, dan Andi dibuat oleh `DatabaseSeeder`; siswa, wali, guru, dan kesiswaan demo di atas dibuat oleh `DummyDataSeeder`. Pada database lama yang sudah terlanjur ada, seeder tidak mengubah password akun yang sudah ada.

---

## Pengujian

```bash
php artisan test --compact
vendor/bin/pint --dirty --format agent
```

Suite saat ini berisi **84 test** (fitur presensi, geofencing, pengajuan & approval, audit log, polling status tiap role, export, status siswa, dan multi-role).

---

## Troubleshooting

* **`Unable to locate file in Vite manifest`** — jalankan `npm run build` (produksi) atau `npm run dev` (pengembangan). Tampilan portal sendiri memakai Bootstrap dari CDN, jadi Vite hanya diperlukan halaman welcome bawaan.
* **Kamera/GPS tidak berfungsi** — akses hanya lewat `localhost`/`127.0.0.1` atau HTTPS, dan izinkan izin Lokasi & Kamera pada browser.
* **Presensi ditolak di luar radius** — koordinat sekolah di `config/presensi.php` mungkin perlu disesuaikan dengan titik absensi sebenarnya; radius default 50 meter.
* **Alpa tidak terbentuk** — pastikan terminal `php artisan schedule:work` sedang berjalan.
* **Foto selfie/bukti tidak tampil** — jalankan `php artisan storage:link` sekali setelah setup.

---

## Struktur Project (inti)

* `app/Http/Controllers/` — controller per portal: `SiswaController`, `WaliKelasController`, `KesiswaanController`, `GuruMapelController`, `OperatorController`, `AuthController`.
* `app/Models/` — `Presensi` (logika jadwal, status, sinkronisasi izin/alpa), `PengajuanIzin`, `RekapKbm`, `MappingGuru`, `MappingWaliKelas`, `AuditLog`, `User` (multi-role).
* `app/Support/AbsensiExcel.php` — builder matriks absensi untuk export `.xls` wali kelas dan kesiswaan.
* `config/presensi.php` — koordinat, radius, dan toleransi presensi.
* `database/seeders/DummyDataSeeder.php` — data demo multi-role.
* `tests/Feature/` — test fitur per alur (presensi, approval, polling, export, master data).
