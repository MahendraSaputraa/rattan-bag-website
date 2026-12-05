# Panduan Penyelarasan Proposal & Persiapan Sidang (PRD Bagian 17)

Dokumen ini membantu **Rahayu Wulandari** menyelaraskan naskah proposal/laporan dari rencana awal PHP Native ke implementasi aktual **Laravel 13 + Filament 5**, sekaligus menjadi peta belajar kode menjelang sidang.

---

## 1. Checklist 9 Poin Pembaruan Proposal (PRD Bagian 17)

1. `[ ]` **Ruang Lingkup (1.5):** Ganti penyebutan PHP Native menjadi **Laravel 13** (situs publik) dan **Filament 5** (panel admin), serta tambahkan fitur Kemitraan Reseller (kalkulator estimasi > 20 unit), dua bahasa (ID/EN), dan Riwayat Kunjungan anonim.
2. `[ ]` **Subbab 2.1.8 (Teknologi):** Tulis ulang dari PHP Native menjadi Laravel 13 dan Filament 5 beserta alasan pemilihan & konsekuensinya (keamanan bawaan, percepatan CRUD admin, dan kebutuhan hosting PHP 8.3 + Composer).
3. `[ ]` **Subbab Keamanan Dasar:** Sesuaikan dengan implementasi aktual di kode:
   - Query aman via Eloquent ORM parameter binding (`ProductController`).
   - Proteksi XSS via Blade auto-escaping `{{ }}` & `nl2br(e(...))`.
   - Hashing kata sandi Bcrypt/Argon2 (`User::$casts['password'] = 'hashed'`).
   - Proteksi akses panel `/admin` (`FilamentUser::canAccessPanel()` memeriksa `is_admin`).
   - Proteksi CSRF (`web` middleware) & Rate Limiting `throttle:visit-ping` (12 req/menit) pada `/visit/ping`.
   - Validasi berkas unggahan (`image/jpeg`, `image/png`, maks. `2048 KB`) & validasi input integer positif pada stok dan kalkulator.
4. `[ ]` **Tabel Teknologi:** Cantumkan PHP `^8.3`, Laravel `^13.0`, Filament `~5.0`, Livewire `^4.0`, Tailwind CSS `^4.0`, dan MySQL `8.0+`.
5. `[ ]` **Subbab 2.3.1, 2.4, Rencana Desain, & Sumber Daya:** Hapus seluruh sisa kata *PHP native*.
6. `[ ]` **Kebutuhan Fungsional, Nonfungsional, Tabel Fitur, & Hak Akses:** Sinkronkan dengan tabel `FR-01` s.d. `FR-39` dan `NFR-01` s.d. `NFR-09` di [docs/README.md](./README.md).
7. `[ ]` **Basis Data & ERD:** Gunakan Master ERD 7 tabel (`users`, `categories`, `products`, `product_images`, `settings`, `visits`, `page_views`) lengkap dengan pemetaan istilah Indonesia–Inggris di [docs/README.md](./README.md).
8. `[ ]` **Rencana Pengujian, Indikator, & Jadwal:** Cantumkan 38 automated test PHPUnit + 40 skenario Black-Box, 10 skenario Reseller & Stok, 8 skenario Keamanan, 4 kombinasi Responsif, SUS (10 responden, target >= 68), dan 10 tugas UAT Mitra dalam jadwal 16 minggu.
9. `[ ]` **Slide & Naskah Sidang — Jawaban Pertanyaan Kunci:**
   - *"Mengapa beralih dari PHP Native ke Laravel dan Filament?"*
   - **Jawaban Inti:** Laravel menyediakan perlindungan keamanan standar industri secara bawaan (anti-SQLi, anti-XSS, CSRF, password hashing, rate limiting, scheduler), sementara Filament mempercepat pembangunan panel admin berbahasa Indonesia yang rapi dan mudah dipakai pemilik UMKM berliterasi teknologi dasar dalam batas jadwal implementasi 5 minggu.

---

## 2. Peta File Kunci Kode untuk Dipelajari Saat Sidang (NFR-08)

| Topik Pertanyaan Penguji | File Sumber yang Menangani | Penjelasan Singkat |
| --- | --- | --- |
| **Struktur Database & Relasi** | `database/migrations/` & `app/Models/` | 7 tabel dengan `restrictOnDelete` (`categories->products`), `cascadeOnDelete` (`products->product_images`, `visits->page_views`), dan `nullOnDelete` (`products->page_views`). |
| **Dua Bahasa & Fallback EN -> ID** | `app/Http/Middleware/SetLocale.php`, `app/Models/Concerns/HasBilingualAttributes.php`, `lang/id/ui.php`, `lang/en/ui.php` | Prefix `/id` & `/en` disimpan ke session; jika kolom `_en` di DB kosong, `translated()` otomatis kembali ke `_id`. |
| **Panel Admin & Stok Manual** | `app/Filament/Resources/ProductResource.php`, `app/Filament/Resources/CategoryResource.php`, `app/Filament/Pages/ManageResellerSettings.php` | CRUD Bahasa Indonesia, tombol cepat `Perbarui Stok` mengisi `stock_updated_at`, stok `0` otomatis tampil `Habis`. |
| **Kalkulator Estimasi Reseller** | `app/Services/ResellerPriceCalculator.php` & `app/Livewire/ResellerCalculator.php` | Membaca `reseller_min_qty` & `reseller_discount_percent` dari `settings`, validasi bilangan bulat positif (`>= 1`), menghitung harga normal `<= 20` dan diskon `>= 21`. |
| **Riwayat Kunjungan & Privasi UU PDP** | `app/Http/Middleware/TrackVisit.php`, `app/Http/Controllers/VisitPingController.php`, `resources/js/visit-tracker.js`, `app/Console/Commands/PruneOldVisitsCommand.php` | Mencatat token UUID acak tanpa IP/email/nama, heartbeat 15 detik saat tab aktif + `sendBeacon` saat tutup, timeout 30 menit, dan hapus otomatis data > 365 hari. |
