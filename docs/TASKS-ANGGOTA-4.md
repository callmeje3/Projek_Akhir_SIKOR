# Tugas Anggota 4 — Frontend & Reporting

> Update status checklist ini setiap selesai satu tugas. Referensi umum: docs/TEAM.md, docs/ROADMAP.md, docs/DESIGN.md (acuan utama UI), docs/TESTING.md.
> Mulai setelah Fase 5–7 (auth + master data + transaksi) selesai; layout Blade bisa disiapkan paralel sejak Fase 5.

## Ringkasan Peran
- Fase 8 (Kegiatan & Dokumentasi), Fase 9 (Dashboard & Laporan), Fase 11 (Docs/Presentasi)
- Modul: layout Blade, komponen Tailwind, dashboard + grafik, dokumentasi kegiatan, laporan + export

## Persiapan Dini (bisa mulai sejak Fase 5)
- [ ] `resources/views/layouts/app.blade.php` — sidebar (slate-900) + navbar + konten (bg-slate-50)
- [ ] Komponen Blade di `resources/views/components/` sesuai docs/DESIGN.md:
- [ ] button, input, select, textarea (dengan error state)
- [ ] modal (konfirmasi), badge (status), card, table
- [ ] pagination, alert, toast, empty-state
- [ ] Font Inter + palet warna sesuai docs/DESIGN.md
- **Branch:** `feature/ui-components`

## Fase 8 — Activity Management ⬜
- [ ] `app/Http/Controllers/ActivityController.php` — resource CRUD kegiatan
- [ ] Form Request: nama, tanggal mulai/selesai (selesai ≥ mulai), lokasi, deskripsi, status
- [ ] Status kegiatan: planned / ongoing / completed / cancelled
- [ ] `ActivityDocumentController.php` — upload foto & dokumen (validasi maks 2 MB, jpg/png/webp/pdf)
- [ ] Hapus dokumen sesuai aturan; hapus kegiatan ditolak jika masih punya transaksi aktif (T-G03)
- [ ] Detail kegiatan: dokumentasi foto + daftar transaksi terkait (T-G05)
- [ ] Halaman dokumentasi kegiatan sebelumnya (index dengan filter status)
- [ ] Test: T-G01–T-G05
- **Branch:** `feature/activity-documentation`

## Fase 9 — Dashboard & Reporting ⬜
### Dashboard
- [ ] `app/Http/Controllers/DashboardController.php`
- [ ] Card statistik: total saldo, total pemasukan, total pengeluaran, jumlah anggota, jumlah transaksi
- [ ] Grafik Chart.js: pemasukan vs pengeluaran 6 bulan terakhir (data JSON dari controller)
- [ ] Riwayat transaksi terbaru (10 terakhir)
- [ ] Ringkasan kegiatan organisasi
- [ ] Filter periode laporan

### Laporan Keuangan
- [ ] `app/Http/Controllers/ReportController.php` — index dengan filter periode + kategori
- [ ] Ringkasan: total pemasukan, total pengeluaran, saldo akhir
- [ ] Laporan pemasukan / pengeluaran / seluruh transaksi
- [ ] Cetak laporan: view print-friendly (button print)
- [ ] Export PDF: install `barryvdh/laravel-dompdf` + template laporan PDF
- [ ] Export Excel: install `maatwebsite/excel` + export xlsx
- [ ] Tampilan laporan profesional & mudah dibaca (T-L01–T-L06)
- **Branch:** `feature/dashboard`, `feature/financial-report`

## Fase 11 — Documentation & Presentation ⬜
- [ ] README.md final: nama, deskripsi, tujuan, teknologi, fitur, instalasi, konfigurasi DB, cara menjalankan, akun demo, struktur tim, screenshot
- [ ] Screenshot tiap modul → `docs/screenshots/` (login, dashboard, transaksi, laporan, kegiatan, anggota)
- [ ] Skrip demo 5 menit untuk presentasi
- [ ] Checklist kriteria penilaian final di docs/ROADMAP.md (Checklist Kriteria Penilaian)
- **Branch:** `docs/readme-and-screenshots`

**File tanggung jawab:**
```
resources/views/layouts/*, components/*, dashboard/*, reports/*, activities/*
app/Http/Controllers/DashboardController.php, ReportController.php, ActivityController.php, ActivityDocumentController.php
app/Http/Requests/*Activity*
```
File yang dipegang anggota lain (jangan diubah tanpa koordinasi): controller transaksi (Anggota 3), migration/model (Anggota 1), auth/middleware (Anggota 2).

## Git
- Branch dari `develop`: `git checkout -b feature/ui-components`
- Commit prefix: `feat:`, `style:`, `docs:`
- PR ke `develop` → review Anggota 3 → merge
- Update docs/ROADMAP.md (status fase + Riwayat Progres) setiap sesi kerja
