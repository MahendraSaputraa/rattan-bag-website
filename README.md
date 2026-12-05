# Website Katalog Rattan Bag Bali — Bali Beli Handycraft

Website katalog digital untuk produk kerajinan rotan dan ata khas Bali milik **Bali Beli Handycraft**. Dibangun menggunakan **Laravel 13** dan **Filament 5** dengan dukungan dua bahasa (Indonesia & Inggris), kalkulator estimasi kemitraan reseller, serta pencatatan riwayat kunjungan yang patuh privasi.

## Dokumen Acuan & Perencanaan
- **PRD Utama:** [PRD Website Katalog Rattan Bag Bali (Laravel dan Filament).md](./PRD%20Website%20Katalog%20Rattan%20Bag%20Bali%20(Laravel%20dan%20Filament).md)
- **Brief Proyek:** [Brief Website Katalog Rattan Bag Bali (Laravel dan Filament).pdf](./Brief%20Website%20Katalog%20Rattan%20Bag%20Bali%20(Laravel%20dan%20Filament).pdf)
- **Rencana Implementasi Bertahap (Phase 1–7):** [docs/README.md](./docs/README.md)
- **Design System & Referensi Visual:** [stitch_bali_beli_handycraft_homepage/bali_beli_handycraft_design_system.md](./stitch_bali_beli_handycraft_homepage/bali_beli_handycraft_design_system.md)

## Stack Teknologi (Terkunci)
- **PHP:** `^8.3`
- **Laravel:** `^13.0`
- **Filament:** `~5.0` (Panel Admin `/admin` berbahasa Indonesia)
- **Livewire:** `^4.0`
- **Tailwind CSS:** `^4.0`
- **Database:** MySQL `8.0+` (InnoDB, `utf8mb4_unicode_ci`)

## Setup Lokal
1. Salin `.env.example` menjadi `.env`, lalu sesuaikan koneksi database MySQL (`rattan_bag_bali`).
2. Jalankan instalasi dependensi:
   ```bash
   composer install
   npm install && npm run build
   ```
3. Generate key, buat tautan storage, dan jalankan migrasi:
   ```bash
   php artisan key:generate
   php artisan storage:link
   php artisan migrate
   ```
4. Jalankan server pengembangan lokal:
   ```bash
   php artisan serve
   ```
