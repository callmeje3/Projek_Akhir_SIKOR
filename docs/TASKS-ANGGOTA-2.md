# Tugas Anggota 2 — Authentication & Master Data

> Update status checklist ini setiap selesai satu tugas. Referensi umum: docs/TEAM.md, docs/ROADMAP.md (termasuk Rencana Route), docs/PRD.md (role & aturan), docs/TESTING.md.

## Ringkasan Peran
- Fase 5 (Authentication) dan Fase 6 (Master Data) — implementasi awal tersedia per 2026-11-23; pengujian dan beberapa butir lanjutan masih terbuka
- Modul: login/logout, middleware role, CRUD anggota, CRUD kategori, manajemen pengguna

## Fase 5 — Authentication 🔄 (implementasi awal; pengujian belum dilakukan)

### Halaman & Controller
- [x] `resources/views/auth/login.blade.php` — form email+password dan pesan error
- [x] `app/Http/Controllers/AuthController.php` — showLogin, login, logout
- [ ] Validasi login di Form Request (`app/Http/Requests/LoginRequest.php`)
- [x] Cek `is_active` saat login: akun nonaktif ditolak dengan pesan
- [x] Redirect guest ke login; setelah login diarahkan sementara ke daftar anggota karena dashboard belum tersedia
- [x] Logout memakai POST, invalidate session, dan regenerate token

### Activity Log (kerja sama struktur dari Anggota 1)
- [x] Catat login sukses: action `login`, module `auth`, ip_address
- [x] Catat login gagal: user_id null, action `login_failed`

### Middleware & Proteksi Route
- [x] `app/Http/Middleware/RoleMiddleware.php` — tolak role yang tidak sesuai (403) dan keluarkan akun nonaktif
- [x] Daftarkan alias `role` di `bootstrap/app.php` (Laravel 13: middleware alias via `->withMiddleware()`)
- [x] Grup route publik, route anggota/kategori untuk role aktif, dan route pengguna khusus `role:admin`; halaman log aktivitas belum tersedia

### Error State
- [ ] Halaman 403 & 404 sederhana (resources/views/errors/*)

### Pengujian (docs/TESTING.md)
- [ ] T-A01 login admin sukses
- [ ] T-A02 login bendahara sukses
- [ ] T-A03 password salah → error kredensial
- [ ] T-A04 email tidak terdaftar → login ditolak dengan pesan umum
- [ ] T-A05 akun nonaktif → ditolak
- [ ] T-A06 bendahara akses halaman admin → 403
- [ ] T-A07 akses `/members` tanpa login → redirect login
- [ ] T-A08 logout → session hilang

**Branch:** `feature/authentication` (buat dari `develop`)
**Bukti uji:** skenario T-A01–T-A08 lulus + link commit di docs/ROADMAP.md (Riwayat Progres)

## Fase 6 — Master Data 🔄 (implementasi awal; pengujian belum dilakukan)

### CRUD Anggota
- [x] `app/Http/Controllers/MemberController.php` — resource CRUD anggota
- [ ] `app/Http/Requests/StoreMemberRequest.php` + `UpdateMemberRequest.php` (NIM unique, format telepon)
- [x] View: index (cari + filter status + pagination), create, edit, show
- [x] Hapus/nonaktif: anggota yang punya transaksi → nonaktifkan (status inactive), bukan delete

### CRUD Kategori
- [x] `app/Http/Controllers/CategoryController.php`
- [ ] Form Request validasi: name + type unique, is_active
- [x] Validasi name + type unik dan is_active tersedia inline di controller; pemindahan ke Form Request masih terbuka
- [x] Proteksi hapus: kategori yang dipakai transaksi ditolak dengan pesan (T-K04)

### Manajemen Pengguna (khusus admin, middleware `role:admin`)
- [x] `app/Http/Controllers/UserController.php` — index, store, update, destroy (nonaktifkan)
- [x] Ubah role admin/user, aktif/nonaktif, dan reset password
- [x] Lindungi: admin tidak bisa menonaktifkan/menurunkan dirinya sendiri

### Activity Log
- [x] Catat perubahan anggota, kategori, dan pengguna (module member/category/user)

### Pengujian
- [ ] T-M01–T-M05 (anggota), T-K01–T-K04 (kategori)
- [ ] T-U01–T-U05 (manajemen pengguna; skenario ditambahkan di docs/TESTING.md)

### Catatan Integrasi 2026-11-23
- Berkas dari arsip disesuaikan dengan skema SIKOR: anggota memakai `full_name`, `nim`, `position`, `join_date`, dan `status`; jenis kategori memakai `income`/`expense`.
- Validasi saat ini masih berada di controller, belum dipindahkan ke Form Request.
- Form login, route, CRUD master data, dan middleware sudah tersambung; seluruh skenario PHPUnit T-A, T-M, T-K, dan T-U masih perlu dijalankan.
- Halaman error khusus 403/404 dan dashboard belum dibuat.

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
