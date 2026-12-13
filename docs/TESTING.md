# TESTING.md — Rencana Pengujian SIKOR

> Framework: PHPUnit (bawaan Laravel 13). Penguji: penanggung jawab modul masing-masing.
> Pengujian dilakukan saat modul selesai (fase 5–9) dan regresi di fase 10.

## 1. Daftar Skenario

### Authentication (Anggota 2)
| ID | Skenario | Harapan |
|---|---|---|
| T-A01 | Login email+password benar (admin) | Redirect ke `/dashboard`, session aktif (dashboard sementara redirect ke daftar anggota) |
| T-A02 | Login benar (bendahara/user) | Redirect ke `/dashboard` (sementara redirect ke daftar anggota) |
| T-A03 | Password salah | Kembali ke login + error "kredensial salah" |
| T-A04 | Email tidak terdaftar | Login ditolak dengan pesan umum tanpa mengungkap status akun |
| T-A05 | Akun `is_active = false` | Ditolak dengan pesan akun nonaktif |
| T-A06 | Akses halaman admin sebagai bendahara | 403 / redirect |
| T-A07 | Akses `/members` tanpa login | Redirect ke /login |
| T-A08 | Logout | Session hilang, redirect login |

### Anggota (Anggota 2)
| ID | Skenario | Harapan |
|---|---|---|
| T-M01 | Tambah anggota valid | Tersimpan, muncul di list + toast |
| T-M02 | NIM duplikat | Error validasi "NIM sudah dipakai" |
| T-M03 | Edit anggota | Data terubah |
| T-M04 | Hapus anggota yang sudah memiliki transaksi | status berubah menjadi inactive; data tetap di DB |
| T-M05 | Cari + filter status + pagination | Hasil sesuai |

### Kategori (Anggota 2)
| ID | Skenario | Harapan |
|---|---|---|
| T-K01 | Tambah kategori valid | Tersimpan |
| T-K02 | Nama+type duplikat | Error validasi |
| T-K03 | Hapus kategori belum dipakai | Berhasil |
| T-K04 | Hapus kategori yang dipakai transaksi | Ditolak + pesan |

### Manajemen Pengguna (Anggota 2)
| ID | Skenario | Harapan |
|---|---|---|
| T-U01 | Admin menambah pengguna dengan data valid | Pengguna tersimpan dan tampil di daftar |
| T-U02 | Admin mengubah role/status pengguna | Perubahan tersimpan sesuai nilai `admin`/`user` dan aktif/nonaktif |
| T-U03 | Admin mengisi kata sandi baru | Kata sandi tersimpan dalam bentuk hash dan dapat dipakai login |
| T-U04 | Admin mencoba menurunkan role atau menonaktifkan akunnya sendiri | Perubahan ditolak |
| T-U05 | Bendahara membuka halaman `/users` | Akses ditolak (403) |

### Penyempurnaan Admin (2026-12-07)
| ID | Skenario | Harapan |
|---|---|---|
| T-AD01 | Admin membuka `/admin` | Ringkasan pengguna/anggota/kategori/log tampil |
| T-AD02 | Bendahara membuka `/admin` | Akses ditolak (403) |
| T-AD03 | `/dashboard` per role | Admin → `/admin`, bendahara → daftar anggota |
| T-AD04 | Filter log aktivitas (modul, aksi, pengguna, tanggal, pencarian) | Hanya log yang cocok tampil |
| T-AD05 | Export CSV log aktivitas | File CSV sesuai filter; bendahara ditolak |
| T-AD06 | Reaktivasi akun nonaktif + statistik pengguna | Akun aktif kembali + log `reactivated`; kartu statistik tampil |
| T-AD07 | Profil & ubah kata sandi sendiri | Data tersimpan; kata sandi baru ter-hash; kata sandi lama wajib benar |

### Transaksi (Anggota 3)
| ID | Skenario | Harapan |
|---|---|---|
| T-T01 | Tambah pemasukan valid | Tersimpan, nomor `TRX-IN-...` |
| T-T02 | Tambah pengeluaran valid | Tersimpan, nomor `TRX-EX-...` |
| T-T03 | Nominal ≤ 0 | Error validasi |
| T-T04 | Kategori expense dipakai untuk income | Error validasi (salah jenis) |
| T-T05 | Pengeluaran melebihi saldo | Ditolak "saldo tidak cukup" |
| T-T06 | Edit transaksi | Data terubah + log `updated` tercatat |
| T-T07 | Batal transaksi | status=cancelled, saldo kembali, log tercatat |
| T-T08 | Saldo dashboard = income − expense aktif | Angka sesuai query manual |
| T-T09 | Upload bukti (file > 2MB / format salah) | Error validasi |

### Kegiatan & Dokumentasi (Anggota 4)
| ID | Skenario | Harapan |
|---|---|---|
| T-G01 | Tambah kegiatan | Tersimpan, status planned |
| T-G02 | Upload foto + dokumen | File tersimpan di storage, entri di tabel |
| T-G03 | Hapus kegiatan dengan transaksi aktif | Ditolak |
| T-G04 | Hapus kegiatan tanpa transaksi | Berhasil + dokumen terhapus |
| T-G05 | Hubungkan transaksi ke kegiatan | Terlihat di detail kegiatan |

### Laporan (Anggota 4)
| ID | Skenario | Harapan |
|---|---|---|
| T-L01 | Filter periode tanggal | Hanya transaksi rentang tsb |
| T-L02 | Filter kategori | Hanya kategori tsb |
| T-L03 | Total income/expense/saldo akhir | Sesuai rekap manual |
| T-L04 | Cetak (print) | Layout laporan rapi |
| T-L05 | Export PDF | File PDF terbentuk |
| T-L06 | Export Excel | File xlsx terbentuk |

## 2. Cara Menjalankan

```powershell
# setelah project Laravel tersedia
php artisan test
# atau
vendor\bin\phpunit

# jika PHP lokal menonaktifkan ekstensi SQLite:
php -d extension=pdo_sqlite -d extension=sqlite3 vendor/bin/phpunit
```

## 3. Hasil Pengujian (diisi saat pengerjaan)

| Tanggal | ID Skenario | Hasil | Catatan |
|---|---|---|---|
| 2026-11-17 | T-T08 (saldo) | ✅ LULUS | BalanceServiceTest: 4 test (active-only, filter periode, DB kosong, cocok query manual) |
| 2026-11-17 | Nomor transaksi | ✅ LULUS | TransactionNumberServiceTest: 4 test (format IN/EX, urutan harian, counter terpisah) |
| 2026-11-17 | Security mass assignment | ✅ LULUS | MassAssignmentTest: 4 test (password/remember_token hidden, role default, hashing bcrypt) |
| 2026-11-17 | Security session | ✅ REVIEW OK | driver database, http_only=true, same_site=lax — aman untuk lokal/bootcamp |
| 2026-11-17 | Performance index | ✅ REVIEW OK | SHOW INDEX transactions: 9 index terpasang (PK, unique nomor, 4 FK, type+date, date, status) |
| 2026-11-17 | Regresi penuh | ✅ LULUS | `php artisan test` → 14 tests, 28 assertions, 0 failure |
| 2026-11-23 | Test fitur fase 5–6 | ✅ LULUS | 31 tests, 112 assertions: auth, anggota, kategori, pengguna, activity log, halaman error |
| 2026-11-23 | Regresi penuh | ✅ LULUS | `php artisan test`: 45 tests, 141 assertions, 0 failure |
| 2026-11-23 | Pemeriksaan kualitas | ✅ LULUS | Pint, `php artisan view:cache`, `php artisan route:list` (25 route), dan `git diff --check` |
| 2026-12-07 | T-AD01–T-AD07 | ✅ LULUS | 14 test baru: pusat admin, otorisasi, redirect dashboard, filter & export CSV log, reaktivasi + statistik pengguna, profil & kata sandi |
| 2026-12-07 | Regresi penuh | ✅ LULUS | `php artisan test`: 59 tests, 187 assertions, 0 failure |
| 2026-12-07 | Pemeriksaan kualitas | ✅ LULUS | Pint, `php artisan view:cache`, `php artisan route:list` (30 route) |
| 2026-12-08 | T-T01–T-T02 | ✅ LULUS | 2 test: nomor `TRX-IN`/`TRX-EX` otomatis, status active, relasi user, log `created` + activity log |
| 2026-12-08 | T-T03–T-T04 | ✅ LULUS | Nominal 0/negatif dan kategori beda jenis ditolak; tidak ada transaksi tersimpan |
| 2026-12-08 | T-T05 | ✅ LULUS | Pengeluaran melebihi saldo ditolak; pengeluaran tepat sebesar saldo diterima hingga saldo 0 |
| 2026-12-08 | T-T06 | ✅ LULUS | Edit tersimpan, log `updated` menyimpan nominal lama/baru, activity log tercatat |
| 2026-12-08 | T-T07 | ✅ LULUS | Status `cancelled`, `cancelled_at` terisi, saldo kembali, log + activity log tercatat |
| 2026-12-08 | T-T08 | ✅ LULUS | Saldo hanya menghitung transaksi active; sama dengan query manual dan tampil di halaman index |
| 2026-12-08 | T-T09 | ✅ LULUS | Bukti > 2 MB dan format txt ditolak; PDF valid tersimpan dan tampil di detail |
| 2026-12-08 | Bukti & filter tambahan | ✅ LULUS | Ganti/hapus bukti, filter jenis/status/pencarian, guard jenis route, edit transaksi cancelled ditolak |
| 2026-12-08 | Regresi penuh | ✅ LULUS | 62 tests, 237 assertions, 0 failure (PHPUnit dengan ekstensi `pdo_sqlite`/`sqlite3` eksplisit) |
| 2026-12-08 | Pemeriksaan kualitas | ✅ LULUS | Pint, `php artisan view:cache`, `php artisan route:list` (41 route), dan `git diff --check` |
| 2026-12-10 | Regresi pasca-merge | ✅ LULUS | `php artisan test`: 108 tests, 480 assertions, 0 failure setelah merge `feature/financial-report` ke `main` |

**Status:** skenario auth/master data, penyempurnaan admin, dan transaksi (T-T01–T-T09) telah diuji dan lulus. Regresi mencakup test foundation, fitur fase 5–6, penyempurnaan admin, serta modul transaksi fase 7.
