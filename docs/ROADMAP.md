# ROADMAP.md — Roadmap Pengembangan SIKOR

> Diperbarui seiring progres. Status per 2026-11-17: Fase 1–4 selesai.

## 1. Peta Roadmap 12 Fase

| Fase | Nama | Status | Durasi (est.) | Dependensi |
|---|---|---|---|---|
| 1 | Requirement Analysis | ✅ Selesai | — | — |
| 2 | System Design | ✅ Selesai | — | Fase 1 |
| 3 | Project Setup | ✅ Selesai | — | Fase 2 |
| 4 | Database Development | ✅ Selesai | — | Fase 3 |
| 5 | Authentication | ⬜ Belum | 2–3 hari | Fase 4 |
| 6 | Master Data | ⬜ Belum | 3–4 hari | Fase 5 |
| 7 | Financial Transactions | ⬜ Belum | 4–5 hari | Fase 6 |
| 8 | Activity Management | ⬜ Belum | 2–3 hari | Fase 7 |
| 9 | Dashboard & Reporting | ⬜ Belum | 3–4 hari | Fase 7–8 |
| 10 | Testing & Refinement | 🔄 Berjalan (Anggota 1: 14/14 test lulus; sisa menunggu Fase 5/7/9) | 3–4 hari | Fase 9 |
| 11 | Documentation & Presentation | ⬜ Belum | 2–3 hari | Fase 10 |
| 12 | Deployment (opsional) | ⬜ Belum | 1–2 hari | Fase 11 |

## 2. Milestone Utama

| Milestone | Isi | Target |
|---|---|---|
| **M1 — Foundation** | Laravel terpasang, 8 tabel + seeder siap (Fase 3–4) | ✅ Tercapai |
| **M2 — Akses & Master** | Login 2 role, CRUD anggota/kategori/pengguna (Fase 5–6) | Setelah Fase 6 |
| **M3 — Inti Keuangan** | CRUD pemasukan/pengeluaran, saldo, bukti, cancel (Fase 7) | Setelah Fase 7 |
| **M4 — Fitur Lengkap** | Kegiatan, dashboard, grafik, laporan + export (Fase 8–9) | Setelah Fase 9 |
| **M5 — Siap Demo** | Test suite, UI polish, README + screenshot (Fase 10–11) | Sebelum presentasi |
| **M6 — Online** | Hosting (opsional, bobot 0) (Fase 12) | Opsional |

## 3. Alur Dependensi Antar Fase

```
FASE 3 (Setup) ✅
   └── FASE 4 (Database) ✅
          └── FASE 5 (Auth) ── FASE 6 (Master Data) ── FASE 7 (Transaksi)
                                   │                            │
                                   │                     ┌──────┴──────┐
                                   │                FASE 8 (Kegiatan)  FASE 9 (Dashboard/Laporan)
                                   │                            └──────┬──────┘
                                   │                      FASE 10 (Testing)
                                   │                            │
                                   │                      FASE 11 (Docs/Presentasi)
                                   │                            │
                                   │                      FASE 12 (Deploy, opsional)
```

## 4. Status Kriteria Penilaian (bobot 100)

Sumber detail: docs/TASK-TRACKING.md seksi 4. Ringkasan: kriteria #1–#7 sudah terpenuhi (40 poin), #2–#3 lanjut diperteguh di Fase 5–9, #8–#10 dikerjakan Fase 5–9, #11–#12 opsional.

## 5. Aturan Menjalankan Fase

1. Satu fase dikerjakan satu anggota penanggung jawab (lihat docs/TASKS-MEMBER.md).
2. Bekerja di feature branch, berakhir Pull Request ke `develop`.
3. Setiap fase ditutup dengan: uji lulus + update TASK-TRACKING.md + DAILY-LOG.md + commit.
4. Fase berikutnya tidak dimulai sebelum fase sebelumnya diverifikasi.

## 6. Riwayat Progres Fase

| Tanggal | Fase | Ringkasan |
|---|---|---|
| 2026-11-17 | 1–2 | PRD, ERD, rancangan DB, konsep UIUX, checklist penilaian |
| 2026-11-17 | 3 | Laravel 13.17 + Tailwind 4 + repo GitHub (main/develop) |
| 2026-11-17 | 4 | 8 migration + 8 model + 8 factory + 3 seeder, saldo demo Rp 47 juta |
| 2026-11-17 | 10 (Anggota 1) | BalanceService + 3 test suite, 14/14 lulus, security & performance review |
