# Tugas Anggota 1 — Backend & Database

> Update status checklist ini setiap selesai satu tugas. Referensi umum: docs/TASKS-MEMBER.md, docs/ROADMAP.md, docs/DATABASE.md, docs/TESTING.md, docs/TASK-TRACKING.md.

## Ringkasan Peran
- Fase 3, 4 (✅ selesai) dan Fase 10 (⬜)
- Modul: setup project, database, model, factory, seeder, service, testing inti

## Fase 3 — Project Setup ✅ (selesai 2026-11-17)
- [x] Install Laravel 13 + PHP 8.5 + Tailwind 4 + Vite
- [x] Konfigurasi .env MySQL (`sikor`), locale id, timezone Asia/Jakarta
- [x] Repo GitHub `SIKOR-Sistem-Informasi-Kas-Organisasi` + branch main/develop
- [x] Verifikasi: `php artisan serve` HTTP 200, `npm run build` sukses

## Fase 4 — Database Development ✅ (selesai 2026-11-17)
- [x] 8 migration: alter users (+role, is_active), members, categories, activities, transactions, activity_documents, transaction_logs, activity_logs
- [x] 8 model + relasi Eloquent di app/Models/* (casts amount decimal:2, helper isAdmin/getRoleLabel)
- [x] 8 factory di database/factories/* (UserFactory: admin()/bendahara()/inactive())
- [x] 3 seeder: UsersSeeder (akun demo), CategoriesSeeder (9 kategori), DemoSeeder (60 transaksi + aturan saldo)
- [x] app/Services/TransactionNumberService.php (format TRX-IN-20261117-0001)
- [x] Verifikasi: `php artisan migrate:fresh --seed` sukses, saldo Rp 47.035.117, test 2/2 pass

## Fase 10 — Testing & Refinement 🔄 (berjalan — 2026-11-17)
- [x] Setup konfigurasi test suite (phpunit sqlite :memory:, TestCase Laravel)
- [x] `app/Services/BalanceService.php` — service saldo agregat (dipakai Anggota 3 & 4)
- [x] Test saldo & pembatalan level database (BalanceServiceTest, T-T08) — 4 skenario lulus
- [x] Test nomor transaksi unik berurutan (TransactionNumberServiceTest) — 4 skenario lulus
- [x] Security review mass assignment: kolom rahasia tidak ter-serialize, password ter-hashing, role default `user` (MassAssignmentTest — 4 skenario lulus)
- [x] Security review session: driver database, http_only true, same_site lax — AMAN
- [x] Performance review: verifikasi 9 index tabel transactions via SHOW INDEX — LENGKAP
- [x] Regresi penuh: `php artisan test` → **14/14 lulus** (2026-11-17)
- [ ] Bantu Anggota 2 menulis test authentication (T-A01–T-A08) — **menunggu Fase 5**
- [ ] Test pembatalan transaksi end-to-end bersama Anggota 3 — **menunggu Fase 7**
- [ ] Regresi final sebelum Fase 11 — **menunggu Fase 9 selesai**
- **Branch:** kerja langsung di `main` (repo masih seorang; pindah ke feature branch saat tim mulai aktif)
- **Bukti uji:** hasil `php artisan test` dicatat di docs/TESTING.md seksi "Hasil Pengujian"

## File Tanggung Jawab (kunci — koordinasi dulu kalau mau diubah)
```
database/migrations/*
database/factories/*
database/seeders/*
app/Models/*
app/Services/TransactionNumberService.php
```

## Cara Menguji Bukti Kerjamu
```powershell
php artisan migrate:fresh --seed
php artisan test
& "C:\xampp\mysql\bin\mysql.exe" -u root sikor -e "SELECT type, SUM(amount) FROM transactions WHERE status='active' GROUP BY type;"
```

## Git
- Commit prefix: `feat:`, `test:`, `fix:` sesuai jenis kerja
- Setiap selesai satu tugas besar: push branch → PR ke `develop` → review Anggota 2
- Update docs/DAILY-LOG.md (tanggal, pekerjaan, %, link commit)
