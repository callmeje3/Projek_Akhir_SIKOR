# ROADMAP.md — Progres & Rencana Pengembangan SIKOR

> File ini adalah **satu-satunya pusat progres proyek**. Status per 2026-12-10: Fase 1–9 selesai dan teruji; penyempurnaan area admin selesai; `feature/financial-report` sudah di-merge ke `main`; regresi 108/108 test lulus.
> Panduan tim & git: [TEAM.md](TEAM.md) · Aturan bisnis: [PRD.md](PRD.md) · Struktur DB: [DATABASE.md](DATABASE.md).

## 1. Peta 12 Fase

| Fase | Nama | Isi Pekerjaan | Status | Durasi (est.) | Dependensi |
|---|---|---|---|---|---|
| 1 | Requirement Analysis | PRD, fitur, role, aturan bisnis | ✅ Selesai (PRD.md) | — | — |
| 2 | System Design | ERD, database, UIUX, struktur folder | ✅ Selesai (DATABASE.md, DESIGN.md) | — | Fase 1 |
| 3 | Project Setup | Laravel, XAMPP, MySQL, Tailwind, Vite, repo GitHub | ✅ Selesai 2026-11-17 | — | Fase 2 |
| 4 | Database Development | Migration, model, relasi, factory, seeder | ✅ Selesai 2026-11-17 | — | Fase 3 |
| 5 | Authentication | Login, logout, middleware, role, activity log auth | ✅ Selesai 2026-11-23; skenario auth lulus | 2–3 hari | Fase 4 |
| 6 | Master Data | Anggota, kategori, manajemen pengguna | ✅ Selesai 2026-11-23; skenario master data lulus | 3–4 hari | Fase 5 |
| 7 | Financial Transactions | Pemasukan, pengeluaran, saldo, bukti, pembatalan | ✅ Selesai 2026-12-08; 17 test modul lulus | 4–5 hari | Fase 6 |
| 8 | Activity Management | Kegiatan, dokumentasi, relasi transaksi | ⬜ Belum | 2–3 hari | Fase 7 |
| 9 | Dashboard & Reporting | Statistik, grafik, laporan, export | ⬜ Belum | 3–4 hari | Fase 7–8 |
| 10 | Testing & Refinement | PHPUnit, security review, performance review, UI polish | 🔄 Berjalan — regresi 108/108 test lulus (2026-12-10) | 3–4 hari | Fase 9 |
| 11 | Documentation & Presentation | README, screenshot, demo, presentasi | ⬜ Belum | 2–3 hari | Fase 10 |
| 12 | Deployment (opsional) | Hosting online (bobot 0) | ⬜ Belum | 1–2 hari | Fase 11 |

## 2. Milestone Utama

| Milestone | Isi | Target |
|---|---|---|
| **M1 — Foundation** | Laravel terpasang, 8 tabel + seeder siap (Fase 3–4) | ✅ Tercapai |
| **M2 — Akses & Master** | Login 2 role, CRUD anggota/kategori/pengguna (Fase 5–6) | ✅ Tercapai 2026-11-23; 31 test modul lulus |
| **M3 — Inti Keuangan** | CRUD pemasukan/pengeluaran, saldo, bukti, cancel (Fase 7) | ✅ Tercapai 2026-12-08; 17 test modul lulus |
| **M4 — Fitur Lengkap** | Kegiatan, dashboard, grafik, laporan + export (Fase 8–9) | Setelah Fase 9 |
| **M5 — Siap Demo** | Test suite, UI polish, README + screenshot (Fase 10–11) | Sebelum presentasi |
| **M6 — Online** | Hosting (opsional, bobot 0) (Fase 12) | Opsional |

## 3. Alur Dependensi Antar Fase

```
FASE 3 (Setup) ✅
   └── FASE 4 (Database) ✅
          └── FASE 5 (Auth) ── FASE 6 (Master Data) ── FASE 7 (Transaksi)
                                   │                            │
                                   │                     ┌──────┴──────┐
                                   │                FASE 8 (Kegiatan)  FASE 9 (Dashboard/Laporan)
                                   │                            └──────┬──────┘
                                   │                      FASE 10 (Testing)
                                   │                            │
                                   │                      FASE 11 (Docs/Presentasi)
                                   │                            │
                                   │                      FASE 12 (Deploy, opsional)
```

## 4. Checklist Kriteria Penilaian Bootcamp (Target 100)

> Isi "Bukti" setelah implementasi benar-benar dilakukan & diuji. Jangan mencentang sebelum itu.

| # | Kriteria | Bobot | Bukti Implementasi | Status |
|---|---|---|---|---|
| 1 | Laravel versi ≥ 11 | 5 | `composer.json` → laravel/framework ^13.17, PHP 8.5.12 | ✅ |
| 2 | Routing & Controller rapi | 10 | routes/web.php — 41 route, controller per modul | ✅ |
| 3 | Blade templating | 10 | layout + view auth/master data/transaksi; dashboard & laporan belum | 🔄 |
| 4 | Database migration | 10 | database/migrations/* (8 migration) | ✅ |
| 5 | Minimal 4 tabel | 10 | 8 tabel di DB `sikor` (verifikasi query 2026-11-17) | ✅ |
| 6 | Factory & Seeder | 10 | 8 factory + UsersSeeder/CategoriesSeeder (migrate:fresh --seed OK) | ✅ |
| 7 | Model & Eloquent ORM | 10 | 8 model + relasi hasMany/belongsTo (app/Models/*) | ✅ |
| 8 | CRUD | 15 | anggota, kategori, pengguna, transaksi selesai; kegiatan belum | 🔄 |
| 9 | Form handling & validasi | 10 | app/Http/Requests/* — auth, master data, transaksi | ✅ |
| 10 | Auth + middleware, 2 jenis akun | 10 | role admin/user + middleware, diuji Fase 5 | ✅ |
| 11 | Query Builder (opsional) | 0 | laporan agregat (jika relevan) | ⬜ |
| 12 | Deploy (opsional) | 0 | — | ⬜ |

Ringkasan: kriteria #1–#2, #4–#7, #9–#10 sudah terpenuhi; #3 dan #8 berjalan (menunggu kegiatan/dashboard/laporan); #11–#12 opsional.

## 5. Rencana Route per Fase

> Semua route berbasis **web** (Blade), bukan REST API. Setelah diimplementasi, `routes/web.php` menjadi sumber kebenaran — perbarui tabel ini jika route berubah.

### Fase 5 — Authentication
| Method | URI | Nama | Middleware | Keterangan |
|---|---|---|---|---|
| GET | / | — | — | Redirect guest ke login; pengguna login ke dashboard |
| GET | /login | login | guest | Halaman login |
| POST | /login | login.store | guest | Proses login |
| POST | /logout | logout | auth, role:admin,user | Proses logout |

### Fase 5–7 — Halaman terproteksi (middleware: auth)
| Method | URI | Nama | Keterangan |
|---|---|---|---|
| GET | /dashboard | dashboard | Placeholder terproteksi; saat ini redirect ke daftar anggota sampai Fase 9 |
| GET | /members | members.index | daftar + search/filter/pagination |
| GET/POST | /members/create, /members | members.create/store | tambah |
| GET | /members/{id}, /members/{id}/edit | members.show/edit | detail & form edit |
| PUT/PATCH/DELETE | /members/{id} | members.update/destroy | ubah/nonaktif |
| GET/POST/PUT/PATCH/DELETE | /categories* | categories.* | CRUD kategori; tanpa halaman show; hapus ditolak jika sudah dipakai |
| GET | /transactions/income | income.index | daftar pemasukan + filter tanggal/kategori/status/cari |
| GET/POST | /transactions/income/create, /transactions/income | income.create/store | tambah pemasukan + upload bukti |
| GET | /transactions/income/{transaction} | income.show | detail, bukti, dan riwayat perubahan |
| GET | /transactions/income/{transaction}/edit | income.edit | form edit |
| PUT/PATCH | /transactions/income/{transaction} | income.update | ubah transaksi |
| DELETE | /transactions/income/{transaction} | income.destroy | hapus permanen + file bukti |
| POST | /transactions/income/{transaction}/cancel | income.cancel | batalkan (status cancelled) |
| (pola sama) | /transactions/expense* | expense.* | pengeluaran |

### Fase 8–9 — Kegiatan & Laporan
| Method | URI | Nama | Keterangan |
|---|---|---|---|
| GET/POST/PUT/DELETE | /activities* | activities.* | CRUD kegiatan |
| POST | /activities/{id}/documents | activities.documents | upload foto/dokumen |
| DELETE | /documents/{id} | documents.destroy | hapus dokumen |
| GET | /reports | reports.index | laporan + filter |
| GET | /reports/pdf, /reports/excel | reports.pdf/excel | export |

### Khusus admin (middleware: role:admin)
| Method | URI | Nama | Keterangan |
|---|---|---|---|
| GET/POST/PUT/PATCH/DELETE | /users* | users.* | CRUD akun; halaman show tidak tersedia; destroy menonaktifkan akun |
| PATCH | /users/{id}/reactivate | users.reactivate | aktifkan kembali akun nonaktif |
| GET | /activity-logs | activity-logs.index | log aktivitas + filter modul/aksi/pengguna/tanggal + pencarian |
| GET | /activity-logs/export | activity-logs.export | export CSV log aktivitas sesuai filter |
| GET | /admin | admin.index | pusat admin: ringkasan pengguna/anggota/kategori/log + akses cepat |

Catatan: semua mutasi (POST/PUT/DELETE) memakai CSRF token (`@csrf`). Validasi auth/master data/transaksi memakai Form Request. Route `/dashboard` menampilkan dashboard keuangan; pusat admin tersedia di `/admin`. Profil (`/profile`) dapat diakses kedua role. Transaksi (Fase 7), kegiatan (Fase 8), dan laporan (Fase 9) sudah diimplementasikan.

## 6. Fase 12 — Checklist Deployment (Opsional)

> Kriteria deployment bobot 0. Fokus utama tetap aplikasi lokal XAMPP yang benar.

- [ ] `APP_ENV=production`, `APP_DEBUG=false`
- [ ] `APP_KEY` unik, `APP_URL` benar
- [ ] Database production dibuat + `php artisan migrate --force`
- [ ] `php artisan storage:link` untuk file bukti/foto
- [ ] Cache config/route/view (`php artisan config:cache`, dst)
- [ ] `.env` tidak ikut ter-commit (cek `.gitignore`)
- [ ] Uji fungsi online: login, transaksi, upload, laporan

## 7. Aturan Menjalankan Fase

1. Satu fase dikerjakan satu anggota penanggung jawab (lihat [TEAM.md](TEAM.md)).
2. Bekerja di feature branch, berakhir Pull Request ke `develop`.
3. Setiap fase ditutup dengan: uji lulus + update status & riwayat di file ini + commit.
4. Fase berikutnya tidak dimulai sebelum fase sebelumnya diverifikasi.
5. Perubahan requirement → perbarui [PRD.md](PRD.md); perubahan database → perbarui [DATABASE.md](DATABASE.md) (termasuk ERD).

## 8. Riwayat Progres

> Setiap sesi kerja menambah satu baris. Bagian ini juga menampung catatan harian yang sebelumnya dipisah di file tersendiri.

| Tanggal | Anggota | Fase | Pekerjaan | Hasil | Kendala / Solusi | Commit |
|---|---|---|---|---|---|---|
| 2026-11-17 | Tim | 1–2 | Menyusun PRD, ERD, rancangan database, konsep UIUX, roadmap, checklist penilaian | PRD.md, DATABASE.md, DESIGN.md, TESTING.md, ROADMAP.md | — | — |
| 2026-11-17 | Pije | 3 | Install Laravel 13.17 (PHP 8.5.12), konfigurasi .env MySQL/locale id, buat DB `sikor`, migrate, npm install + build Vite/Tailwind 4, git init, repo GitHub private + branch main/develop | Aplikasi serve HTTP 200 di localhost:8000; repo github.com/callmeje3/Projek_Akhir_SIKOR | MySQL XAMPP awalnya belum jalan (dimulai via `mysql_start.bat`); DBMS terpasang MariaDB 10.11 (kompatibel driver mysql Laravel) | `chore: setup project laravel 13 + tailwind 4 + struktur docs` |
| 2026-11-17 | Pije | 4 | 8 migration (alter users + members, categories, activities, transactions, activity_documents, transaction_logs, activity_logs), 8 model + relasi, 8 factory, 3 seeder, `TransactionNumberService` | `migrate:fresh --seed` sukses: 2 users, 10 members, 9 categories, 60 transactions (56 active / 4 cancelled), 3 activities, 5 documents, 64 transaction_logs, 7 activity_logs; saldo Rp 47.035.117; test suite 2/2 lulus | — | `feat: database development fase 4` |
| 2026-11-17 | Pije (Anggota 1) | 10 (60%) | Setup test suite, buat `BalanceService`, test saldo/pembatalan T-T08, test nomor transaksi, security review mass assignment + session, performance review index | 3 file test baru (12 skenario) — `php artisan test` 14/14 lulus; 9 index terverifikasi; session aman; perbaikan default atribut `role`/`is_active` di model User | Test awal gagal: Eloquent tidak membaca default kolom DB saat `create()` tanpa atribut (role null); solusi: tambah `$attributes` default di model User | `test: fase 10 - test suite, balance service, security review` |
| 2026-11-23 | Tim | 5–6 selesai; 7 siap | Menyelesaikan Form Request auth/master data, halaman 403/404, activity log admin, dan dokumentasi; menambahkan 31 test fitur | Test modul 31/31 (112 assertions) dan regresi penuh 45/45 (141 assertions) lulus; Pint, `php artisan view:cache`, `php artisan route:list` (25 route), dan `git diff --check` lulus | Dashboard statistik belum dibuat; `/dashboard` sementara mengarah ke daftar anggota. Anggota 3 dapat mulai Fase 7 | — |
| 2026-12-07 | Tim | Penyempurnaan admin | Pusat admin `/admin`, filter+pencarian+export CSV log aktivitas, reaktivasi pengguna + kartu statistik, profil & ubah kata sandi sendiri, dashboard per role | 14 test baru; regresi penuh 59/59 (187 assertions) lulus; Pint, `php artisan view:cache`, `php artisan route:list` (30 route) lulus | Tidak ada migration/dependency baru | — |
| 2026-12-08 | Pije (Anggota 3) | 7 | Implementasi CRUD transaksi pemasukan/pengeluaran, validasi saldo, upload bukti, pembatalan, riwayat log, filter/pencarian, dan 17 test modul | 16 route transaksi (`income.*`/`expense.*`), `TransactionService` + controller bersama, 3 view; 17 test modul (96 assertions) dan regresi 62/62 (237 assertions) lulus; Pint, `view:cache`, `route:list` (41 route), `git diff --check` lulus | Branch dibuat dari `main` karena `origin/develop` tertinggal (belum memuat fase 5–6) dan fetch GitHub timeout; navigasi sidebar belum ditautkan karena layout milik Anggota 4 | `feat: fase 7 - transaksi pemasukan dan pengeluaran` |
| 2026-12-10 | Tim | Merge | Merge `feature/financial-report` ke `main`, penyelesaian konflik layout/route/docs, footer login dan kredit tim, rebuild aset Vite | 108 test (480 assertions) lulus; Pint lulus; build Vite sukses; halaman login HTTP 200 | `ext-gd` belum aktif di CLI PHP lokal sehingga `composer install` memakai `--ignore-platform-req=ext-gd` | — |
