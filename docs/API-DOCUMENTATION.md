# API-DOCUMENTATION.md — Daftar Route SIKOR

> Semua route berbasis **web** (Blade), bukan REST API. Dokumen ini merancang daftar endpoint yang akan dibuat di `routes/web.php` (FASE 3–9). Perbarui setiap route berubah.

## Rencana Route

### Authentication
| Method | URI | Nama | Middleware | Keterangan |
|---|---|---|---|---|
| GET | /login | login.show | guest | Halaman login |
| POST | /login | login.store | guest | Proses login |
| POST | /logout | logout | auth | Proses logout |

### Halaman terproteksi (middleware: auth)
| Method | URI | Nama | Keterangan |
|---|---|---|---|
| GET | /dashboard | dashboard | Statistik + grafik |
| GET | /members | members.index | daftar + search/filter/pagination |
| GET | /members/create, POST /members | members.create/store | tambah |
| GET | /members/{id}, GET /members/{id}/edit | members.show/edit | detail & form edit |
| PUT/DELETE | /members/{id} | members.update/destroy | ubah/nonaktif |
| GET | /categories, POST /categories | categories.index/store | daftar + tambah |
| PUT/DELETE | /categories/{id} | categories.update/destroy | ubah/hapus (proteksi terpakai) |
| GET | /transactions/income | income.index | daftar pemasukan + filter |
| GET | /transactions/income/create, POST | income.create/store | tambah |
| GET/PUT/DELETE | /transactions/{id} | transaksi detail/update/destroy | |
| POST | /transactions/{id}/cancel | transactions.cancel | batal transaksi |
| (sama pola) | /transactions/expense | expense.* | pengeluaran |
| GET | /activities | activities.index | daftar kegiatan |
| GET/POST/PUT/DELETE | /activities* | activities.* | CRUD kegiatan |
| POST | /activities/{id}/documents | activities.documents | upload foto/dokumen |
| DELETE | /documents/{id} | documents.destroy | hapus dokumen |
| GET | /reports | reports.index | laporan seluruh transaksi + filter |
| GET | /reports/pdf, /reports/excel | reports.pdf/excel | export |
| **admin only** | | | |
| GET | /users, POST /users | users.* | manajemen akun |
| PUT/DELETE | /users/{id} | users.update/destroy | ubah/nonaktif/reset password |
| GET | /activity-logs | activity-logs.index | log aktivitas |

## Catatan
- Semua endpoint mutasi (POST/PUT/DELETE) memerlukan CSRF token (`@csrf`).
- Validasi memakai Form Request; error mengembalikan redirect back dengan `errors` bag.
- Detail request/response per endpoint ditambahkan setelah modul dibuat.
