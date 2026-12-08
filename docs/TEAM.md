# TEAM.md — Panduan Tim & Pembagian Tugas SIKOR

> Untuk semua anggota. Baca ini sebelum mulai; checklist detail ada di file tugas masing-masing.
> Progres proyek: [ROADMAP.md](ROADMAP.md) — selalu diperbarui setiap sesi kerja.

## 1. Masuk ke Repo (untuk pemilik repo: Anggota 1)

Repo: **https://github.com/callmeje3/Projek_Akhir_SIKOR** (private)

1. Minta tiap anggota kirim **username GitHub** mereka (jika belum punya akun: daftar gratis di github.com).
2. Buka repo di browser → **Settings → Collaborators → Add people** → ketik username/email teman → pilih **Write** → **Add**.
3. Teman cek email/notifikasi GitHub → **Accept invitation**.

Alternatif lewat terminal (Anggota 1, setelah tahu username):
```powershell
gh api repos/callmeje3/Projek_Akhir_SIKOR/collaborators/USERNAME -X PUT -f permission=push
```

## 2. Setup Komputer Anggota (prasyarat)

Install dulu (sama seperti Anggota 1):
1. PHP 8.3+ — https://php.new/install/windows atau XAMPP
2. Composer
3. Node.js + npm
4. Git
5. XAMPP (MySQL)

## 3. Clone & Jalankan Pertama Kali

```powershell
# clone repo
git clone https://github.com/callmeje3/Projek_Akhir_SIKOR.git
cd Projek_Akhir_SIKOR

# dependensi PHP & JS
composer install
npm install

# konfigurasi lingkungan (JANGAN pakai .env punya orang lain)
copy .env.example .env
php artisan key:generate

# sesuaikan database di .env (MySQL XAMPP lokal masing-masing)
# DB_CONNECTION=mysql, DB_DATABASE=sikor, DB_USERNAME=root, DB_PASSWORD=

# jalankan MySQL dari XAMPP Control Panel, lalu:
php artisan migrate --seed
npm run build
php artisan serve   # buka http://localhost:8000
```

Akun demo: `admin@sikor.test` / `admin123` — `bendahara@sikor.test` / `bendahara123`

## 4. Peran & Pembagian Tugas (4 Anggota)

| File | Anggota | Peran | Fase | Status |
|---|---|---|---|---|
| [TASKS-ANGGOTA-1.md](TASKS-ANGGOTA-1.md) | Anggota 1 | Backend & Database | 3, 4, 10 | ✅ Fase 3–4 selesai; 🔄 Fase 10 (60%) |
| [TASKS-ANGGOTA-2.md](TASKS-ANGGOTA-2.md) | Anggota 2 | Auth & Master Data | 5, 6 | ✅ Selesai 2026-11-23 (31 test modul lulus) |
| [TASKS-ANGGOTA-3.md](TASKS-ANGGOTA-3.md) | Anggota 3 | Financial Transaction | 7 | ✅ Selesai 2026-12-08 (17 test modul lulus) |
| [TASKS-ANGGOTA-4.md](TASKS-ANGGOTA-4.md) | Anggota 4 | Frontend & Reporting | 8, 9, 11 | ⬜ Belum |

## 5. Urutan Kerja Antar Anggota

```
Anggota 1: Fase 3–4 ✅
   └── Anggota 2: Fase 5 (auth) → Fase 6 (master data) ── sekaligus Anggota 4: layout & komponen UI
          └── Anggota 3: Fase 7 (transaksi) ── sekaligus Anggota 4: dashboard
                 └── Anggota 4: Fase 8 (kegiatan) → Fase 9 (laporan/export)
                        └── Semua anggota: Fase 10 (testing) → Fase 11 (dokumentasi/presentasi)
```

## 6. Alur Kerja Git

- `main` — stabil, siap demo (jangan commit langsung)
- `develop` — integrasi fitur
- Feature branch: `feature/authentication`, `feature/member-management`, `feature/category-management`, `feature/ui-components`, `feature/transaction-management`, `feature/activity-documentation`, `feature/dashboard`, `feature/financial-report`
- Commit: `feat|fix|docs|style|refactor|test: keterangan singkat`
- Alur: Issue → branch → kerja → commit → PR ke develop → code review → merge

```powershell
# 1. Ambil versi terbaru
git checkout develop
git pull origin develop

# 2. Buat branch fitur milikmu (lihat file tugas masing-masing)
git checkout -b feature/authentication   # contoh untuk Anggota 2

# 3. Kerja, lalu commit bertahap dengan pesan jelas
git add .
git commit -m "feat: halaman login"

# 4. Push branch
git push -u origin feature/authentication

# 5. Buat Pull Request di GitHub: feature/xxx -> develop
#    Minta review 1 anggota lain, lalu merge.
```

Aturan penting:
- Jangan commit langsung ke `main`.
- `main` = versi stabil demo · `develop` = hasil gabungan fitur.
- Pull sebelum mulai & sebelum PR agar tidak konflik.
- File rawan konflik (koordinasi dulu): `routes/web.php`, `bootstrap/app.php`, `database/seeders/DatabaseSeeder.php`, layout Blade.

## 7. Ketentuan Umum Semua Anggota

1. Kerja di feature branch milikmu, jangan commit langsung ke main.
2. Sebelum mulai: `git checkout develop && git pull` lalu `git checkout -b feature/<nama>`.
3. Setelah selesai: push branch → buat PR ke `develop` → minta review 1 anggota lain.
4. Commit pakai prefix: `feat:`, `fix:`, `docs:`, `style:`, `refactor:`, `test:`.
5. Update **docs/ROADMAP.md** setiap sesi kerja (status fase + tambah baris di Riwayat Progres).
6. Jangan ubah file modul anggota lain tanpa koordinasi — file rawan konflik: `routes/web.php`, `bootstrap/app.php`, `database/seeders/DatabaseSeeder.php`.
7. Setiap fitur wajib teruji (manual + PHPUnit) sebelum PR di-merge.
8. Update checklist status di file tugasmu sendiri.

## 8. Dokumen Wajib Dibaca

| Dokumen | Isi |
|---|---|
| [ROADMAP.md](ROADMAP.md) | Status 12 fase, milestone, checklist penilaian, rencana route, riwayat progres |
| [PRD.md](PRD.md) | Aturan bisnis (saldo, pembatalan, role) — wajib patuh |
| [DATABASE.md](DATABASE.md) | ERD, struktur tabel & relasi |
| [DESIGN.md](DESIGN.md) | Desain UIUX & komponen — wajib konsisten |
| [TESTING.md](TESTING.md) | Skenario uji dengan ID (T-A01 dst) + hasil pengujian |
| File tugasmu | Checklist, file tanggung jawab, branch, cara uji |

## 9. Kalau Ada Masalah

- Konflik merge: jangan paksa. `git pull origin develop` di branch-mu, selesaikan konflik, lalu push lagi.
- Error aplikasi: cek `.env`, jalankan `php artisan migrate:fresh --seed` untuk reset data uji.
- Bingung tugas: buka file tugas anggotamu, tanya di grup tim.
