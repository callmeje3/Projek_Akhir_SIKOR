# TASK-TRACKING.md — Roadmap, Pembagian Tugas, Checklist Penilaian

> Detail pembagian per anggota: **docs/TASKS-MEMBER.md** · Roadmap lengkap: **docs/ROADMAP.md**
> Pantau juga di GitHub Projects: Backlog → Ready → In Progress → Review → Done.

## 1. Roadmap Pengembangan (12 Fase)

| Fase | Nama | Isi Pekerjaan | Status |
|---|---|---|---|
| 1 | Requirement Analysis | PRD, fitur, role, aturan bisnis | ✅ Selesai (docs/PRD.md) |
| 2 | System Design | ERD, database, UIUX, struktur folder | ✅ Selesai (docs/ERD.md, DATABASE.md, DESIGN.md) |
| 3 | Project Setup | Laravel, XAMPP, MySQL, Tailwind, Vite, repo GitHub | ✅ Selesai 2026-11-17 |
| 4 | Database Development | Migration, model, relasi, factory, seeder | ✅ Selesai 2026-11-17 |
| 5 | Authentication | Login, logout, middleware, role | ⬜ Belum |
| 6 | Master Data | Anggota, kategori, manajemen pengguna | ⬜ Belum |
| 7 | Financial Transactions | Pemasukan, pengeluaran, saldo, bukti | ⬜ Belum |
| 8 | Activity Management | Kegiatan, dokumentasi, relasi transaksi | ⬜ Belum |
| 9 | Dashboard & Reporting | Statistik, grafik, laporan, export | ⬜ Belum |
| 10 | Testing & Refinement | PHPUnit, security review, UI polish | ⬜ Belum |
| 11 | Documentation & Presentation | README, screenshot, demo | ⬜ Belum |
| 12 | Deployment | Hosting online (opsional) | ⬜ Belum |

## 2. Pembagian Tugas Tim (4 Anggota)

| Anggota | Modul | Detail |
|---|---|---|
| **Anggota 1 — Backend & Database** | Fase 3, 4, 10 | Setup Laravel, database, migration, model, relasi, factory, seeder, integrasi |
| **Anggota 2 — Auth & Master Data** | Fase 5, 6 | Login/logout, role middleware, CRUD anggota, CRUD kategori, manajemen pengguna, validasi |
| **Anggota 3 — Financial Transaction** | Fase 7 | CRUD pemasukan/pengeluaran, perhitungan saldo, bukti transaksi, riwayat, pembatalan |
| **Anggota 4 — Frontend & Reporting** | Fase 8, 9, 11 | UIUX, Blade layout, Tailwind, dashboard, grafik, kegiatan, laporan, dokumentasi |

**Aturan kerja:** semua wajib paham struktur project, wajib dokumentasi & commit, wajib uji modulnya sendiri, integrasi bertahap, jangan kerjakan file yang sama bersamaan.

## 3. Branch Strategy

- `main` — stabil, siap demo (jangan commit langsung)
- `develop` — integrasi fitur
- Feature branch: `feature/authentication`, `feature/member-management`, `feature/category-management`, `feature/transaction-management`, `feature/dashboard`, `feature/activity-documentation`, `feature/financial-report`
- Commit: `feat|fix|docs|style|refactor|test: keterangan singkat`
- Alur: Issue → branch → kerja → commit → PR ke develop → code review → merge

## 4. Checklist Kriteria Penilaian Bootcamp (Target 100)

> Isi "Bukti" setelah implementasi benar-benar dilakukan & diuji. Jangan mencentang sebelum itu.

| # | Kriteria | Bobot | Bukti Implementasi | Status |
|---|---|---|---|---|
| 1 | Laravel versi ≥ 11 | 5 | `composer.json` → laravel/framework ^13.17, PHP 8.5.12 | ✅ |
| 2 | Routing & Controller rapi | 10 | routes/web.php, controllers per modul | ⬜ |
| 3 | Blade templating | 10 | layout, components, @extends | ⬜ |
| 4 | Database migration | 10 | database/migrations/* (8 migration) | ✅ |
| 5 | Minimal 4 tabel | 10 | 8 tabel di DB `sikor` (verifikasi query 2026-11-17) | ✅ |
| 6 | Factory & Seeder | 10 | 8 factory + UsersSeeder/CategoriesSeeder/DemoSeeder (migrate:fresh --seed OK) | ✅ |
| 7 | Model & Eloquent ORM | 10 | 8 model + relasi hasMany/belongsTo (app/Models/*) | ✅ |
| 8 | CRUD | 15 | anggota, kategori, transaksi, kegiatan, pengguna | ⬜ |
| 9 | Form handling & validasi | 10 | app/Http/Requests/* | ⬜ |
| 10 | Auth + middleware, 2 jenis akun | 10 | role admin/user | ⬜ |
| 11 | Query Builder (opsional) | 0 | laporan agregat (jika relevan) | ⬜ |
| 12 | Deploy (opsional) | 0 | — | ⬜ |

## 5. Format Catatan Harian (lihat DAILY-LOG.md)

Tanggal, nama, modul, pekerjaan, hasil, kendala, solusi, % progres, rencana berikutnya, link commit/PR.
