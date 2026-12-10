# Tugas Anggota 3 — Financial Transaction

> Update status checklist ini setiap selesai satu tugas. Referensi umum: docs/TEAM.md, docs/ROADMAP.md, docs/DATABASE.md, docs/PRD.md (aturan bisnis no.1–11), docs/TESTING.md.
> Prasyarat terpenuhi per 2026-11-23: Fase 5 (auth) dan Fase 6 (master data/kategori) selesai dan test regresinya lulus. Anggota 3 dapat mulai Fase 7.

## Ringkasan Peran
- Fase 7 — Financial Transactions (✅ selesai 2026-12-08)
- Modul: CRUD pemasukan, CRUD pengeluaran, perhitungan saldo, bukti transaksi, pembatalan, riwayat

## Fase 7 — Financial Transactions ✅  

### Controller & Service
- [x] `app/Http/Controllers/IncomeController.php` — index (filter tanggal/kategori/cari), create, store, show, edit, update, destroy
- [x] `app/Http/Controllers/ExpenseController.php` — pola sama untuk pengeluaran
- [x] `app/Services/TransactionService.php` — create/update/cancel memakai `DB::transaction()`
- [x] Nomor transaksi: panggil `TransactionNumberService::generate()` DI DALAM DB transaction + `lockForUpdate()` pada query hitungan (lihat komentar di file service)
- [x] Perhitungan saldo: query agregat `SUM(amount) WHERE status='active'` — jangan simpan saldo

### Validasi (Form Request)
- [x] `StoreTransactionRequest.php` + `UpdateTransactionRequest.php`:
- [x] Nominal > 0 (T-T03)
- [x] Kategori harus sesuai jenis transaksi: income→kategori income, expense→kategori expense (T-T04)
- [x] Pengeluaran tidak boleh membuat saldo negatif — cek di service, bukan di Form Request (T-T05)
- [x] Tanggal tidak boleh masa depan

### Upload Bukti
- [x] Validasi: maks 2 MB, format jpg/png/webp/pdf
- [x] Simpan disk `public` (folder `transactions/`), nama file acak
- [x] Simpan path di `proof_path`, tampil di detail transaksi
- [x] Hapus file fisik saat transaksi dihapus secara nyata

### Mekanisme Pembatalan (BUKAN delete)
- [x] Tombol batal → status `cancelled` + `cancelled_at` + log `cancelled`
- [x] Transaksi cancelled otomatis keluar dari perhitungan saldo (status filter)
- [x] Konfirmasi modal sebelum batal (Anggota 4 membantu tampilannya)

### Riwayat & Audit
- [x] Setiap create/update/cancel menulis `transaction_logs` (action, old_data, new_data, user_id)
- [x] Detail transaksi menampilkan riwayat perubahan
- [x] Search & filter tanggal + kategori di halaman index

### Pengujian (docs/TESTING.md)
- [x] T-T01 tambah pemasukan valid
- [x] T-T02 tambah pengeluaran valid
- [x] T-T03 nominal ≤ 0 ditolak
- [x] T-T04 kategori salah jenis ditolak
- [x] T-T05 pengeluaran > saldo ditolak
- [x] T-T06 edit transaksi + log updated
- [x] T-T07 batal transaksi → saldo kembali
- [x] T-T08 saldo = income − expense (aktif) — cocokkan dengan query manual
- [x] T-T09 upload bukti melebihi batas ditolak

## Hasil Implementasi

- **Route:** `/transactions/income*` (`income.*`) dan `/transactions/expense*` (`expense.*`) — 16 route baru, total 41 route aplikasi.
- **Controller:** `TransactionController` (abstract, berisi aksi bersama) + `IncomeController` + `ExpenseController`.
- **Service:** `TransactionService` (create/update/cancel/delete, log audit, cek saldo, nomor transaksi, file bukti).
- **Form Request:** `StoreTransactionRequest`, `UpdateTransactionRequest` (validasi jenis kategori dari route, nominal > 0, tanggal tidak masa depan, bukti maks 2 MB).
- **View:** `resources/views/transactions/index.blade.php`, `form.blade.php`, `show.blade.php` (filter, detail bukti, riwayat, modal pembatalan).
- **Pengujian:** `TransactionControllerTest` — 17 test, 96 assertion; regresi penuh 62 test, 237 assertion lulus.
- **Batasan:** tautan menu transaksi di sidebar belum ditambahkan karena `layouts/app.blade.php` dipegang Anggota 4; akses halaman lewat URL sampai integrasi layout.

**Branch:** `feature/transaction-management`
**File tanggung jawab:**
```
app/Http/Controllers/TransactionController.php (abstract, aksi bersama)
app/Http/Controllers/IncomeController.php, ExpenseController.php
app/Http/Requests/*Transaction*
app/Services/TransactionService.php
resources/views/transactions/*
tests/Feature/Http/Controllers/TransactionControllerTest.php
```
File yang dipegang anggota lain (jangan diubah tanpa koordinasi): `app/Services/TransactionNumberService.php` (Anggota 1), view layout/komponen (Anggota 4).

## Git
- Branch dari `develop`: `git checkout -b feature/transaction-management`
- Commit prefix: `feat:`, `test:`, `fix:`
- PR ke `develop` → review Anggota 2 → merge
- Update docs/ROADMAP.md (status fase + Riwayat Progres) setiap sesi kerja
