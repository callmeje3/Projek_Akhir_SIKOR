# PRD — Product Requirements Document
# SIKOR — Sistem Informasi Kas Organisasi Mahasiswa

> Dokumen ini adalah hasil analisis kebutuhan (FASE 1). Diperbarui setiap ada perubahan kebutuhan.

---

## 1. Ringkasan Produk

| Item | Keterangan |
|---|---|
| Nama | SIKOR (Sistem Informasi Kas Organisasi Mahasiswa) |
| Jenis | Web-based Financial Management System |
| Target pengguna | Pengurus organisasi mahasiswa (Admin & User (Bendahara)) |
| Tujuan | Mengelola pemasukan, pengeluaran, saldo, laporan, anggota, dan dokumentasi kegiatan secara digital, transparan, dan akurat |

## 2. Peran Pengguna (Role)

### Admin
- Semua akses: anggota, kategori, transaksi, kegiatan, laporan, dashboard.
- Khusus admin: manajemen akun pengguna (tambah/ubah/nonaktif/role/reset password) dan melihat activity log.

### USer (Bendahara) (label tampilan, nilai DB = `user`)
- Semua akses kecuali manajemen pengguna dan activity log.

### Keputusan desain role (sesuai catatan penilaian bootcamp)
- Nilai di database: `admin` dan `user` (enum).
- Label tampilan: `admin` → "Admin", `user` → "Bendahara".
- Pemetaan ini dijelaskan ke penguji sebagai pemenuhan kriteria "minimal dua jenis akun".

## 3. Daftar Fitur (Feature List)

| Kode | Fitur | Prioritas | Penanggung Jawab |
|---|---|---|---|
| F01 | Autentikasi (login, logout, session, middleware role) | Tinggi | Anggota 2 |
| F02 | Dashboard (statistik, grafik, riwayat, filter periode) | Tinggi | Anggota 4 |
| F03 | Manajemen Anggota (CRUD, cari, filter, pagination) | Tinggi | Anggota 2 |
| F04 | Manajemen Kategori (CRUD, proteksi hapus jika dipakai) | Tinggi | Anggota 2 |
| F05 | Manajemen Pemasukan (CRUD, bukti, filter, cancel) | Tinggi | Anggota 3 |
| F06 | Manajemen Pengeluaran (CRUD, bukti, filter, cancel, cek saldo) | Tinggi | Anggota 3 |
| F07 | Dokumentasi Kegiatan (CRUD, foto, dokumen, relasi transaksi) | Sedang | Anggota 4 |
| F08 | Laporan Keuangan (filter, ringkasan, cetak, PDF, Excel) | Tinggi | Anggota 4 |
| F09 | Manajemen Pengguna (admin only) | Sedang | Anggota 2 |
| F10 | Activity Log | Sedang | Anggota 1 |

## 4. Aturan Bisnis (Business Rules)

1. **Saldo** = SUM(transaksi `status=active`, type=income) − SUM(type=expense, status=active). Saldo **tidak disimpan** sebagai kolom, selalu dihitung dari data agar konsisten.
2. **Nominal uang** memakai `decimal(14,2)` — dilarang memakai float.
3. **Pengeluaran tidak boleh membuat saldo negatif** — divalidasi di Service (backend) dalam database transaction.
4. **Pembatalan transaksi** tidak menghapus data: kolom `status` berubah menjadi `cancelled` + `cancelled_at`. Transaksi cancelled tidak masuk perhitungan saldo.
5. **Nomor transaksi** auto-generate, format `TRX-{TIPE}-{YYYYMMDD}-{nomorurut_harian}` contoh: `TRX-IN-20261117-0001`. Dibuat di dalam DB transaction untuk mencegah duplikat.
6. **Kategori** tidak bisa dihapus jika sudah dipakai transaksi — tampilkan pesan dan tolak.
7. **Anggota** yang punya transaksi tidak dihapus, hanya dinonaktifkan (status `inactive`).
8. **Kegiatan** tidak boleh dihapus jika masih punya transaksi terkait aktif — pilih batalkan transaksi dulu.
9. **Upload bukti/foto**: maksimal 2 MB per file, format jpg/png/webp/pdf, nama file diacak (`storeAs` unik), disimpan di disk `public`.
10. **Validasi backend wajib** di Form Request; frontend hanya pelengkap UX.
11. **Operasi keuangan multi-tabel** (nomor transaksi + insert + log) memakai `DB::transaction()`.

## 5. Evaluasi Kelengkapan PRD & Kebutuhan yang Diklarifikasi

Kebutuhan awal dari README sudah baik. Daftar berikut adalah hal yang belum eksplisit dan kini **sudah diputuskan** (dipakai sebagai acuan tim):

| No | Isu yang belum jelas | Keputusan | Alasan |
|---|---|---|---|
| 1 | Nilai role di DB vs label tampilan | DB: `admin`/`user`; label: Admin/Bendahara | Memenuhi kriteria bootcamp "minimal dua jenis akun (user & admin)" |
| 2 | Mekanisme pembatalan transaksi | Flag `status = cancelled` + `cancelled_at`, bukan DELETE | Jejak audit tetap ada, saldo konsisten |
| 3 | Format nomor transaksi | `TRX-IN/EX-YYYYMMDD-XXXX` | Mudah dibaca & unik |
| 4 | Saldo disimpan atau dihitung | Dihitung via query agregat | Menghindari ketidaksesuaian angka manual (sesuai ketentuan README) |
| 5 | Library grafik | Chart.js (CDN/local via npm) | Ringan, populer, tanpa framework berat |
| 6 | Export PDF | `barryvdh/laravel-dompdf` | Standar de-facto Laravel |
| 7 | Export Excel | `maatwebsite/excel` | Standar de-facto Laravel |
| 8 | Anggota vs akun pengguna | Terpisah; anggota bukan pengguna aplikasi | Anggota organisasi tidak semuanya punya akses login |
| 9 | Bahasa antarmuka | Indonesia | Pengguna organisasi mahasiswa Indonesia |
| 10 | Jumlah foto per kegiatan | Tidak dibatasi (tabel activity_documents) | Fleksibel, tetap rapi via tabel khusus |

## 6. Batasan (Constraints)

- Teknologi wajib: Laravel (v13 atau stabil terbaru), PHP ≥ 8.3, Blade, Tailwind CSS 4, Vite, MySQL, XAMPP.
- Tanpa Bootstrap, tanpa template admin generik, tanpa React/Vue.
- Lokal (offline) tidak wajib deploy — deployment opsional, bobot 0.
- Waktu: proyek akhir bootcamp, tim 4 orang.

## 7. Kriteria Penerimaan (Acceptance Criteria)

- [x] Direncanakan — baris di bawah di-*check* saat sudah diimplementasi & diuji (lihat ROADMAP.md bagian Checklist Kriteria Penilaian)
- Login admin & bendahara berhasil; akses halaman terproteksi oleh middleware.
- CRUD penuh: anggota, kategori, pemasukan, pengeluaran, kegiatan, pengguna.
- Saldo tidak pernah negatif; pembatalan transaksi mengembalikan saldo dengan benar.
- Laporan bisa difilter periode/kategori, dicetak, dan diekspor PDF/Excel.
- Dashboard menampilkan statistik + grafik + riwayat.
- Activity log mencatat login, transaksi, perubahan anggota/kategori/dokumentasi.
