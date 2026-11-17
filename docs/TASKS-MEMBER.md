# TASKS-MEMBER.md — Indeks Pembagian Tugas Tim

> File ini adalah indeks. Detail tugas masing-masing anggota ada di file terpisah agar mudah diserahkan/diklaim satu per satu.

| File | Anggota | Peran | Fase | Status |
|---|---|---|---|---|
| [TASKS-ANGGOTA-1.md](TASKS-ANGGOTA-1.md) | Anggota 1 | Backend & Database | 3, 4, 10 | ✅ Fase 3–4 selesai; ⬜ Fase 10 |
| [TASKS-ANGGOTA-2.md](TASKS-ANGGOTA-2.md) | Anggota 2 | Auth & Master Data | 5, 6 | ⬜ Belum |
| [TASKS-ANGGOTA-3.md](TASKS-ANGGOTA-3.md) | Anggota 3 | Financial Transaction | 7 | ⬜ Belum |
| [TASKS-ANGGOTA-4.md](TASKS-ANGGOTA-4.md) | Anggota 4 | Frontend & Reporting | 8, 9, 11 | ⬜ Belum |

## Urutan Kerja Antar Anggota

```
Anggota 1: Fase 3–4 ✅
   └── Anggota 2: Fase 5 (auth) → Fase 6 (master data) ── sekaligus Anggota 4: layout & komponen UI
          └── Anggota 3: Fase 7 (transaksi) ── sekaligus Anggota 4: dashboard
                 └── Anggota 4: Fase 8 (kegiatan) → Fase 9 (laporan/export)
                        └── Semua anggota: Fase 10 (testing) → Fase 11 (dokumentasi/presentasi)
```

## Ketentuan Umum Semua Anggota

1. Kerja di feature branch milikmu, jangan commit langsung ke main.
2. Sebelum mulai: `git checkout develop && git pull` lalu `git checkout -b feature/<nama>`.
3. Setelah selesai: push branch → buat PR ke `develop` → minta review 1 anggota lain.
4. Commit pakai prefix: `feat:`, `fix:`, `docs:`, `style:`, `refactor:`, `test:`.
5. Update `docs/DAILY-LOG.md` setiap sesi kerja (tanggal, pekerjaan, kendala, % progres, link commit).
6. Jangan ubah file modul anggota lain tanpa koordinasi — file yang rawan konflik: `routes/web.php`, `bootstrap/app.php`, `database/seeders/DatabaseSeeder.php`.
7. Setiap fitur wajib teruji (manual + PHPUnit) sebelum PR di-merge.
8. Update checklist status di file tugas mu sendiri.

## Referensi Bersama

- docs/ROADMAP.md — urutan 12 fase, milestone, dependensi
- docs/PRD.md — aturan bisnis & keputusan desain (wajib dipatuhi)
- docs/DATABASE.md — acuan tabel/kolom/relasi
- docs/DESIGN.md — acuan desain UIUX & komponen
- docs/TESTING.md — skenario uji dengan ID (T-A01 dst)
- docs/API-DOCUMENTATION.md — daftar route yang direncanakan
