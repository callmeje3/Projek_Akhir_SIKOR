# DEPLOYMENT.md — Rencana Deployment SIKOR (Opsional)

> Kriteria deployment bobot 0 (opsional). Fokus utama tetap aplikasi lokal XAMPP yang benar.
> Diisi saat memasuki FASE 12.

## Opsi yang Direncanakan
1. **Shared hosting / VPS** — upload build, konfigurasi .env production, MySQL production.
2. **Hosting PHP gratis/turbo** (mis. demo untuk presentasi).

## Checklist (belum dijalankan)
- [ ] APP_ENV=production, APP_DEBUG=false
- [ ] APP_KEY unik, APP_URL benar
- [ ] Database production dibuat + migration `php artisan migrate --force`
- [ ] `php artisan storage:link` untuk file bukti/foto
- [ ] Cache config/route/view (`php artisan config:cache`, dst)
- [ ] .env tidak ikut ter-commit (cek .gitignore)
- [ ] Uji fungsi online: login, transaksi, upload, laporan
