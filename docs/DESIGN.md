# DESIGN.md — Konsep UIUX SIKOR

## 1. Konsep

**Modern SaaS Dashboard** — Minimalist, Professional, Clean Interface, Responsive.
Inspirasi: financial dashboard & accounting system modern (bukan template admin generik).

## 2. Design Tokens

| Token | Nilai | Keterangan |
|---|---|---|
| Font | Inter | via Google Fonts / fontsource |
| Background halaman | `bg-slate-50` | |
| Sidebar | `bg-slate-900` (Navy) | teks putih, item aktif `bg-blue-600` |
| Primary | `blue-600` | tombol utama, link, item aktif |
| Success | `emerald-600` | pemasukan, status positif |
| Danger | `red-600` | pengeluaran, aksi hapus |
| Warning | `amber-500` | status pending/pembatalan |
| Card | `bg-white` + `border-slate-200` + `rounded-xl` + shadow-sm | |
| Radius | `rounded-xl` | kartu, tombol, input |
| Padding layout | konten `p-6` di atas `bg-slate-50` | whitespace cukup |

## 3. Struktur Layout

```
┌─────────────┬───────────────────────────────────────┐
│             │  Navbar (nama halaman, cari?, profil) │
│   Sidebar   ├───────────────────────────────────────┤
│  (Slate900) │                                       │
│  logo SIKOR │   Konten utama (bg-slate-50)          │
│  menu       │   breadcrumb / judul + aksi           │
│  (aktif     │   card statistik / tabel / form       │
│  blue-600)  │                                       │
│  profil+    │                                       │
│  logout     │                                       │
└─────────────┴───────────────────────────────────────┘
```

- Sidebar collapsible di tablet/mobile (hamburger).
- Menu: Dashboard, Pemasukan, Pengeluaran, Laporan, Kegiatan, Anggota, Kategori, (Admin: Pengguna, Log Aktivitas).

## 4. Komponen Blade Reusable (resources/views/components)

| Komponen | Fungsi |
|---|---|
| `<x-button>` | varian primary/secondary/danger/ghost, state loading |
| `<x-input>` | label + error message + slot hint |
| `<x-select>` | dropdown dengan error state |
| `<x-textarea>` | textarea konsisten |
| `<x-modal>` | konfirmasi (hapus, batal transaksi) |
| `<x-badge>` | status (active/income=smerald, expense=red, dst) |
| `<x-card>` | wrapper kartu statistik |
| `<x-table>` | wrapper tabel + state kosong |
| `<x-pagination>` | pagination styling Laravel default |
| `<x-alert>` | info/success/error banner |
| `<x-toast>` | notifikasi via session flash |
| `<x-sidebar>`, `<x-navbar>` | layout utama |
| `<x-empty-state>` | ilustrasi + teks saat data kosong |

## 5. Aturan Desain (Checklist UI)

- [ ] Hierarki visual jelas (judul halaman H1, subjudul, konten)
- [ ] Whitespace cukup, tidak padat
- [ ] Typography konsisten (Inter, skala 12/14/16/20/24/30)
- [ ] Tabel mudah dibaca (hover, zebra ringan, badge status)
- [ ] Form konsisten (label atas, error merah di bawah input)
- [ ] Modal konfirmasi untuk aksi destruktif
- [ ] Toast notification setelah aksi berhasil/gagal
- [ ] Loading state (tombol disabled + spinner saat submit)
- [ ] Empty state setiap tabel/list
- [ ] Error state halaman (403/404/500 kustom sederhana)
- [ ] Responsive: desktop / tablet / smartphone
- [ ] Halaman login berdiri sendiri (terpusat, panel dua kolom di desktop)

## 6. Grafik Dashboard

- Line/bar chart Chart.js: pemasukan vs pengeluaran per bulan (6 bulan terakhir).
- Data dikirim dari controller sebagai JSON (`json_encode` array agregat) → render Chart.js di `dashboard.blade.php`.
