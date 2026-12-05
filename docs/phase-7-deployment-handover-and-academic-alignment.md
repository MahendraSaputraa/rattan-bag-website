# Phase 7: Deployment Produksi, Serah Terima Mitra, dan Penyelarasan Dokumen Proposal/Sidang

**Estimasi Jadwal:** Minggu 14 – Minggu 16  
**Status Phase:** `[ ]` Belum Dimulai  
**Prasyarat:** Phase 6 selesai (seluruh pengujian lulus, skor SUS >= 68, UAT mitra berhasil).

---

## 1. Tujuan, Ruang Lingkup, & Pemetaan PRD

Phase terakhir ini memastikan aplikasi berjalan aman di server hosting produksi, diserahterimakan secara resmi ke pemilik **Bali Beli Handycraft** tanpa data contoh/kredensial uji coba, serta menyelaraskan dokumen proposal/skripsi dan kesiapan Rahayu menghadapi sidang.

### Kebutuhan PRD yang Dicakup
- **Bagian 10 (Hosting):** Verifikasi dukungan server PHP 8.3, Composer, MySQL, dan root `/public`.
- **Bagian 17 (Dampak ke Proposal):** 9 poin pembaruan proposal dari PHP Native ke Laravel & Filament.
- **Bagian 14 & 15 (Pemahaman Kode):** Rahayu mampu menjelaskan seluruh alur kode secara mandiri saat sidang.
- **Bagian 18 (Definisi Selesai):** 7 kriteria akhir penyelesaian proyek.
- **NFR-05 & NFR-08:** `APP_DEBUG=false`, rahasia di `.env`, versi terkunci.

---

## 2. Langkah-Langkah Pengerjaan (Step-by-Step)

### Langkah 7.1: Audit & Penyiapan Hosting Produksi
- [ ] Pastikan hosting mendukung:
  - PHP `8.3` dengan ekstensi lengkap (`bcmath`, `ctype`, `fileinfo`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `gd`/`imagick`).
  - MySQL `8.0+` / MariaDB kompatibel.
  - Akses SSH / Composer (atau pipeline build lokal -> upload bersih tanpa file sensitif).
  - Document root domain menunjuk ke folder `public/` aplikasi Laravel.
  - Sertifikat SSL aktif (`HTTPS` wajib untuk keamanan login admin & fitur `navigator.sendBeacon`).
  - Fitur **Cron Job** tersedia untuk menjalankan Laravel Scheduler.

### Langkah 7.2: Prosedur Deployment & Hardening Produksi (NFR-05)
- [ ] Siapkan `.env` produksi di server (jangan pernah salin `.env` lokal):
  - `APP_ENV=production`
  - `APP_DEBUG=false`
  - `APP_URL=https://domain-resmi-mitra.com`
  - `APP_TIMEZONE=Asia/Makassar`
  - Kredensial DB produksi yang kuat & unik.
- [ ] Jalankan perintah deployment di server:
  ```bash
  composer install --no-dev --optimize-autoloader
  npm ci && npm run build
  php artisan key:generate
  php artisan migrate --force
  php artisan storage:link
  php artisan optimize
  php artisan filament:optimize
  ```
- [ ] Buat akun admin asli pemilik (email & password kuat milik mitra) dan isi `SettingSeeder` (nomor WhatsApp resmi, batas `20`, persentase diskon resmi dari pemilik, retensi `365` hari).
- [ ] **Pembersihan Data Contoh (Definisi Selesai #7):** Pastikan `CatalogDemoSeeder` tidak dijalankan di produksi, dan hapus seluruh akun uji coba atau produk contoh sebelum website dibuka ke publik.
- [ ] Pasang Cron Job setiap menit di hosting:
  ```cron
  * * * * * cd /path/to/rattan-bag-website && php artisan schedule:run >> /dev/null 2>&1
  ```
  *(Menjamin perintah `visits:prune` berjalan otomatis setiap pukul 02:00 WITA).*

### Langkah 7.3: Serah Terima Mitra & Dokumen Operasional (Minggu 14–15)
- [ ] Susun **Buku Panduan Pengguna (Admin)** berbahasa Indonesia sederhana berisi tangkapan layar langkah-langkah:
  - Login & logout `/admin`.
  - Menambah & mengubah produk (termasuk tips ukuran foto < 2 MB & pengisian teks Inggris opsional).
  - Menambah kategori baru.
  - Memperbarui stok lewat tombol cepat `"Perbarui Stok"`.
  - Mengubah diskon reseller & nomor WhatsApp.
  - Membaca grafik & tabel riwayat kunjungan di Dashboard.
- [ ] Serahkan **SOP Operasional Stok Manual (Bagian 5.3 PRD)** kepada pemilik:
  - **Harian:** Kurangi stok di `/admin` pada hari yang sama setelah pesanan WhatsApp dibayar; kembalikan stok jika pesanan batal.
  - **Mingguan:** Lakukan rekonsiliasi stok fisik di workshop dengan angka stok di website setiap minggu sekali.
- [ ] Dapatkan tanda tangan **Surat Pernyataan Penerimaan Sistem** dari pemilik Bali Beli Handycraft setelah uji coba langsung di domain aktif.

### Langkah 7.4: Penyelarasan Proposal & Persiapan Sidang Akademik (PRD Bagian 17)
Lakukan pembaruan dokumen proposal/laporan sesuai 9 poin wajib di PRD Bagian 17:
1. `[ ]` **Ruang Lingkup (1.5):** Ganti PHP native menjadi Laravel 13 dan Filament 5; tambahkan fitur riwayat kunjungan & kemitraan reseller.
2. `[ ]` **Subbab 2.1.8:** Tulis ulang landasan teori menjadi Laravel dan Filament beserta alasan teknis dan konsekuensinya.
3. `[ ]` **Subbab Keamanan Dasar:** Sesuaikan dengan mekanisme keamanan aktual (Eloquent binding, Blade escaping, Bcrypt/Argon2, CSRF, throttle ping, validasi file upload, proteksi `/admin`).
4. `[ ]` **Tabel Teknologi:** Tambahkan Laravel 13, Filament 5, Livewire 4, dan Tailwind CSS 4.
5. `[ ]` **Subbab 2.3.1, 2.4, Rencana Desain, & Sumber Daya:** Hapus/ganti seluruh penyebutan PHP native.
6. `[ ]` **Kebutuhan Fungsional, Nonfungsional, Tabel Fitur, & Hak Akses:** Tambahkan seluruh FR riwayat kunjungan, kalkulator reseller, dua bahasa, dan kepatuhan privasi UU PDP.
7. `[ ]` **Basis Data & ERD:** Gunakan Master ERD dari [README.md](./README.md) (tambahkan `product_images`, `settings`, `visits`, `page_views`).
8. `[ ]` **Rencana Pengujian, Indikator, & Jadwal:** Sesuaikan jumlah skenario (40 Black-Box, 10 Reseller/Stok, 8 Keamanan, 4 Responsif, SUS 10 responden, 10 UAT) dan jadwal 16 minggu.
9. `[ ]` **Slide & Naskah Sempro/Sidang:** Siapkan jawaban terstruktur atas pertanyaan penguji: *"Mengapa beralih ke Laravel dan Filament, padahal proposal awal PHP native?"*
   - *Poin jawaban:* Keamanan bawaan yang jauh lebih matang (CSRF, Eloquent anti-SQLi, Blade anti-XSS), percepatan pembangunan panel admin yang rapi & mudah dipakai pemilik UMKM (Filament), dukungan fitur dua bahasa & scheduler bawaan untuk privasi data kunjungan, sehingga waktu 5 minggu implementasi dapat dipenuhi dengan kualitas produksi yang lebih tinggi.

### Langkah 7.5: Peta Review Kode Bersama untuk Rahayu (NFR-08)
Agar Rahayu menguasai dan mampu menjelaskan seluruh kode saat sidang, lakukan sesi walkthrough pada file-file kunci berikut:
- `database/migrations/` & `app/Models/` — struktur database & relasi antar tabel.
- `app/Models/Concerns/HasBilingualAttributes.php` & `app/Http/Middleware/SetLocale.php` — cara kerja 2 bahasa & fallback EN -> ID.
- `app/Filament/Resources/ProductResource.php` & `app/Filament/Pages/ManageResellerSettings.php` — cara kerja panel admin, stok manual, & pengaturan dinamis.
- `app/Services/ResellerPriceCalculator.php` & `app/Livewire/ResellerCalculator.php` — rumus batas 20 unit & diskon reseller.
- `app/Http/Middleware/TrackVisit.php`, `app/Http/Controllers/VisitPingController.php`, & `resources/js/visit-tracker.js` — cara kerja pencatatan durasi kunjungan tanpa data pribadi.

---

## 3. Checklist Verifikasi Akhir (Definisi Selesai — PRD Bagian 18)

- [ ] **1.** Seluruh skenario pengujian pada Phase 6 lulus.
- [ ] **2.** Skor usability (SUS) minimal **68** dari 10 responden tercapai.
- [ ] **3.** Admin (pemilik) dapat mengelola produk, kategori, stok, dan diskon reseller secara mandiri tanpa bantuan.
- [ ] **4.** Informasi produk tampil lengkap dalam dua bahasa (ID dan EN, dengan fallback otomatis bila EN kosong).
- [ ] **5.** Riwayat kunjungan tercatat dan tampil di dashboard tanpa menyimpan data pribadi langsung (sesuai UU PDP).
- [ ] **6.** Pemilik menyatakan menerima sistem lewat uji coba langsung dan menandatangani surat pernyataan penerimaan.
- [ ] **7.** Tautan website produksi aktif (HTTPS), panduan penggunaan diserahkan, dan **tidak ada kata sandi uji coba atau data contoh yang tersisa**.
