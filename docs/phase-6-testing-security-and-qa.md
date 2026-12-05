# Phase 6: Pengujian Sistem, Keamanan, Usability (SUS), dan Uji Penerimaan Mitra (UAT)

**Estimasi Jadwal:** Minggu 11 – Minggu 13  
**Status Phase:** `[ ]` Belum Dimulai  
**Prasyarat:** Phase 1 s.d. Phase 5 selesai diimplementasikan.

---

## 1. Tujuan, Ruang Lingkup, & Pemetaan PRD

Phase ini memastikan seluruh fitur berjalan bebas bug, aman dari kerentanan umum web, nyaman digunakan oleh pemilik UMKM maupun pengunjung, serta siap ditandatangani oleh mitra **Bali Beli Handycraft**. Seluruh metrik dan jumlah skenario di bawah ini mengacu langsung pada **PRD Bagian 2 & Bagian 12**.

### Target Keberhasilan Phase 6
- Seluruh automated test (`php artisan test`) lulus 100%.
- **40 skenario Black-Box Fungsional** lulus.
- **10 skenario Logika Harga Reseller & Stok Manual** lulus.
- **8 skenario Keamanan Dasar** lulus.
- **4 kombinasi Uji Responsif & Kompatibilitas** lulus.
- **Skor SUS >= 68** dari 10 responden (1 pemilik + 9 pengunjung).
- **10 tugas UAT Mitra** dijalankan pemilik tanpa bantuan developer.
- Mutu terjemahan Bahasa Inggris diperiksa oleh penutur/ahli bahasa Inggris.

---

## 2. Pengujian Otomatis (`tests/Unit` & `tests/Feature`)

Buat dan jalankan test suite Laravel (`php artisan test`) untuk menjamin regresi nol saat perbaikan bug:

- [ ] `tests/Unit/ResellerPriceCalculatorTest.php`:
  - Uji `qty = 19` (harga normal), `qty = 20` (harga normal), `qty = 21` (harga reseller), serta perubahan nilai `reseller_min_qty` & `reseller_discount_percent` di tabel `settings`.
- [ ] `tests/Feature/BilingualFallbackTest.php`:
  - Redirect `/` ke `/id`, switch ke `/en`, fallback otomatis dari `name_en` / `description_en` kosong ke versi Indonesia (`_id`).
- [ ] `tests/Feature/PublicCatalogTest.php`:
  - Beranda menampilkan maks. 6 produk terbaru; pencarian nama (ID/EN); filter kategori; status `Habis` saat `stock = 0`; format URL `wa.me` pada detail produk.
- [ ] `tests/Feature/ResellerCalculatorLivewireTest.php`:
  - Validasi input `0`, `-5`, `20.5`, `"abc"` ditolak; input `21` menghasilkan total diskon benar.
- [ ] `tests/Feature/VisitTrackingTest.php`:
  - Kunjungan publik tercatat; `/admin` tidak tercatat; User-Agent bot tidak tercatat; ping memperbarui `duration_seconds`; ping tanpa CSRF ditolak (`419`); ping berlebihan kena throttle (`429`); `visits:prune` menghapus data kedaluwarsa.
- [ ] `tests/Feature/AdminAuthorizationAndStockTest.php`:
  - Guest & user non-admin ditolak dari `/admin`; pembaruan stok menyimpan `stock_updated_at`; stok negatif ditolak.

---

## 3. Matriks 40 Skenario Pengujian Black-Box Fungsional

| Kelompok | ID | Skenario Pengujian | Ekspektasi Hasil | Status |
| --- | --- | --- | --- | --- |
| **Header & Navigasi** | BB-01 | Buka root URL `/` | Redirect otomatis ke `/id` | `[ ]` |
| | BB-02 | Klik seluruh menu header (Beranda, Tentang, Produk, Kontak) | Masing-masing halaman terbuka tanpa error 404/500 | `[ ]` |
| | BB-03 | Klik tombol "Hubungi Kami" di header | Membuka halaman Kontak atau tautan WhatsApp | `[ ]` |
| | BB-04 | Klik saklar bahasa `EN` saat di `/id/produk` | URL berpindah ke `/en/produk` dan teks berubah ke Inggris | `[ ]` |
| | BB-05 | Muat ulang halaman setelah memilih `EN`, lalu buka `/` | Tetap mengingat preferensi `en` dari session | `[ ]` |
| | BB-06 | Cek Footer di setiap halaman publik | Identitas Bali Beli Handycraft, tautan, dan kontak tampil rapi | `[ ]` |
| **Beranda & Katalog** | BB-07 | Buka Beranda | Hero banner dan maksimal 6 produk terbaru tampil | `[ ]` |
| | BB-08 | Buka halaman Produk tanpa filter | Semua produk aktif tampil dengan pagination | `[ ]` |
| | BB-09 | Cari produk dengan kata kunci Bahasa Indonesia | Produk yang cocok tampil | `[ ]` |
| | BB-10 | Cari produk dengan kata kunci Bahasa Inggris | Produk yang cocok tampil | `[ ]` |
| | BB-11 | Cari kata kunci yang tidak ada | Tampil pesan ramah "Produk tidak ditemukan" | `[ ]` |
| | BB-12 | Pilih salah satu filter kategori | Hanya produk dari kategori tersebut yang tampil | `[ ]` |
| | BB-13 | Kombinasikan pencarian nama + filter kategori | Hasil sesuai kedua kondisi | `[ ]` |
| **Detail Produk & WA** | BB-14 | Klik salah satu kartu produk | Halaman detail terbuka menampilkan galeri, harga, stok, deskripsi, narasi | `[ ]` |
| | BB-15 | Klik thumbnail foto ke-2 di galeri | Foto utama berganti ke foto ke-2 | `[ ]` |
| | BB-16 | Cek produk dengan `stock = 0` di Katalog & Detail | Lencana merah "Habis" / "Out of Stock" tampil otomatis | `[ ]` |
| | BB-17 | Cek catatan ketersediaan stok di Detail Produk | Catatan "stok dapat berubah, konfirmasi via WhatsApp" tampil | `[ ]` |
| | BB-18 | Klik tombol WhatsApp di mode `/id` | Membuka `wa.me/{nomor}` dengan pesan pembuka Indonesia + nama produk | `[ ]` |
| | BB-19 | Klik tombol WhatsApp di mode `/en` | Membuka `wa.me/{nomor}` dengan pesan pembuka Inggris + nama produk | `[ ]` |
| | BB-20 | Buka produk yang kolom `_en`-nya kosong di mode `/en` | Otomatis menampilkan teks Bahasa Indonesia (fallback) | `[ ]` |
| **Tentang, Kontak, Privasi** | BB-21 | Buka Tentang Kami (ID & EN) | Cerita usaha, 2 nilai utama, dan Kemitraan Reseller tampil | `[ ]` |
| | BB-22 | Buka Kontak (ID & EN) & klik Chat WhatsApp | Informasi kontak tampil dan tombol `wa.me` berfungsi | `[ ]` |
| | BB-23 | Buka pertama kali di browser baru/incognito | Pemberitahuan cookie tampil sesuai bahasa aktif | `[ ]` |
| | BB-24 | Klik tombol tutup/mengerti pada banner cookie | Banner hilang dan tidak muncul lagi saat pindah halaman | `[ ]` |
| | BB-25 | Buka Kebijakan Privasi (ID & EN) | Penjelasan data anonim & tanpa data pribadi tampil lengkap | `[ ]` |
| **Kalkulator Reseller** | BB-26 | Buka seksi kalkulator di Tentang Kami | Dropdown produk, input jumlah, dan tombol hitung tampil | `[ ]` |
| | BB-27 | Hitung pesanan jumlah normal & jumlah reseller | Total dan status harga normal/reseller tampil akurat | `[ ]` |
| | BB-28 | Klik tombol WhatsApp Kemitraan setelah menghitung | Membuka `wa.me` dengan pesan berisi nama produk & jumlah | `[ ]` |
| **Panel Admin Filament** | BB-29 | Login admin dengan email & password valid | Masuk ke Dashboard `/admin` berbahasa Indonesia | `[ ]` |
| | BB-30 | Login admin dengan password salah | Gagal login dengan pesan error Bahasa Indonesia | `[ ]` |
| | BB-31 | Tambah kategori baru (ID & EN) | Kategori tersimpan dan langsung muncul di filter situs publik | `[ ]` |
| | BB-32 | Coba hapus kategori yang masih punya produk | Penghapusan ditolak dengan notifikasi ramah | `[ ]` |
| | BB-33 | Tambah produk baru beserta 2 foto JPG/PNG < 2 MB | Produk & galeri tersimpan dan tampil di Beranda (6 terbaru) | `[ ]` |
| | BB-34 | Ubah urutan foto di galeri produk | Foto urutan pertama berubah menjadi thumbnail utama di katalog | `[ ]` |
| | BB-35 | Hapus produk | Produk & file foto fisiknya terhapus dari database & storage | `[ ]` |
| | BB-36 | Ubah pengaturan reseller di `ManageResellerSettings` | Nilai baru langsung dipakai oleh halaman & kalkulator publik | `[ ]` |
| **Riwayat Kunjungan** | BB-37 | Kunjungi situs publik sebagai pengunjung biasa | 1 baris baru di tabel `visits` dengan UUID, bahasa, perangkat | `[ ]` |
| | BB-38 | Diamkan tab aktif > 20 detik lalu cek dashboard/DB | `duration_seconds` bertambah sesuai waktu aktif | `[ ]` |
| | BB-39 | Buka `/admin` & filter riwayat kunjungan | Filter tanggal, bahasa, dan perangkat bekerja pada tabel read-only | `[ ]` |
| | BB-40 | Jalankan `php artisan visits:prune` pada data > 12 bulan | Data kunjungan lama terhapus otomatis | `[ ]` |

---

## 4. 10 Skenario Logika Harga Reseller & Stok Manual

| ID | Skenario Uji | Nilai Masukan | Ekspektasi Hasil | Status |
| --- | --- | --- | --- | --- |
| RS-01 | Jumlah tepat di bawah batas (19) | `qty = 19`, `batas = 20` | Harga Normal: `harga × 19` | `[ ]` |
| RS-02 | Jumlah tepat di batas (20) | `qty = 20`, `batas = 20` | Harga Normal: `harga × 20` | `[ ]` |
| RS-03 | Jumlah tepat 1 di atas batas (21) | `qty = 21`, `batas = 20`, `diskon = 15%` | Harga Reseller: `harga × 21 × 0.85` | `[ ]` |
| RS-04 | Ubah batas & diskon dari panel admin | `batas = 15`, `diskon = 10%`, `qty = 16` | Kalkulator langsung memakai batas 15 & diskon 10% | `[ ]` |
| RS-05 | Masukan nol | `qty = 0` | Ditolak validasi (bukan bilangan bulat positif) | `[ ]` |
| RS-06 | Masukan negatif | `qty = -5` | Ditolak validasi | `[ ]` |
| RS-07 | Masukan desimal / non-angka | `qty = 20.5` atau `"abc"` | Ditolak validasi | `[ ]` |
| RS-08 | Admin kurangi stok hingga nol | `stok awal = 5`, ubah ke `0` | `stock_updated_at` terisi; situs publik tampil **Habis** | `[ ]` |
| RS-09 | Pesanan batal: admin tambah stok kembali | `stok awal = 0`, ubah ke `5` | `stock_updated_at` terbarui; situs publik tampil **Tersedia** | `[ ]` |
| RS-10 | Admin coba isi stok negatif | `stok = -1` | Ditolak validasi form Filament (`minValue(0)`) | `[ ]` |

---

## 5. 8 Skenario Pengujian Keamanan Dasar (NFR-04 & NFR-05)

| ID | Aspek Keamanan | Skenario Uji | Ekspektasi Hasil | Status |
| --- | --- | --- | --- | --- |
| SEC-01 | **SQL Injection** | Masukkan `' OR '1'='1` di kolom cari produk & parameter `?category=` | Tidak ada error SQL; query aman mengembalikan 0 hasil / normal | `[ ]` |
| SEC-02 | **XSS (Cross-Site Scripting)** | Simpan `<script>alert('xss')</script>` pada nama/deskripsi produk | Tampil sebagai teks biasa yang ter-escape di Blade, skrip tidak dieksekusi | `[ ]` |
| SEC-03 | **Kontrol Akses Panel** | Akses `/admin`, `/admin/products`, `/admin/visits` tanpa login | Diarahkan ke `/admin/login` (atau `403` untuk akun non-admin) | `[ ]` |
| SEC-04 | **Proteksi CSRF** | Kirim `POST /visit/ping` tanpa header/field `_token` | Ditolak server (`HTTP 419 Page Expired`) | `[ ]` |
| SEC-05 | **Validasi File Upload** | Coba unggah file `.php`, `.exe`, atau `.jpg` berukuran 3 MB di Filament | Ditolak oleh validasi server Filament | `[ ]` |
| SEC-06 | **Rate Limiting (Throttle)** | Kirim > 10 request/menit ke `POST /visit/ping` | Request berlebih diblokir (`HTTP 429 Too Many Requests`) | `[ ]` |
| SEC-07 | **Hashing Password** | Periksa kolom `users.password` langsung di MySQL | Tersimpan sebagai hash Bcrypt/Argon2, bukan teks biasa | `[ ]` |
| SEC-08 | **Produksi & Privasi** | Cek `APP_DEBUG=false`, akses langsung `/.env`, dan cek kolom `visits` | File `.env` tidak bisa diakses via browser; `visits` bebas IP mentah/email | `[ ]` |

---

## 6. Uji Responsif, Mutu Bahasa, SUS, & UAT Mitra

### 6.1 Matriks Responsif & Kompatibilitas (4 Kombinasi)
- [ ] **Laptop (1366×768 / 1440×900) × Google Chrome:** Tidak ada overflow horizontal, grid katalog & galeri rapi.
- [ ] **Laptop × Mozilla Firefox / Microsoft Edge:** Seluruh fitur & kalkulator Livewire berfungsi normal.
- [ ] **Ponsel (360×800 / 390×844) × Chrome Mobile:** Menu hamburger berfungsi, kartu produk terbaca jelas, tombol WhatsApp mudah ditekan.
- [ ] **Ponsel × Safari iOS / Browser Bawaan:** Galeri foto, cookie banner, dan kalkulator berfungsi tanpa cacat layout.

### 6.2 Pemeriksaan Mutu Terjemahan Bahasa Inggris
- [ ] Tinjau seluruh berkas `lang/en/*.php` dan konten produk Bahasa Inggris bersama penutur/ahli bahasa Inggris sebelum uji SUS & UAT.

### 6.3 Pengujian Usability (System Usability Scale / SUS)
- [ ] Libatkan **10 responden** (1 pemilik Bali Beli Handycraft + 9 pengunjung lokal/mancanegara).
- [ ] Minta responden mencoba alur utama (cari produk, ganti bahasa, hitung reseller, buka WA / kelola produk bagi pemilik), lalu isi 10 pertanyaan standar kuesioner SUS (skala 1–5).
- [ ] Hitung skor SUS per responden: `((jumlah skor ganjil - 5) + (25 - jumlah skor genap)) × 2.5`, lalu ambil rata-rata. Target: **>= 68**.

### 6.4 10 Tugas Uji Penerimaan Mitra (UAT) untuk Pemilik
Pemilik menjalankan ke-10 tugas berikut **secara mandiri tanpa dibantu developer**:
1. `[ ]` Login ke `/admin` menggunakan akun pemilik.
2. `[ ]` Membuka menu Kategori dan menambah 1 kategori baru.
3. `[ ]` Membuka menu Produk, menambah 1 produk baru lengkap dengan harga, stok, deskripsi ID/EN, dan unggah 2 foto.
4. `[ ]` Mengubah urutan foto produk dan memverifikasi foto utama berubah di situs publik.
5. `[ ]` Mencari produk di daftar produk admin dan menyunting harganya.
6. `[ ]` Menjalankan SOP stok manual: mengurangi stok menggunakan tombol cepat `"Perbarui Stok"` setelah simulasi pesanan WA.
7. `[ ]` Mengubah stok produk menjadi `0` dan mengecek status **Habis** di website publik.
8. `[ ]` Mengembalikan stok dari `0` menjadi `5` (simulasi pesanan batal).
9. `[ ]` Mengubah persentase diskon reseller di menu Pengaturan dan mengecek hasilnya di kalkulator website publik.
10. `[ ]` Membaca jumlah kunjungan hari ini, 7 hari terakhir, rata-rata durasi, dan filter riwayat kunjungan di Dashboard.

---

## 7. Checklist Verifikasi & Kriteria Selesai Phase 6

- [ ] `php artisan test` lulus 100% tanpa test yang di-skip.
- [ ] Seluruh 40 skenario Black-Box, 10 skenario Reseller & Stok, dan 8 skenario Keamanan tercatat Lulus.
- [ ] 4 kombinasi uji responsif & pemeriksaan mutu Bahasa Inggris selesai.
- [ ] Skor rata-rata SUS dari 10 responden mencapai **>= 68**.
- [ ] Pemilik menuntaskan 10 tugas UAT tanpa bantuan developer.
