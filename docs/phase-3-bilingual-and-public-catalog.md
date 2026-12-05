# Phase 3: Infrastruktur Dua Bahasa (i18n) dan Situs Katalog Publik

**Estimasi Jadwal:** Minggu 7 (Akhir) – Minggu 8  
**Status Phase:** `[ ]` Belum Dimulai  
**Prasyarat:** Phase 1 & Phase 2 selesai (data produk & kategori contoh sudah ada melalui seeder atau panel Filament).

---

## 1. Tujuan, Ruang Lingkup, & Pemetaan PRD

Phase ini membangun seluruh antarmuka publik yang dilihat wisatawan dan calon mitra dalam **dua bahasa (Indonesia & Inggris)** menggunakan satu layout utama bertema **putih dan cokelat rotan**. Seluruh interaksi pemesanan diarahkan ke WhatsApp (`wa.me`) tanpa keranjang belanja.

### Kebutuhan PRD yang Dicakup
- **FR-01 & FR-02:** Header (logo, menu Beranda, Tentang Kami, Produk, Kontak, saklar `ID | EN`, tombol Hubungi Kami) & Footer (identitas usaha, tautan, kontak).
- **FR-03:** Beranda dengan banner utama dan 6 produk terbaru.
- **FR-04:** Halaman Produk (pencarian berdasarkan nama, penyaringan kategori, kartu produk).
- **FR-05, FR-06, FR-07:** Detail Produk (galeri foto, harga, status stok, stok `0` = Habis, deskripsi, narasi budaya, catatan ketersediaan, tombol WhatsApp dengan pesan pembuka sesuai bahasa).
- **FR-08:** Halaman Tentang Kami (cerita usaha, dua nilai utama, penampung `#kemitraan-reseller`).
- **FR-09:** Halaman Kontak (informasi kontak dan tombol Chat via WhatsApp).
- **FR-10 & NFR-06:** Halaman Kebijakan Privasi & pemberitahuan cookie dalam dua bahasa sesuai UU No. 27 Tahun 2022.
- **FR-17 s.d. FR-21:** Berkas bahasa `lang/id` & `lang/en`, middleware `SetLocale` (`/id` & `/en`, default `id`, simpan di session), fallback EN -> ID.
- **NFR-02, NFR-03, NFR-04, NFR-09:** Tema putih & cokelat rotan, responsif laptop & ponsel, Blade escaped, bebas SQL Injection, eager loading cepat.

---

## 2. Tabel & Relasi Database yang Disentuh

Phase 3 hanya melakukan operasi **READ** terhadap database menggunakan Eloquent ORM dengan *Eager Loading* untuk mencegah masalah *N+1 Query*:

| Halaman / Controller | Tabel & Relasi yang Dibaca | Strategi Query |
| --- | --- | --- |
| **Beranda** (`HomeController`) | `products` -> `category`, `primaryImage` | `Product::active()->with(['category', 'primaryImage'])->latest()->take(6)->get()` |
| **Katalog Produk** (`ProductController@index`) | `categories`; `products` -> `category`, `primaryImage` | Filter `category` (by slug) dan pencarian `LIKE` terikat parameter pada `name_id` & `name_en`; `.paginate(12)->withQueryString()` |
| **Detail Produk** (`ProductController@show`) | `products` -> `category`, `images` (urut `sort_order`), `settings` (`whatsapp_number`) | Route model binding `{product:slug}` + `abort_unless($product->is_active, 404)` |
| **Kontak & Layout Global** | `settings` (`whatsapp_number`) | Diambil dari cache `Setting::getValue('whatsapp_number')` |

---

## 3. Langkah-Langkah Pengerjaan (Step-by-Step)

### Langkah 3.1: Middleware `SetLocale` dan Routing Dua Bahasa (FR-18)
- [ ] Buat middleware `app/Http/Middleware/SetLocale.php`:
  - Ambil segmen `{locale}` dari rute (`id` atau `en`).
  - Simpan ke `session(['locale' => $locale])`.
  - Panggil `app()->setLocale($locale)`.
  - Set `URL::defaults(['locale' => $locale])` agar setiap pemanggilan `route('products.show', $product)` otomatis menyisipkan `locale` aktif.
- [ ] Daftarkan alias middleware `'set.locale'` di `bootstrap/app.php`.
- [ ] Atur `routes/web.php`:
  - Rute root `/`: redirect ke `'/' . session('locale', 'id')`.
  - Grup rute publik:
    ```php
    Route::prefix('{locale}')
        ->whereIn('locale', ['id', 'en'])
        ->middleware(['set.locale'])
        ->group(function () {
            Route::get('/', [HomeController::class, 'index'])->name('home');
            Route::get('/tentang-kami', [PageController::class, 'about'])->name('about');
            Route::get('/produk', [ProductController::class, 'index'])->name('products.index');
            Route::get('/produk/{product:slug}', [ProductController::class, 'show'])->name('products.show');
            Route::get('/kontak', [PageController::class, 'contact'])->name('contact');
            Route::get('/kebijakan-privasi', [PageController::class, 'privacy'])->name('privacy');
        });
    ```
  - Buat helper/fungsi di View Composer atau Blade untuk saklar `ID | EN` yang mengganti prefix `{locale}` pada URL saat ini (mempertahankan halaman & query string yang sedang dibuka pengunjung).

### Langkah 3.2: Penyusunan Kamus Bahasa `lang/id/` dan `lang/en/` (FR-17)
- [ ] Buat berkas bahasa terstruktur di `lang/id/` dan `lang/en/`:
  - `nav.php`: menu header, tombol Hubungi Kami, label footer.
  - `home.php`: judul & subjudul hero banner, ajakan lihat katalog, judul seksi 6 produk terbaru.
  - `catalog.php`: placeholder cari produk, label `"Semua Kategori"`, badge `"Habis"` / `"Out of Stock"`, `"Tersedia"` / `"In Stock"`, catatan stok dapat berubah, teks tombol WhatsApp, template pesan pembuka WA (`"Halo Bali Beli Handycraft, saya tertarik dengan produk :product..."`).
  - `about.php`: cerita Bali Beli Handycraft, 2 nilai utama usaha.
  - `contact.php`: alamat workshop di Bali, jam operasional, tombol Chat via WhatsApp & template pesan WA umum.
  - `privacy.php` & `cookie.php`: teks lengkap Kebijakan Privasi & pesan banner cookie dalam 2 bahasa.

### Langkah 3.3: Tema Visual Rotan & Layout Utama `layouts/public.blade.php` (NFR-02, NFR-03)
- [ ] Konfigurasi `resources/css/app.css` dengan Tailwind CSS v4 (`@theme`) mendefinisikan palet warna rotan:
  - Latar utama: putih bersih (`#FFFFFF`) & krem pasir lembut (`#FAF7F2`).
  - Warna utama rotan: cokelat rotan (`#8B5E3C`) & cokelat tua elegan (`#5C3D28`) untuk teks/heading/hover.
  - Aksen: emas rotan hangat (`#C89F72`).
- [ ] Buat `resources/views/layouts/public.blade.php` (satu layout utama untuk semua halaman publik):
  - `<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">` dan tag `<link rel="alternate" hreflang="id" ...>` / `hreflang="en"`.
  - **Header (`partials/header.blade.php`):** Logo + nama Bali Beli Handycraft, 4 menu navigasi, saklar `ID | EN`, tombol CTA `"Hubungi Kami"` (link ke WhatsApp / halaman Kontak), dan tombol hamburger Alpine.js untuk tampilan ponsel.
  - **Footer (`partials/footer.blade.php`):** Identitas usaha, alamat singkat Bali, tautan halaman (termasuk Kebijakan Privasi), dan tombol/nomor kontak.
  - **Banner Cookie (`partials/cookie-banner.blade.php` — FR-10):** Komponen Alpine.js yang muncul di bagian bawah layar bila `localStorage.getItem('cookie_notice_accepted')` belum diset; memuat penjelasan singkat bahwa situs hanya mencatat kunjungan anonim tanpa data pribadi, tautan ke halaman Kebijakan Privasi, dan tombol `"Mengerti"` / `"Got it"`.

### Langkah 3.4: Implementasi Controller & View Halaman Publik
- [ ] **`HomeController@index` (FR-03):**
  - Tampilkan Hero Banner dengan foto/ilustrasi tas rotan Bali, CTA ke halaman Produk, dan grid **6 produk terbaru** menggunakan komponen kartu produk bersama (`components/product-card.blade.php`).
- [ ] **`ProductController@index` (FR-04, FR-06):**
  - Ambil daftar seluruh kategori untuk tombol/pil filter kategori.
  - Terapkan pencarian aman pada `name_id` dan `name_en` (grouped `where` agar tidak bocor dari kondisi `is_active = true`):
    ```php
    $query->when($search, fn ($q) => $q->where(fn ($sub) =>
        $sub->where('name_id', 'like', "%{$search}%")
            ->orWhere('name_en', 'like', "%{$search}%")
    ));
    ```
  - Terapkan filter `category` jika dipilih.
  - Render kartu produk (thumbnail foto utama atau gambar placeholder, nama kategori terjemahan, nama produk terjemahan, harga `Rp ...`, lencana merah `"Habis"` jika `stock === 0`).
- [ ] **`ProductController@show` (FR-05, FR-06, FR-07, FR-20):**
  - Galeri foto interaktif menggunakan Alpine.js (`activeImage` berpindah saat thumbnail diklik).
  - Tampilkan harga (`number_format($product->price, 0, ',', '.')`), status stok (`Habis` merah jika `0`, atau `Tersedia: X unit` + waktu pembaruan terakhir).
  - Tampilkan kotak info wajib (Bagian 5.3 PRD): *"Stok dapat berubah sewaktu-waktu; ketersediaan pasti dikonfirmasi melalui WhatsApp."*
  - Tampilkan **Deskripsi Produk** dan seksi khusus **Narasi Budaya (Cultural Narrative)** memakai `$product->translated('description')` dan `$product->translated('cultural_narrative')` (otomatis fallback ke ID jika EN kosong — FR-20).
  - Susun URL WhatsApp dengan `rawurlencode()`:
    - Pesan berisi nama produk dalam bahasa aktif (`$product->translated('name')`).
    - Buka di tab baru dengan `target="_blank" rel="noopener noreferrer"`.
- [ ] **`PageController@about`, `@contact`, `@privacy` (FR-08, FR-09, FR-10, FR-21):**
  - `about.blade.php`: Cerita kerajinan rotan Bali Beli Handycraft, 2 nilai utama (mis. *Keaslian Anyaman Tradisional* & *Pemberdayaan Pengrajin Lokal*), serta bagian `<section id="kemitraan-reseller">` yang akan diisi komponen kalkulator pada Phase 4.
  - `contact.blade.php`: Informasi kontak, alamat workshop di Bali, jam operasional, dan tombol besar **Chat via WhatsApp**.
  - `privacy.blade.php`: Konten 2 bahasa yang menjelaskan secara jujur jenis data anonim yang dicatat (token acak sesi, bahasa, jenis perangkat, durasi perkiraan), data yang **tidak** dicatat (nama, email, telepon, IP mentah, lokasi presisi), masa retensi 12 bulan, dan hak pengunjung sesuai UU PDP No. 27 Tahun 2022.

---

## 4. Best Practices Phase 3

1. **Cegah XSS (NFR-04):** Selalu cetak teks dari database dengan `{{ ... }}`. Untuk teks multi-baris (deskripsi & narasi budaya), gunakan `{!! nl2br(e($product->translated('description'))) !!}` agar baris baru tetap rapi namun HTML berbahaya tetap ter-escape.
2. **Cegah SQL Injection (NFR-04):** Selalu gunakan Eloquent parameter binding pada pencarian `LIKE` dan filter kategori; jangan pernah menyisipkan `$_GET` langsung ke `DB::raw`.
3. **Performa Gambar & Responsif (NFR-03, NFR-09):** Berikan atribut `loading="lazy"` pada gambar kartu katalog dan `aspect-square object-cover` agar tata letak grid rapi di layar ponsel (360px) maupun laptop (1366px+).
4. **Komponen Kartu Produk Tunggal:** Buat satu Blade component `<x-product-card :product="$product" />` yang dipakai ulang di Beranda dan Katalog Produk agar tampilan dan aturan lencana stok habis konsisten.

---

## 5. Checklist Verifikasi & Kriteria Selesai Phase 3

- [ ] Mengakses `/` mengarah ke `/id`; klik saklar `EN` di halaman `/id/produk` mengarah ke `/en/produk` dan tersimpan di session.
- [ ] Beranda menampilkan banner dan tepat maksimal 6 produk terbaru.
- [ ] Halaman Produk dapat mencari berdasarkan nama produk (ID maupun EN) dan menyaring berdasarkan kategori.
- [ ] Produk dengan `stock = 0` menampilkan lencana **Habis** / **Out of Stock** di kartu katalog dan halaman detail.
- [ ] Produk yang kolom `_en`-nya dikosongkan otomatis menampilkan teks Bahasa Indonesia saat mode `/en` aktif (FR-20).
- [ ] Klik tombol WhatsApp di Detail Produk dan Kontak membuka URL `https://wa.me/{nomor}?text=...` dengan teks pesan sesuai bahasa aktif.
- [ ] Banner cookie muncul pada kunjungan pertama, dapat ditutup, dan halaman Kebijakan Privasi tampil lengkap dalam ID dan EN.
