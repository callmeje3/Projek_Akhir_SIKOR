# Tugas Anggota 2 — Authentication & Master Data

> Update status checklist ini setiap selesai satu tugas. Referensi umum: docs/TEAM.md, docs/ROADMAP.md (termasuk Rencana Route), docs/PRD.md (role & aturan), docs/TESTING.md.

## Ringkasan Peran
- Fase 5 (Authentication) dan Fase 6 (Master Data) — keduanya belum mulai
- Modul: login/logout, middleware role, CRUD anggota, CRUD kategori, manajemen pengguna

## Fase 5 — Authentication ⬜ (mulai dulu — fase paling awal untukmu)

### Halaman & Controller
- [ ] `resources/views/auth/login.blade.php` — form email+password, pesan error, desain sesuai docs/DESIGN.md
- [ ] `app/Http/Controllers/AuthController.php` — showLoginForm, login, logout
- [ ] Validasi login di Form Request (`app/Http/Requests/LoginRequest.php`)
- [ ] Cek `is_active` saat login: akun nonaktif ditolak dengan pesan
- [ ] Redirect: guest → login, sudah login → dashboard
- [ ] Logout: POST (bukan GET), invalidate session + regenerate token

### Activity Log (kerja sama struktur dari Anggota 1)
- [ ] Catat login sukses: action `login`, module `auth`, ip_address
- [ ] Catat login gagal: user_id null, action `login_failed`

### Middleware & Proteksi Route
- [ ] `app/Http/Middleware/RoleMiddleware.php` — tolak role yang tidak sesuai (403)
- [ ] Daftarkan alias `role` di `bootstrap/app.php` (Laravel 13: middleware alias via `->withMiddleware()`)
- [ ] Grup route: publik (login), `auth` (semua modul), `role:admin` (pengguna & log aktivitas)

### Error State
- [ ] Halaman 403 & 404 sederhana (resources/views/errors/*)

### Pengujian (docs/TESTING.md)
- [ ] T-A01 login admin sukses
- [ ] T-A02 login bendahara sukses
- [ ] T-A03 password salah → error kredensial
- [ ] T-A04 email tidak terdaftar → error validasi
- [ ] T-A05 akun nonaktif → ditolak
- [ ] T-A06 bendahara akses halaman admin → 403
- [ ] T-A07 akses dashboard tanpa login → redirect login
- [ ] T-A08 logout → session hilang

**Branch:** `feature/authentication` (buat dari `develop`)
**Bukti uji:** skenario T-A01–T-A08 lulus + link commit di docs/ROADMAP.md (Riwayat Progres)

## Fase 6 — Master Data ⬜ (setelah Fase 5 selesai)

### CRUD Anggota
- [ ] `app/Http/Controllers/MemberController.php` — resource penuh
- [ ] `app/Http/Requests/StoreMemberRequest.php` + `UpdateMemberRequest.php` (NIM unique, format telepon)
- [ ] View: index (cari + filter status + pagination), create, edit, show
- [ ] Hapus/nonaktif: anggota yang punya transaksi → nonaktifkan (status inactive), bukan delete

### CRUD Kategori
- [ ] `app/Http/Controllers/CategoryController.php`
- [ ] Form Request validasi: name + type unique, is_active
- [ ] Proteksi hapus: kategori yang dipakai transaksi ditolak dengan pesan (T-K04)

### Manajemen Pengguna (khusus admin, middleware `role:admin`)
- [ ] `app/Http/Controllers/UserController.php` — index, store, update, destroy (nonaktifkan)
- [ ] Ubah role admin/user, aktif/nonaktif, reset password
- [ ] Lindungi: admin tidak bisa menonaktifkan/menurunkan dirinya sendiri

### Activity Log
- [ ] Catat perubahan anggota, kategori, dan pengguna (module member/category/user)

### Pengujian
- [ ] T-M01–T-M05 (anggota), T-K01–T-K04 (kategori)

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
