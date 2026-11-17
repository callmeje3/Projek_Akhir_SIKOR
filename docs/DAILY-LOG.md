# DAILY-LOG.md — Catatan Aktivitas Harian SIKOR

> Wajib diisi setiap anggota setiap sesi kerja. Satu tabel per tanggal/anggota.

## Template (salin ke bawah, isi sesuai kerjamu)

| Field | Isi |
|---|---|
| Tanggal | |
| Nama Anggota | |
| Modul | |
| Pekerjaan | |
| Hasil | |
| Kendala | |
| Solusi | |
| Progres (%) | |
| Rencana Berikutnya | |
| Link Commit/PR | |

---

## 2026-11-17

| Field | Anggota ? |
|---|---|
| Tanggal | 2026-11-17 |
| Modul | Perancangan sistem |
| Pekerjaan | Menyusun PRD, ERD, rancangan database, konsep UIUX, roadmap, checklist penilaian |
| Hasil | docs/PRD.md, ERD.md, DATABASE.md, DESIGN.md, TASK-TRACKING.md, TESTING.md + skeleton dokumen lain |
| Kendala | — |
| Solusi | — |
| Progres (%) | Fase 1–2: 100% |
| Rencana Berikutnya | FASE 3: setup project Laravel + GitHub repo |
| Link Commit/PR | |

---

## 2026-11-17 (FASE 3)

| Field | Isi |
|---|---|
| Tanggal | 2026-11-17 |
| Nama Anggota | Pije |
| Modul | Project Setup |
| Pekerjaan | Install Laravel 13.17 (PHP 8.5.12), konfigurasi .env MySQL/locale id, buat DB `sikor`, migrate bawaan, npm install + build Vite/Tailwind 4, git init, buat repo GitHub private + branch main & develop |
| Hasil | Aplikasi serve HTTP 200 di localhost:8000; repo: github.com/callmeje3/Projek_Akhir_SIKOR (rename dari SIKOR-Sistem-Informasi-Kas-Organisasi) |
| Kendala | Service MySQL XAMPP awalnya belum jalan (dimulai via mysql_start.bat); DBMS terpasang = MariaDB 10.11 (kompatibel driver mysql Laravel) |
| Solusi | — |
| Progres (%) | Fase 3: 100% |
| Rencana Berikutnya | FASE 4: migration 8 tabel + model + relasi + factory + seeder |
| Link Commit/PR | commit `chore: setup project laravel 13 + tailwind 4 + struktur docs` |

---

## 2026-11-17 (FASE 4)

| Field | Isi |
|---|---|
| Tanggal | 2026-11-17 |
| Nama Anggota | Pije |
| Modul | Database Development |
| Pekerjaan | 8 migration (alter users + members, categories, activities, transactions, activity_documents, transaction_logs, activity_logs), 8 model + relasi, 8 factory, 3 seeder, service TransactionNumberService |
| Hasil | `migrate:fresh --seed` sukses: 2 users, 10 members, 9 categories, 60 transactions (56 active / 4 cancelled), 3 activities, 5 documents, 64 transaction_logs, 7 activity_logs; saldo Rp 47.035.117; test suite 2/2 pass |
| Kendala | — |
| Solusi | — |
| Progres (%) | Fase 4: 100% |
| Rencana Berikutnya | FASE 5: authentication (login, logout, middleware role) |
| Link Commit/PR | commit `feat: database development fase 4` |

---

## 2026-11-17 (Fase 10 — Anggota 1)

| Field | Isi |
|---|---|
| Tanggal | 2026-11-17 |
| Nama Anggota | Pije (Anggota 1) |
| Modul | Testing & Refinement |
| Pekerjaan | Setup test suite, buat BalanceService (saldo agregat + filter periode), test saldo/pembatalan T-T08, test nomor transaksi, security review mass assignment + session, performance review index |
| Hasil | 3 file test baru (12 skenario) — `php artisan test` 14/14 lulus; 9 index terverifikasi; session aman; 1 perbaikan: default atribut role/is_active di model User |
| Kendala | Test awal gagal: Eloquent tidak membaca default kolom DB saat create() tanpa atribut (role null) |
| Solusi | Tambah `$attributes` default di model User menyesuaikan default kolom database |
| Progres (%) | Fase 10: 60% (sisa menunggu Fase 5, 7, 9) |
| Rencana Berikutnya | Koordinasi Anggota 2 untuk Fase 5; test auth T-A01–T-A08 setelah login jadi |
| Link Commit/PR | commit `test: fase 10 - test suite, balance service, security review` |
