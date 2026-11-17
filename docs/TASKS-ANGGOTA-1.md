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

## Fase 10 — Testing & Refinement ⬜ (bobot kriteria: keamanan & kualitas)
- [ ] Setup konfigurasi test suite (lihat docs/TESTING.md)
- [ ] Bantu Anggota 2 menulis test authentication (T-A01–T-A08)
- [ ] Test saldo & pembatalan transaksi bersama Anggota 3 (T-T08)
- [ ] Security review: mass assignment (attribute Fillable), validasi upload file, session config
- [ ] Performance review: index tabel transactions, query agregat laporan
- [ ] Regresi penuh: `php artisan test` semua lulus sebelum fase 11
- **Branch:** `test/integration-review` (kerja sama semua anggota)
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
