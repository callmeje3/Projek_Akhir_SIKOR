# ONBOARDING-TIM.md — Panduan Kolaborasi & Setup untuk Anggota Tim

> Untuk Anggota 2, 3, 4. Baca ini sebelum mulai mengerjakan tugas di docs/TASKS-ANGGOTA-2/3/4.md.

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

## 4. Alur Kerja Git Tiap Anggota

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
- Commit prefix: `feat:` `fix:` `docs:` `style:` `refactor:` `test:`.
- Pull sebelum mulai & sebelum PR agar tidak konflik.
- File rawan konflik (koordinasi dulu): `routes/web.php`, `bootstrap/app.php`, `DatabaseSeeder.php`.

## 5. Dokumen Wajib Dibaca Anggota

| Dokumen | Isi |
|---|---|
| docs/TASKS-ANGGOTA-2/3/4.md | Tugasmu sendiri (checklist, file, branch, cara uji) |
| docs/PRD.md | Aturan bisnis (saldo, pembatalan, role) — wajib patuh |
| docs/DESIGN.md | Desain UIUX & komponen — wajib konsisten |
| docs/DATABASE.md | Struktur tabel & relasi |
| docs/TESTING.md | Skenario uji dengan ID (T-A01 dst) |
| docs/DAILY-LOG.md | Isi log harian setiap sesi kerja |

## 6. Kalau Ada Masalah

- Konflik merge: jangan paksa. `git pull origin develop` di branch-mu, selesaikan konflik, lalu push lagi.
- Error aplikasi: cek `.env`, jalankan `php artisan migrate:fresh --seed` untuk reset data uji.
- Bingung tugas: buka file tugas anggotamu, tanya di grup tim.
