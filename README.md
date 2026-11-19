# SIKOR — Sistem Informasi Kas Organisasi Mahasiswa

Aplikasi web untuk mengelola kas organisasi mahasiswa secara digital, transparan, dan akurat: pemasukan, pengeluaran, saldo, laporan keuangan, anggota, serta dokumentasi kegiatan.

Proyek akhir bootcamp GCI — Laravel 13, Blade, Tailwind CSS 4, MySQL.

## Fitur Utama

- Autentikasi dengan dua role: **Admin** dan **Bendahara** (nilai DB: `admin` / `user`), termasuk middleware role dan proteksi akun nonaktif.
- Manajemen anggota: CRUD, cari, filter status, pagination; anggota bertransaksi hanya dinonaktifkan, tidak dihapus.
- Manajemen kategori pemasukan/pengeluaran dengan proteksi hapus jika sudah dipakai.
- Pemasukan & pengeluaran: CRUD, upload bukti, filter, nomor transaksi otomatis, pembatalan via status `cancelled` (bukan hapus).
- Perhitungan saldo agregat dari transaksi aktif — tidak disimpan sebagai kolom, pengeluaran tidak boleh membuat saldo negatif.
- Dokumentasi kegiatan: CRUD kegiatan, upload foto/dokumen, relasi ke transaksi.
- Dashboard: statistik, grafik pemasukan vs pengeluaran (Chart.js), riwayat transaksi terbaru.
- Laporan keuangan: filter periode/kategori, cetak, export PDF dan Excel.
- Manajemen pengguna (admin) dan activity log.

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

- PHP 8.3+ dan Composer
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
php artisan migrate:fresh --seed   # reset data + isi data demo
php artisan test                   # jalankan test suite
npm run dev                        # Vite dev server (saat mengembangkan UI)
```

## Struktur Proyek

```
app/
├── Http/Controllers/      # controller per modul
├── Http/Requests/         # validasi Form Request
├── Http/Middleware/       # middleware role
├── Models/                # 8 model Eloquent + relasi
└── Services/              # BalanceService, TransactionNumberService
database/
├── migrations/            # 8 migration
├── factories/             # 8 factory
└── seeders/               # UsersSeeder, CategoriesSeeder, DemoSeeder
resources/views/           # Blade: layouts, components, halaman per modul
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

Fase 1–4 selesai (analisis, desain, setup, database); Fase 10 testing berjalan. Progres terkini selalu diperbarui di [docs/ROADMAP.md](docs/ROADMAP.md).

## Tim

| Anggota | Peran | Fase |
|---|---|---|
| Anggota 1 | Backend & Database | 3, 4, 10 |
| Anggota 2 | Auth & Master Data | 5, 6 |
| Anggota 3 | Financial Transaction | 7 |
| Anggota 4 | Frontend & Reporting | 8, 9, 11 |
