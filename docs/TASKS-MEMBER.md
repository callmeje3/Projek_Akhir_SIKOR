# TASKS-MEMBER.md — Pembagian Tugas Detail Per Anggota

> Dokumen operasional: daftar tugas tiap anggota per fase, file yang dibuat, branch, dan cara menguji. Status diupdate oleh masing-masing anggota.
> Lihat juga: docs/ROADMAP.md (urutan fase) dan docs/TASK-TRACKING.md (checklist penilaian).

## Ringkasan Alokasi

| Anggota | Peran | Fase | Status |
|---|---|---|---|
| Anggota 1 | Backend & Database | 3, 4, 10 | ✅ Fase 3–4 selesai; ⬜ Fase 10 |
| Anggota 2 | Auth & Master Data | 5, 6 | ⬜ Belum |
| Anggota 3 | Financial Transaction | 7 | ⬜ Belum |
| Anggota 4 | Frontend & Reporting | 8, 9, 11 | ⬜ Belum |

Semua anggota ikut Fase 10 (testing) & Fase 11 (dokumentasi bagian masing-masing).

---

## Anggota 1 — Backend & Database

### Fase 3 — Project Setup ✅ (selesai, 2026-11-17)
- [x] Install Laravel 13 + PHP 8.5 + Tailwind 4 + Vite
- [x] Konfigurasi .env MySQL (`sikor`), locale id, timezone Asia/Jakarta
- [x] Repo GitHub + branch main/develop

### Fase 4 — Database Development ✅ (selesai, 2026-11-17)
- [x] 8 migration (users alter + 7 tabel) sesuai docs/DATABASE.md
- [x] 8 model + relasi Eloquent (app/Models/*)
- [x] 8 factory (database/factories/*)
- [x] 3 seeder + DemoSeeder (aturan saldo tidak negatif)
- [x] app/Services/TransactionNumberService.php

### Fase 10 — Testing & Refinement ⬜
- [ ] Test authentication (bantu Anggota 2 menulis setup test)
- [ ] Test saldo & pembatalan transaksi (dengan Anggota 3)
- [ ] Security review: mass assignment, upload validation, session
- [ ] Performance review: index, query agregat laporan

**File tanggung jawab:** semua `database/migrations`, `database/factories`, `database/seeders`, `app/Models`, `app/Services`
**Cara menguji bukti kerja:** `php artisan migrate:fresh --seed` + `php artisan test`

---

## Anggota 2 — Authentication & Master Data

### Fase 5 — Authentication ⬜
- [ ] Halaman login Blade (resources/views/auth/login.blade.php)
- [ ] AuthController: showLogin, login (validasi + cek is_active), logout
- [ ] Mencatat ActivityLog: login sukses / gagal
- [ ] Middleware RoleMiddleware (`role:admin`) + daftarkan alias di bootstrap/app.php
- [ ] Redirect route: guest → login, auth → dashboard
- [ ] Custom error page sederhana 403/404 (error states)
- [ ] Test: login sukses/gagal, logout, akses role (docs/TESTING.md T-A01–T-A08)
- **Branch:** `feature/authentication`
- **Bukti uji:** skenario T-A01–T-A08 lulus + commit link

### Fase 6 — Master Data ⬜
- [ ] CRUD Anggota: MemberController + Form Request + view index/create/edit/show
- [ ] CRUD Kategori: CategoryController + proteksi hapus jika dipakai transaksi
- [ ] Manajemen Pengguna (admin only): UserController (ubah role, aktif/nonaktif, reset password)
- [ ] Pencarian + filter status + pagination (anggota & kategori)
- [ ] ActivityLog untuk perubahan anggota/kategori/pengguna
- [ ] Test: T-M01–T-M05, T-K01–T-K04
- **Branch:** `feature/member-management`, `feature/category-management`
- **File tanggung jawab:** app/Http/Controllers/*Member*, *Category*, *User*; app/Http/Requests/*; resources/views/members, categories, users
- **Bukti uji:** CRUD via browser + test suite lulus

---

## Anggota 3 — Financial Transaction

### Fase 7 — Financial Transactions ⬜
- [ ] IncomeController & ExpenseController (index + filter tanggal/kategori, create, store, show, edit, update, destroy)
- [ ] app/Services/TransactionService: create/update/cancel dengan DB::transaction + lockForUpdate
- [ ] Validasi: nominal > 0, kategori sesuai jenis, **pengeluaran tidak boleh bikin saldo negatif**
- [ ] Nomor transaksi via TransactionNumberService (dalam DB transaction)
- [ ] Upload bukti: validasi maks 2 MB (jpg/png/webp/pdf), simpan disk `public`
- [ ] Mekanisme batal: status `cancelled` + `cancelled_at` + TransactionLog (TIDAK dihapus)
- [ ] Transaksi cancelled keluar dari perhitungan saldo
- [ ] Riwayat perubahan tampil di detail transaksi
- [ ] Test: T-T01–T-T09
- **Branch:** `feature/transaction-management`
- **File tanggung jawab:** app/Http/Controllers/*Income*, *Expense*, *Transaction*; app/Http/Requests/*Transaction*; app/Services/TransactionService; resources/views/transactions
- **Bukti uji:** buat pemasukan & pengeluaran via browser, uji cek saldo + batal, test suite lulus

---

## Anggota 4 — Frontend & Reporting

### Fase 8 — Activity Management ⬜
- [ ] ActivityController CRUD kegiatan (status: planned/ongoing/completed/cancelled)
- [ ] Upload foto & dokumen (ActivityDocumentController), hapus dokumen sesuai aturan
- [ ] Proteksi hapus kegiatan yang masih punya transaksi aktif
- [ ] Detail kegiatan: daftar dokumen + daftar transaksi terkait
- [ ] Test: T-G01–T-G05
- **Branch:** `feature/activity-documentation`

### Fase 9 — Dashboard & Reporting ⬜
- [ ] Blade layout utama: sidebar (slate-900), navbar, components (docs/DESIGN.md)
- [ ] Dashboard: card statistik (saldo/pemasukan/pengeluaran/jumlah anggota/transaksi), grafik Chart.js 6 bulan, riwayat terbaru, ringkasan kegiatan, filter periode
- [ ] Laporan: filter periode + kategori, total pemasukan/pengeluaran, saldo akhir
- [ ] Cetak laporan (print view) + Export PDF (dompdf) + Excel (maatwebsite/excel)
- [ ] Halaman laporan tampil profesional & mudah dibaca
- [ ] Test: T-L01–T-L06
- **Branch:** `feature/dashboard`, `feature/financial-report`
- **File tanggung jawab:** resources/views/layouts, components, dashboard, reports, activities; app/Http/Controllers/*Activity*, *Dashboard*, *Report*
- **Bukti uji:** dashboard terisi grafik dari data demo; laporan tercetak & ter-export

### Fase 11 — Documentation & Presentation ⬜
- [ ] README.md final: fitur, instalasi, akun demo, screenshot
- [ ] Screenshot tiap modul → docs/screenshots/
- [ ] Story demo + siap presentasi (skrip 5 menit)

---

## Ketentuan Umum Semua Anggota

1. Kerja di feature branch milikmu, jangan commit langsung ke main.
2. Sebelum mulai: `git checkout develop && git pull` lalu `git checkout -b feature/<nama>`.
3. Setelah selesai: push branch → buat PR ke `develop` → minta review 1 anggota lain.
4. Commit pakai prefix: `feat:`, `fix:`, `docs:`, `style:`, `refactor:`, `test:`.
5. Update DAILY-LOG.md setiap sesi kerja (progres %, kendala, link commit).
6. Jangan ubah file modul anggota lain tanpa koordinasi; file yang berisiko konflik: `routes/web.php`, `bootstrap/app.php`, `database/seeders/DatabaseSeeder.php`.
7. Setiap fitur wajib teruji (manual + PHPUnit) sebelum PR di-merge.
