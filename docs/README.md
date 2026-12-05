# Master Plan Pembangunan Website Katalog Rattan Bag Bali

**Mitra:** Bali Beli Handycraft  
**Pemilik Proyek:** Rahayu Wulandari (2301020022)  
**Dokumen Acuan:** [PRD Website Katalog Rattan Bag Bali (Laravel dan Filament).md](../PRD%20Website%20Katalog%20Rattan%20Bag%20Bali%20(Laravel%20dan%20Filament).md)  
**Metodologi & Jadwal:** Waterfall, 16 Minggu (Implementasi Inti: Minggu 6–10, maks. 5 minggu)  
**Status Keseluruhan:** `[ ]` Belum Dimulai (Tahap Perencanaan)

---

## 1. Ringkasan Proyek & Aturan Bisnis Utama

Website ini adalah katalog digital produk *rattan bag* khas Bali milik **Bali Beli Handycraft**. Sistem dirancang agar ringan, mudah dikelola pemilik UMKM dengan literasi teknologi dasar, patuh privasi (UU No. 27 Tahun 2022), dan melayani dua segmen pengunjung (wisatawan lokal/mancanegara serta calon mitra reseller) dalam **dua bahasa (Indonesia & Inggris)**.

### Aturan Bisnis yang Wajib Dipatuhi di Seluruh Phase
1. **Hanya Dua Peran:** `Admin` (satu-satunya yang login via `/admin`) dan `Pengunjung` (tanpa akun/login).
2. **Tanpa Keranjang & Checkout Online:** Pemesanan, konfirmasi stok fisik, dan pembayaran dilakukan di luar sistem melalui tombol WhatsApp (`wa.me`) dengan pesan pembuka otomatis sesuai bahasa aktif.
3. **Prosedur Stok Manual:** Stok tidak berkurang otomatis. Admin memperbarui stok secara manual di panel Filament pada hari yang sama setelah transaksi di WhatsApp (atau mengembalikannya bila batal). Stok bernilai `0` otomatis tampil sebagai **Habis** (`Out of Stock`).
4. **Aturan Harga Reseller:** Pesanan `1` s.d. batas minimum (bawaan `20` unit) memakai **Harga Normal**. Pesanan di atas batas (mulai `21` unit) memakai **Harga Reseller** (`harga × jumlah × (1 - diskon/100)`). Hasil kalkulator adalah **estimasi**; harga final disepakati via WhatsApp.
5. **Privasi & Riwayat Kunjungan:** Mencatat sesi kunjungan (`visits`) dan opsional tayangan halaman (`page_views`) tanpa menyimpan nama, email, nomor telepon, alamat IP mentah, maupun lokasi presisi.

---

## 2. Stack Teknologi yang Dikunci (NFR-08)

Sesuai PRD Bagian 10 dan ketersediaan lingkungan lokal Laragon, berikut versi teknologi yang dikunci sebelum implementasi:

| Komponen | Versi Dikunci | Alasan Pemilihan & Catatan |
| --- | --- | --- |
| **PHP** | `^8.3` (`8.3.x`) | Tersedia di Laragon (`php-8.3.37`), didukung resmi oleh Laravel 13 dan Filament 5, serta stabil di mayoritas hosting produksi (menghindari PHP 8.6 yang belum menjadi target resmi Laravel 13). |
| **Laravel** | `^13.0` (`13.x`) | Framework utama situs publik, routing, middleware, Eloquent ORM, validasi, dan scheduler. |
| **Filament** | `^5.0` (`5.x`) | Panel admin di `/admin` (wajib berbahasa Indonesia). Membawa Livewire 4. |
| **Livewire** | `^4.0` (`4.x`) | Bawaan Filament 5; dipakai juga untuk komponen interaktif Kalkulator Estimasi Reseller. |
| **Tailwind CSS** | `^4.1` (`4.x`) | Styling antarmuka situs publik (tema putih & cokelat rotan) melalui Vite + Alpine.js (bawaan Livewire). |
| **Database** | MySQL `8.0+` | Engine InnoDB, charset `utf8mb4_unicode_ci`, timezone aplikasi `Asia/Makassar` (WITA - Bali). |
| **Strategi i18n DB** | Kolom Terpisah (`_id`, `_en`) | Dipilih sesuai PRD Bagian 16 No. 2 karena paling sederhana untuk query pencarian `LIKE`, transparan di form Filament, dan mudah dijelaskan saat sidang. |

---

## 3. Master ERD Database & Pemetaan Istilah

### 3.1 Diagram Relasi Entitas (Mermaid `erDiagram`)

```mermaid
erDiagram
    users {
        bigint id PK
        varchar name
        varchar email UK
        varchar password
        boolean is_admin
        varchar remember_token
        timestamp created_at
        timestamp updated_at
    }

    categories {
        bigint id PK
        varchar slug UK
        varchar name_id
        varchar name_en "nullable"
        timestamp created_at
        timestamp updated_at
    }

    products {
        bigint id PK
        bigint category_id FK
        varchar slug UK
        varchar name_id
        varchar name_en "nullable"
        text description_id
        text description_en "nullable"
        text cultural_narrative_id
        text cultural_narrative_en "nullable"
        bigint price "unsigned (Rupiah)"
        int stock "unsigned"
        timestamp stock_updated_at "nullable"
        boolean is_active "default true"
        timestamp created_at
        timestamp updated_at
    }

    product_images {
        bigint id PK
        bigint product_id FK
        varchar image_path
        smallint sort_order "unsigned"
        timestamp created_at
        timestamp updated_at
    }

    settings {
        varchar key PK
        text value "nullable"
        timestamp updated_at
    }

    visits {
        bigint id PK
        char visit_token UK "UUID v4"
        timestamp started_at
        timestamp last_active_at
        int duration_seconds "unsigned"
        smallint page_count "unsigned"
        varchar landing_page
        char locale "id | en"
        varchar device_type "mobile | tablet | desktop"
        boolean is_bot "default false"
        timestamp created_at
        timestamp updated_at
    }

    page_views {
        bigint id PK
        bigint visit_id FK
        bigint product_id FK "nullable"
        varchar page_url
        timestamp viewed_at
        int duration_seconds "unsigned"
    }

    categories ||--o{ products : "memiliki (restrictOnDelete)"
    products ||--o{ product_images : "memiliki galeri (cascadeOnDelete)"
    visits ||--o{ page_views : "mencatat halaman (cascadeOnDelete)"
    products ||--o{ page_views : "dilihat pada (nullOnDelete)"
```

### 3.2 Pemetaan Istilah Tabel Inggris ke Indonesia (Untuk Laporan & ERD Akademik)

Sesuai catatan PRD Bagian 11, nama tabel dan kolom di database menggunakan konvensi Bahasa Inggris Laravel, sedangkan dokumentasi/ERD akademik memetakan ke istilah Indonesia berikut:

| Nama Tabel (Laravel/MySQL) | Istilah Indonesia (ERD Laporan) | Fungsi Utama |
| --- | --- | --- |
| `users` | Pengguna (Admin) | Menyimpan kredensial akun pengelola/pemilik toko yang mengakses `/admin`. |
| `categories` | Kategori Produk | Mengelompokkan produk rotan dalam dua bahasa (`name_id`, `name_en`). |
| `products` | Produk | Menyimpan data produk, harga Rupiah, stok manual, deskripsi & narasi budaya 2 bahasa. |
| `product_images` | Foto Produk (Galeri) | Menyimpan multi-foto produk beserta urutan tampilnya (`sort_order`). |
| `settings` | Pengaturan Sistem | Menyimpan konfigurasi dinamis (`reseller_min_qty`, `reseller_discount_percent`, `whatsapp_number`, dll.). |
| `visits` | Riwayat Kunjungan | Mencatat sesi kunjungan anonim pengunjung (tanpa IP mentah/data pribadi). |
| `page_views` | Tayangan Halaman *(Sub-phase 5B)* | Mencatat halaman dan produk spesifik yang dilihat dalam satu sesi kunjungan. |

### 3.3 Aturan Integritas Referensial (Foreign Key)
- `products.category_id -> categories.id`: **`restrictOnDelete()`** — Mencegah admin menghapus kategori yang masih memiliki produk agar produk tidak yatim (*orphan*).
- `product_images.product_id -> products.id`: **`cascadeOnDelete()`** — Menghapus rekaman galeri saat produk dihapus (disertai hook model untuk menghapus file fisik di `storage/app/public/products`).
- `page_views.visit_id -> visits.id`: **`cascadeOnDelete()`** — Saat perintah terjadwal menghapus kunjungan lama (> 12 bulan), seluruh `page_views` terkait ikut terhapus otomatis.
- `page_views.product_id -> products.id`: **`nullOnDelete()`** — Jika suatu produk dihapus admin di kemudian hari, histori statistik tayangan pada `page_views` tetap aman tersimpan dengan `product_id = NULL`.

---

## 4. Peta Pembagian Phase & Pelacakan Progres

Pembangunan dipecah menjadi **7 Phase** berurutan agar risiko jadwal 5 minggu implementasi terkendali dan setiap fitur dapat diuji sebelum lanjut ke tahap berikutnya:

| Phase | Dokumen Rencana | Pemetaan Jadwal PRD | Fokus Utama | Status |
| --- | --- | --- | --- | --- |
| **Phase 1** | [phase-1-foundation-and-database.md](./phase-1-foundation-and-database.md) | Minggu 6 (Awal) | Setup Laravel 13 + Filament 5, penguncian versi, `.env`, 7 migrasi DB, Eloquent Models, Trait terjemahan, & Seeder. | `[x]` Selesai |
| **Phase 2** | [phase-2-admin-panel-filament.md](./phase-2-admin-panel-filament.md) | Minggu 6–7 | Panel `/admin` berbahasa Indonesia, `CategoryResource`, `ProductResource` (galeri & stok manual cepat), `ManageResellerSettings`. | `[x]` Selesai |
| **Phase 3** | [phase-3-bilingual-and-public-catalog.md](./phase-3-bilingual-and-public-catalog.md) | Minggu 7–8 | Middleware `SetLocale` (`/id` & `/en`), kamus `lang/`, Layout tema rotan, Beranda, Katalog, Detail Produk + WA, Tentang, Kontak, Privasi, Cookie. | `[x]` Selesai |
| **Phase 4** | [phase-4-reseller-partnership-and-calculator.md](./phase-4-reseller-partnership-and-calculator.md) | Minggu 9 (Awal) | Seksi Kemitraan Reseller, Service `ResellerPriceCalculator`, komponen Livewire `ResellerCalculator`, & CTA WhatsApp kemitraan. | `[x]` Selesai |
| **Phase 5** | [phase-5-visit-tracking-and-analytics-dashboard.md](./phase-5-visit-tracking-and-analytics-dashboard.md) | Minggu 9–10 | **5A (Wajib):** `TrackVisit`, JS heartbeat 15s + `sendBeacon`, `visits:prune`, Widget & `VisitResource`. **5B (Opsional Jadwal):** `page_views` & Produk Terpopuler. | `[x]` Selesai |
| **Phase 6** | [phase-6-testing-security-and-qa.md](./phase-6-testing-security-and-qa.md) | Minggu 11–13 | Unit/Feature tests, 40 skenario Black-Box, 10 skenario Reseller & Stok, 8 uji keamanan, 4 matriks responsif, SUS (10 responden), & 10 tugas UAT mitra. | `[x]` Selesai (Otomatis & Keamanan Lulus; Siap SUS/UAT Mitra) |
| **Phase 7** | [phase-7-deployment-handover-and-academic-alignment.md](./phase-7-deployment-handover-and-academic-alignment.md) | Minggu 14–16 | Deployment hosting, cron scheduler, pembersihan data demo, panduan mitra & SOP stok, revisi proposal & persiapan sidang. | `[x]` Selesai (Siap Deploy & Sidang) |

---

## 5. Matriks Keterlacakan Kebutuhan (Requirement Traceability Matrix)

### 5.1 Kebutuhan Fungsional (FR-01 s.d. FR-39)

| ID | Ringkasan Kebutuhan | Phase |
| --- | --- | --- |
| **FR-01** | Header (logo, menu Beranda/Tentang Kami/Produk/Kontak, saklar ID/EN, tombol Hubungi Kami) | Phase 3 |
| **FR-02** | Footer (identitas usaha, tautan, kontak) | Phase 3 |
| **FR-03** | Beranda (banner dan 6 produk terbaru) | Phase 3 |
| **FR-04** | Halaman Produk (pencarian nama, filter kategori, kartu produk) | Phase 3 |
| **FR-05** | Detail Produk (galeri foto, harga, status stok, deskripsi, narasi budaya, catatan ketersediaan, tombol WA) | Phase 3 |
| **FR-06** | Stok bernilai 0 otomatis ditampilkan sebagai Habis | Phase 2 & Phase 3 |
| **FR-07** | Tombol WhatsApp (`wa.me`) dengan pesan pembuka berisi nama produk sesuai bahasa terpilih | Phase 3 |
| **FR-08** | Halaman Tentang Kami (cerita usaha, 2 nilai utama, bagian Kemitraan Reseller) | Phase 3 & Phase 4 |
| **FR-09** | Halaman Kontak (informasi kontak dan tombol Chat via WhatsApp) | Phase 3 |
| **FR-10** | Halaman Kebijakan Privasi dan pemberitahuan cookie dalam dua bahasa | Phase 3 |
| **FR-11** | Bagian Kemitraan Reseller (program, syarat, alur, aturan harga, kalkulator, tombol WA kemitraan) | Phase 4 |
| **FR-12** | Kalkulator: sampai batas (`20`) harga normal; di atas batas (`>= 21`) harga reseller | Phase 4 |
| **FR-13** | Rumus kalkulator: `harga × jumlah` dan `harga × jumlah × (1 - diskon/100)` | Phase 4 |
| **FR-14** | Hasil kalkulator ditampilkan sebagai estimasi (harga final disepakati di WA) | Phase 4 |
| **FR-15** | Validasi masukan kalkulator (bulat positif; tolak 0, negatif, non-angka) | Phase 4 |
| **FR-16** | Batas jumlah dan persentase diskon dibaca dari tabel `settings` | Phase 1, Phase 2, Phase 4 |
| **FR-17** | Teks antarmuka memakai `lang/id` dan `lang/en` serta fungsi terjemahan | Phase 3 |
| **FR-18** | Middleware `SetLocale`: awalan `/id` dan `/en`, bawaan `id`, simpan di session | Phase 3 |
| **FR-19** | Nama, deskripsi, narasi budaya produk, dan nama kategori tersedia dalam 2 bahasa | Phase 1, Phase 2, Phase 3 |
| **FR-20** | Fallback: bila versi Inggris kosong, tampilkan versi Indonesia | Phase 1 & Phase 3 |
| **FR-21** | Halaman Tentang Kami, Kemitraan Reseller, dan Kebijakan Privasi tersedia 2 bahasa | Phase 3 & Phase 4 |
| **FR-22** | Panel admin Filament tetap berbahasa Indonesia | Phase 2 |
| **FR-23** | Login panel di `/admin`; hanya akun admin yang boleh mengakses | Phase 1 & Phase 2 |
| **FR-24** | `ProductResource`: tambah, ubah, hapus produk lengkap 2 bahasa + foto | Phase 2 |
| **FR-25** | `CategoryResource`: kelola kategori dengan nama 2 bahasa | Phase 2 |
| **FR-26** | Unggah foto validasi JPG/JPEG/PNG maks. 2 MB; galeri multi-foto `product_images` berurutan | Phase 1 & Phase 2 |
| **FR-27** | Pembaruan stok menyimpan nilai baru & waktu pembaruan (`stock_updated_at`); tidak boleh negatif | Phase 1 & Phase 2 |
| **FR-28** | Halaman Pengaturan Reseller: ubah batas jumlah dan persentase diskon | Phase 2 |
| **FR-29** | Dashboard: widget kunjungan hari ini, 7 hari terakhir, rata-rata durasi, grafik kunjungan/hari | Phase 5 (5A) |
| **FR-30** | *(Opsional jika jadwal mepet)* Tabel produk paling sering dilihat & rata-rata lama dilihat | Phase 5 (5B) |
| **FR-31** | Tabel riwayat kunjungan read-only (filter tanggal, bahasa, perangkat; ekspor CSV opsional) | Phase 5 (5A) |
| **FR-32** | Middleware `TrackVisit` membuat kode kunjungan UUID di session/cookie & mencatat halaman dibuka | Phase 5 (5A) |
| **FR-33** | Rute admin dan permintaan bot tidak dicatat | Phase 5 (5A) |
| **FR-34** | JS heartbeat tiap 15 detik saat tab aktif (Page Visibility API) + `navigator.sendBeacon` saat tutup | Phase 5 (5A) |
| **FR-35** | Server memperbarui `last_active_at`; `duration_seconds = last_active_at - started_at` | Phase 5 (5A) |
| **FR-36** | Kunjungan dianggap berakhir setelah 30 menit tanpa ping (dapat dikonfigurasi) | Phase 5 (5A) |
| **FR-37** | Endpoint ping dibatasi laju (`throttle`) dan dilindungi token CSRF | Phase 5 (5A) |
| **FR-38** | Perintah terjadwal menghapus data kunjungan lama (usulan 12 bulan / 365 hari) | Phase 5 (5A) |
| **FR-39** | *(Opsional jika jadwal mepet)* Pencatatan per halaman (`page_views`) dan per produk | Phase 5 (5B) |

### 5.2 Kebutuhan Nonfungsional (NFR-01 s.d. NFR-09)

| ID | Kategori | Pemetaan Phase |
| --- | --- | --- |
| **NFR-01** | Usability (Panel sederhana berbahasa Indonesia, SUS >= 68) | Phase 2 & Phase 6 |
| **NFR-02** | Tampilan (Tema putih & cokelat rotan; 1 layout utama publik) | Phase 3 |
| **NFR-03** | Responsif (Berfungsi di laptop & ponsel; uji 2 perangkat × 2 browser) | Phase 3 & Phase 6 |
| **NFR-04** | Keamanan (Eloquent binding, Blade escape, hash password, CSRF, validasi, proteksi `/admin`) | Phase 1–6 |
| **NFR-05** | Produksi (`APP_DEBUG=false`, rahasia di `.env`, throttle endpoint ping) | Phase 1, 5, 7 |
| **NFR-06** | Privasi (UU No. 27/2022, tanpa data pribadi langsung, cookie banner & privacy policy) | Phase 3 & Phase 5 |
| **NFR-07** | Konfigurabilitas (Batas reseller, diskon, masa simpan kunjungan via DB tanpa ubah kode) | Phase 1, 2, 4, 5 |
| **NFR-08** | Pemeliharaan (Versi terkunci, kode rapi dan dapat dijelaskan Rahayu saat sidang) | Phase 1 & Phase 7 |
| **NFR-09** | Performa (Eager loading, indeks DB, ping ringan asinkron, optimasi asset) | Phase 1, 3, 5, 7 |

---

## 6. Daftar Konfirmasi Terbuka Sebelum/Saat Eksekusi (PRD Bagian 16)

1. `[ ]` **Persetujuan Dosen Pembimbing:** Konfirmasi resmi perubahan teknologi dari PHP Native ke Laravel 13 + Filament 5 (berdampak ke pembaruan proposal di Phase 7).
2. `[ ]` **Rincian Diskon Reseller dari Pemilik:** Pastikan besaran persentase diskon aktual (mis. 10% atau 15%) dan konfirmasi aturan penerapan diskon (PRD Bagian 16 No. 6).
3. `[ ]` **Nomor WhatsApp Resmi Mitra:** Format internasional `628...` yang aktif melayani pemesanan pelanggan & reseller.
4. `[ ]` **Kesiapan Hosting Produksi:** Pastikan penyedia hosting mendukung PHP 8.3+, Composer, MySQL 8, Cron Job, dan document root menunjuk ke `/public`.
