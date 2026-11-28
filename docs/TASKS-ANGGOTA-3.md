# Tugas Anggota 3 — Financial Transaction

> Update status checklist ini setiap selesai satu tugas. Referensi umum: docs/TEAM.md, docs/ROADMAP.md, docs/DATABASE.md, docs/PRD.md (aturan bisnis no.1–11), docs/TESTING.md.
> Prasyarat terpenuhi per 2026-11-23: Fase 5 (auth) dan Fase 6 (master data/kategori) selesai dan test regresinya lulus. Anggota 3 dapat mulai Fase 7.

## Ringkasan Peran
- Fase 7 — Financial Transactions (⬜ siap dimulai; belum dikerjakan)
- Modul: CRUD pemasukan, CRUD pengeluaran, perhitungan saldo, bukti transaksi, pembatalan, riwayat

## Fase 7 — Financial Transactions ⬜

### Controller & Service
- [ ] `app/Http/Controllers/IncomeController.php` — index (filter tanggal/kategori/cari), create, store, show, edit, update, destroy
- [ ] `app/Http/Controllers/ExpenseController.php` — pola sama untuk pengeluaran
- [ ] `app/Services/TransactionService.php` — create/update/cancel memakai `DB::transaction()`
- [ ] Nomor transaksi: panggil `TransactionNumberService::generate()` DI DALAM DB transaction + `lockForUpdate()` pada query hitungan (lihat komentar di file service)
- [ ] Perhitungan saldo: query agregat `SUM(amount) WHERE status='active'` — jangan simpan saldo

### Validasi (Form Request)
- [ ] `StoreTransactionRequest.php` + `UpdateTransactionRequest.php`:
- [ ] Nominal > 0 (T-T03)
- [ ] Kategori harus sesuai jenis transaksi: income→kategori income, expense→kategori expense (T-K04)
- [ ] Pengeluaran tidak boleh membuat saldo negatif — cek di service, bukan di Form Request (T-T05)
- [ ] Tanggal tidak boleh masa depan (opsional, sesuaikan PRD)

### Upload Bukti
- [ ] Validasi: maks 2 MB, format jpg/png/webp/pdf
- [ ] Simpan disk `public` (folder `transactions/`), nama file acak
- [ ] Simpan path di `proof_path`, tampil di detail transaksi
- [ ] Hapus file fisik saat transaksi dihapus secara nyata

### Mekanisme Pembatalan (BUKAN delete)
- [ ] Tombol batal → status `cancelled` + `cancelled_at` + log `cancelled`
- [ ] Transaksi cancelled otomatis keluar dari perhitungan saldo (status filter)
- [ ] Konfirmasi modal sebelum batal (Anggota 4 membantu tampilannya)

### Riwayat & Audit
- [ ] Setiap create/update/cancel menulis `transaction_logs` (action, old_data, new_data, user_id)
- [ ] Detail transaksi menampilkan riwayat perubahan
- [ ] Search & filter tanggal + kategori di halaman index

### Pengujian (docs/TESTING.md)
- [ ] T-T01 tambah pemasukan valid
- [ ] T-T02 tambah pengeluaran valid
- [ ] T-T03 nominal ≤ 0 ditolak
- [ ] T-T04 kategori salah jenis ditolak
- [ ] T-T05 pengeluaran > saldo ditolak
- [ ] T-T06 edit transaksi + log updated
- [ ] T-T07 batal transaksi → saldo kembali
- [ ] T-T08 saldo = income − expense (aktif) — cocokkan dengan query manual
- [ ] T-T09 upload bukti melebihi batas ditolak

**Branch:** `feature/transaction-management` (buat dari `develop`)
**File tanggung jawab:**
```
app/Http/Controllers/IncomeController.php, ExpenseController.php
app/Http/Requests/*Transaction*
app/Services/TransactionService.php
resources/views/transactions/*
```
File yang dipegang anggota lain (jangan diubah tanpa koordinasi): `app/Services/TransactionNumberService.php` (Anggota 1), view layout/komponen (Anggota 4).

## Git
- Branch dari `develop`: `git checkout -b feature/transaction-management`
- Commit prefix: `feat:`, `test:`, `fix:`
- PR ke `develop` → review Anggota 2 → merge
- Update docs/ROADMAP.md (status fase + Riwayat Progres) setiap sesi kerja
