# SIKOR — Sistem Informasi Kas Organisasi Mahasiswa

Aplikasi web untuk mengelola kas organisasi mahasiswa secara digital, transparan, dan akurat: pemasukan, pengeluaran, saldo, laporan keuangan, anggota, serta dokumentasi kegiatan.

Proyek akhir bootcamp GCI — Laravel 13, Blade, Tailwind CSS 4, MySQL.

Proyek ini dikembangkan oleh **Difak Juhaidi, Ermawati, Gusmila Azzahra, dan Habibi**.

## Fitur Utama

### Tersedia dalam integrasi awal (2026-11-23)

- Login/logout untuk role **Admin** dan **Bendahara** (nilai database: `admin` / `user`), termasuk penolakan akun nonaktif.
- Middleware role untuk halaman anggota, kategori, dan manajemen pengguna admin.
- CRUD anggota dengan pencarian, filter status, pagination, dan penonaktifan anggota yang sudah memiliki transaksi.
- CRUD kategori pemasukan/pengeluaran dengan perlindungan penghapusan jika sudah dipakai transaksi.
- Manajemen akun admin/bendahara: tambah, ubah role/status, reset password, dan nonaktifkan akun.
- Activity log untuk login dan perubahan data auth/master, dengan halaman riwayat khusus admin.
- CRUD pemasukan/pengeluaran dengan filter tanggal/kategori/status/pencarian, nomor transaksi otomatis, upload bukti, pembatalan bermodal, perhitungan saldo dari transaksi aktif, serta riwayat perubahan.

Fitur-fitur di atas sudah terhubung ke route dan halaman Blade. Regresi penuh terakhir lulus 79/79 test; validasi menggunakan Form Request. Route `/dashboard` sementara mengarahkan pengguna ke daftar anggota sampai dashboard statistik dibangun.

### Dalam pengembangan

- Dokumentasi kegiatan, dashboard, laporan, serta export PDF/Excel.

## Teknologi

| Komponen | Versi / Keterangan |
|---|---|
| PHP | ≥ 8.3 (dikembangkan di 8.5) |
| Framework | Laravel 13 |
| Frontend | Blade, Tailwind CSS 4, Vite, Chart.js |
| Database | MySQL / MariaDB (XAMPP) |
| Testing | PHPUnit |
| Export | `barryvdh/laravel-dompdf`, `maatwebsite/excel` (Fase 9) |

## Persyaratan

- PHP 8.5 dan Composer
- Node.js + npm
- Git
- MySQL (XAMPP) — buat database `sikor`

## Instalasi & Menjalankan

```powershell
git clone https://github.com/callmeje3/Projek_Akhir_SIKOR.git
cd Projek_Akhir_SIKOR

composer install
npm install

copy .env.example .env
php artisan key:generate

# Sesuaikan .env:
# DB_CONNECTION=mysql
# DB_DATABASE=sikor
# DB_USERNAME=root
# DB_PASSWORD=

php artisan migrate --seed
npm run build
php artisan serve
```

Buka http://localhost:8000.

### Akun Demo

| Role | Email | Password |
|---|---|---|
| Admin | `admin@sikor.test` | `admin123` |
| Bendahara | `bendahara@sikor.test` | `bendahara123` |

### Perintah Berguna

```powershell
php artisan migrate:fresh --seed   # reset data + isi data awal (akun & kategori)
php artisan test                   # jalankan test suite
npm run dev                        # Vite dev server (saat mengembangkan UI)
```

## Struktur Proyek

```
app/
├── Http/Controllers/      # controller per modul, termasuk activity log
├── Http/Requests/         # validasi auth dan master data
├── Http/Middleware/       # middleware role
├── Models/                # 8 model Eloquent + relasi
└── Services/              # BalanceService, TransactionNumberService
database/
├── migrations/            # 8 migration
├── factories/             # 8 factory
└── seeders/               # UsersSeeder, CategoriesSeeder
resources/views/           # Blade: login, layout, anggota, kategori, pengguna, activity log, error
routes/web.php             # seluruh route web
```

## Status Proyek

Per 2026-12-08, Fase 1–7 selesai dan teruji; Anggota 4 dapat mulai Fase 8. Fase 10 tetap berjalan: regresi penuh terakhir lulus 79/79 test (308 assertions).

## Tim

| Anggota | Peran | Fase |
|---|---|---|
| Difak Juhaidi | Backend & Database | 3, 4, 10 |
| Habibi | Auth & Master Data | 5, 6 |
| Gusmila Azzahra | Financial Transaction | 7 |
| Ermawati | Frontend & Reporting | 8, 9, 11 |
