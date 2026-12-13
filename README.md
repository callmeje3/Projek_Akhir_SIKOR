# SIKOR — Sistem Informasi Kas Organisasi Mahasiswa

Aplikasi web untuk mengelola kas organisasi mahasiswa secara digital, transparan, dan akurat: pemasukan, pengeluaran, saldo, laporan keuangan, anggota, serta dokumentasi kegiatan.

Proyek akhir bootcamp GCI — Laravel 13, Blade, Tailwind CSS 4, MySQL.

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

Aturan bisnis lengkap ada di [docs/PRD.md](docs/PRD.md).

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
docs/                      # dokumentasi proyek
```

## Dokumentasi

| Dokumen | Isi |
|---|---|
| [docs/ROADMAP.md](docs/ROADMAP.md) | Status 12 fase, milestone, checklist penilaian, rencana route, riwayat progres |
| [docs/PRD.md](docs/PRD.md) | Kebutuhan produk, role, aturan bisnis, acceptance criteria |
| [docs/DATABASE.md](docs/DATABASE.md) | ERD, struktur tabel, relasi, seeder |
| [docs/DESIGN.md](docs/DESIGN.md) | Design tokens, layout, komponen Blade, checklist UI |
| [docs/TESTING.md](docs/TESTING.md) | Skenario uji (T-A01 dst) dan hasil pengujian |
| [docs/TEAM.md](docs/TEAM.md) | Onboarding, alur git, pembagian tugas tim |

## Status Proyek

Per 2026-12-08, Fase 1–7 selesai dan teruji; Anggota 4 dapat mulai Fase 8. Fase 10 tetap berjalan: regresi penuh terakhir lulus 79/79 test (308 assertions). Progres terkini selalu diperbarui di [docs/ROADMAP.md](docs/ROADMAP.md).

## Tim

| Anggota | Peran | Fase |
|---|---|---|
| Anggota 1 Difak Juhaidi | Backend & Database | 3, 4, 10 |
| Anggota 2 Habibi | Auth & Master Data | 5, 6 |
| Anggota 3 Gusmila | Financial Transaction | 7 |
| Anggota 4 Erma wati| Frontend & Reporting | 8, 9, 11 |
