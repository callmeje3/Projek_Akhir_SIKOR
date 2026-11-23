# Tugas Anggota 2 — Authentication & Master Data

> Update status checklist ini setiap selesai satu tugas. Referensi umum: docs/TEAM.md, docs/ROADMAP.md (termasuk Rencana Route), docs/PRD.md (role & aturan), docs/TESTING.md.

## Ringkasan Peran
- Fase 5 (Authentication) dan Fase 6 (Master Data) — ✅ selesai dan teruji per 2026-11-23
- Modul: login/logout, middleware role, CRUD anggota, CRUD kategori, manajemen pengguna

## Fase 5 — Authentication ✅ (selesai 2026-11-23)

### Halaman & Controller
- [x] `resources/views/auth/login.blade.php` — form email+password dan pesan error
- [x] `app/Http/Controllers/AuthController.php` — showLogin, login, logout
- [x] Validasi login di Form Request (`app/Http/Requests/LoginRequest.php`)
- [x] Cek `is_active` saat login: akun nonaktif ditolak dengan pesan
- [x] Redirect guest ke login; setelah login ke `/dashboard` (route dashboard sementara mengarah ke daftar anggota)
- [x] Logout memakai POST, invalidate session, dan regenerate token

### Activity Log (kerja sama struktur dari Anggota 1)
- [x] Catat login sukses: action `login`, module `auth`, ip_address
- [x] Catat login gagal: user_id null, action `login_failed`

### Middleware & Proteksi Route
- [x] `app/Http/Middleware/RoleMiddleware.php` — tolak role yang tidak sesuai (403) dan keluarkan akun nonaktif
- [x] Daftarkan alias `role` di `bootstrap/app.php` (Laravel 13: middleware alias via `->withMiddleware()`)
- [x] Grup route publik, route anggota/kategori untuk role aktif, dan route pengguna khusus `role:admin`; halaman log aktivitas khusus admin tersedia

### Error State
- [x] Halaman 403 & 404 sederhana (`resources/views/errors/*`)

### Pengujian (docs/TESTING.md)
- [x] T-A01 login admin sukses
- [x] T-A02 login bendahara sukses
- [x] T-A03 password salah → error kredensial
- [x] T-A04 email tidak terdaftar → login ditolak dengan pesan umum
- [x] T-A05 akun nonaktif → ditolak
- [x] T-A06 bendahara akses halaman admin → 403
- [x] T-A07 akses halaman terproteksi tanpa login → redirect login
- [x] T-A08 logout → session hilang

**Branch:** `feature/authentication` (buat dari `develop`)
**Bukti uji:** skenario auth tercakup dalam test fitur; suite fase 5–6 lulus 31/31 (112 assertions). Hasil tercatat di `docs/TESTING.md` dan `docs/ROADMAP.md`.

## Fase 6 — Master Data ✅ (selesai 2026-11-23)

### CRUD Anggota
- [x] `app/Http/Controllers/MemberController.php` — resource CRUD anggota
- [x] `app/Http/Requests/StoreMemberRequest.php` + `UpdateMemberRequest.php` (NIM unique, format telepon)
- [x] View: index (cari + filter status + pagination), create, edit, show
- [x] Hapus/nonaktif: anggota yang punya transaksi → nonaktifkan (status inactive), bukan delete

### CRUD Kategori
- [x] `app/Http/Controllers/CategoryController.php`
- [x] Form Request validasi: name + type unique, is_active
- [x] Proteksi hapus: kategori yang dipakai transaksi ditolak dengan pesan (T-K04)

### Manajemen Pengguna (khusus admin, middleware `role:admin`)
- [x] `app/Http/Controllers/UserController.php` — index, store, update, destroy (nonaktifkan)
- [x] Ubah role admin/user, aktif/nonaktif, dan reset password
- [x] Lindungi: admin tidak bisa menonaktifkan/menurunkan dirinya sendiri

### Activity Log
- [x] Catat perubahan anggota, kategori, dan pengguna (module member/category/user)

### Pengujian
- [x] T-M01–T-M05 (anggota), T-K01–T-K04 (kategori)
- [x] T-U01–T-U05 (manajemen pengguna)

### Catatan Penyelesaian 2026-11-23
- Berkas dari arsip disesuaikan dengan skema SIKOR: anggota memakai `full_name`, `nim`, `position`, `join_date`, dan `status`; jenis kategori memakai `income`/`expense`.
- Validasi dipindahkan ke Form Request untuk login, anggota, kategori, dan pengguna.
- Skenario auth/master data lulus 31/31 (112 assertions); regresi seluruh suite lulus 45/45 (141 assertions).
- Halaman error 403/404 dan halaman log aktivitas admin tersedia. Dashboard statistik belum dibuat; route `/dashboard` sementara mengarah ke daftar anggota.
- Fase 5–6 selesai; prasyarat Anggota 3 untuk memulai Fase 7 sudah terpenuhi.

**Branch:** `feature/member-management`, `feature/category-management`, `feature/user-management`
**File tanggung jawab:**
```
app/Http/Controllers/AuthController.php, MemberController.php, CategoryController.php, UserController.php
app/Http/Middleware/RoleMiddleware.php
app/Http/Requests/*Login*, *Member*, *Category*, *User*
resources/views/auth/*, members/*, categories/*, users/*
```

## Git
- Branch dari `develop`: `git checkout -b feature/authentication`
- Commit prefix: `feat:`, `test:`, `fix:`
- PR ke `develop` → review Anggota 1 → merge
- File rawan konflik (koordinasi dulu): `routes/web.php`, `bootstrap/app.php`, layout Blade
- Update docs/ROADMAP.md (status fase + Riwayat Progres) setiap sesi kerja
