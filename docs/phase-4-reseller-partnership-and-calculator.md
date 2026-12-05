# Phase 4: Halaman Kemitraan Reseller dan Kalkulator Estimasi Harga

**Estimasi Jadwal:** Minggu 9 (Awal)  
**Status Phase:** `[ ]` Belum Dimulai  
**Prasyarat:** Phase 1, Phase 2 (`ManageResellerSettings`), dan Phase 3 (halaman Tentang Kami `#kemitraan-reseller` & sistem i18n) selesai.

---

## 1. Tujuan, Ruang Lingkup, & Pemetaan PRD

Phase ini melengkapi segmen pengguna kedua (calon mitra bisnis / reseller) dengan informasi program kemitraan yang transparan dan **Kalkulator Estimasi Harga Reseller** interaktif menggunakan **Livewire 4**.

### Kebutuhan PRD yang Dicakup
- **FR-08 & FR-11:** Bagian Kemitraan Reseller di halaman Tentang Kami (penjelasan program, syarat, alur pemesanan, aturan harga, kalkulator estimasi, dan tombol WhatsApp kemitraan).
- **FR-12:** Jumlah `1` sampai batas minimum (bawaan `20`) memakai **harga normal**; jumlah di atas batas (mulai `21`) memakai **harga reseller**.
- **FR-13:** Rumus:
  - Jika `jumlah <= batas`: `total = harga × jumlah`
  - Jika `jumlah > batas`: `total = harga × jumlah × (1 - diskon / 100)`
- **FR-14:** Hasil ditampilkan sebagai **estimasi** dengan keterangan bahwa harga final disepakati di WhatsApp.
- **FR-15:** Validasi masukan kalkulator (wajib bilangan bulat positif; tolak `0`, angka negatif, desimal, dan non-angka).
- **FR-16 / NFR-07:** Batas jumlah dan persentase diskon dibaca dinamis dari tabel `settings` (tidak di-*hardcode*).
- **FR-21:** Seluruh konten Kemitraan Reseller & kalkulator tersedia dalam dua bahasa (ID & EN).

---

## 2. Tabel & Relasi Database yang Disentuh

Phase 4 tidak menambah tabel baru dan tidak melakukan penulisan ke database (sesuai ruang lingkup PRD: tidak ada pencatatan pesanan di sistem). Operasi hanya **READ**:
- `products`: mengambil daftar produk aktif (`id`, `name_id`, `name_en`, `price`) untuk dropdown pilihan produk pada kalkulator.
- `settings`: membaca `reseller_min_qty` (bawaan `'20'`), `reseller_discount_percent` (mis. `'15'`), dan `whatsapp_number` melalui `Setting::getValue(...)`.

---

## 3. Spesifikasi Logika & Aturan Matematika

Untuk memastikan logika bisnis bersih, konsisten, dan mudah diuji di Phase 6, pisahkan perhitungan ke class layanan murni `App\Services\ResellerPriceCalculator`:

- **Input:**
  - `int $unitPrice` (harga normal satuan produk dalam Rupiah)
  - `int $quantity` (jumlah unit `>= 1`)
  - `int $minQtyThreshold` (dibaca dari `settings.reseller_min_qty`, default `20`)
  - `float $discountPercent` (dibaca dari `settings.reseller_discount_percent`, default `15`)
- **Logika Cabang:**
  - `$isResellerTier = $quantity > $minQtyThreshold;` (contoh: `19` -> `false`, `20` -> `false`, `21` -> `true`).
  - `$normalSubtotal = $unitPrice * $quantity;`
  - Jika `$isResellerTier === true`:
    - `$totalEstimate = (int) round($normalSubtotal * (1 - ($discountPercent / 100)));`
    - `$discountAmount = $normalSubtotal - $totalEstimate;`
    - `$effectiveUnitPrice = (int) round($unitPrice * (1 - ($discountPercent / 100)));`
  - Jika `$isResellerTier === false`:
    - `$totalEstimate = $normalSubtotal;`
    - `$discountAmount = 0;`
    - `$effectiveUnitPrice = $unitPrice;`

---

## 4. Langkah-Langkah Pengerjaan (Step-by-Step)

### Langkah 4.1: Pembuatan Service `ResellerPriceCalculator`
- [ ] Buat file `app/Services/ResellerPriceCalculator.php`.
- [ ] Implementasikan method `calculate(int $unitPrice, int $quantity): array` yang membaca `reseller_min_qty` dan `reseller_discount_percent` dari `Setting::getValue(...)` dan mengembalikan array terstruktur:
  - `is_reseller_tier` (bool)
  - `min_qty_threshold` (int)
  - `discount_percent` (float)
  - `unit_price` (int)
  - `effective_unit_price` (int)
  - `quantity` (int)
  - `normal_subtotal` (int)
  - `discount_amount` (int)
  - `total_estimate` (int)

### Langkah 4.2: Pembuatan Komponen Livewire `ResellerCalculator`
- [ ] Generate komponen: `php artisan make:livewire ResellerCalculator`
- [ ] Properti publik pada `app/Livewire/ResellerCalculator.php`:
  - `public ?int $productId = null;`
  - `public mixed $quantity = 21;` (atau kosong/default 1 — gunakan nilai awal yang valid dan langsung bisa diuji pengguna)
  - `public string $locale = 'id';` (disimpan saat `mount()` dari `app()->getLocale()` agar pada request AJAX Livewire berikutnya, bahasa UI & pesan error validasi tetap mengikuti locale halaman, bukan kembali ke default).
  - `public ?array $result = null;`
- [ ] Aturan Validasi (FR-15):
  - `productId`: `['required', 'integer', 'exists:products,id']`
  - `quantity`: `['required', 'integer', 'min:1', 'max:100000']`
  - Catatan penting: saat user mengetik desimal seperti `20.5` atau teks `"abc"` atau `0` atau `-5`, validasi `integer|min:1` milik Laravel/Livewire akan menolaknya dan menampilkan pesan error terjemahan dari `lang/{locale}/reseller.php`.
- [ ] Pada `mount()`: set `$this->locale = app()->getLocale()`, pilih produk aktif pertama sebagai default jika ada, lalu jalankan perhitungan awal.
- [ ] Setiap perubahan `productId` atau `quantity` (`updated(...)`) atau submit tombol `"Hitung Estimasi"`:
  - Panggil `app()->setLocale($this->locale)`.
  - Jalankan `$this->validate()`; bila gagal, set `$this->result = null` agar tidak menampilkan angka estimasi yang kedaluwarsa bersama pesan error.
  - Bila valid, hitung hasil lewat `ResellerPriceCalculator`.
- [ ] Sediakan computed/helper URL WhatsApp kemitraan (`whatsappUrl`):
  - Jika `$result` tersedia, susun pesan pembuka sesuai `$this->locale` yang menyertakan nama produk, jumlah unit, dan estimasi total harga (mis. *"Halo Bali Beli Handycraft, saya berminat menjadi reseller untuk produk [Nama Produk] sebanyak [X] unit..."*).

### Langkah 4.3: Tampilan Seksi Kemitraan Reseller & Kalkulator (`resources/views/livewire/reseller-calculator.blade.php`)
- [ ] Lengkapi berkas bahasa `lang/id/reseller.php` dan `lang/en/reseller.php`.
- [ ] Pada `resources/views/pages/about.blade.php` di dalam `<section id="kemitraan-reseller">` (FR-11):
  1. **Penjelasan Program Kemitraan:** Manfaat bermitra dengan pengrajin rotan Bali Beli Handycraft.
  2. **Syarat & Ketentuan Singkat:** Minimum order di atas batas (`> reseller_min_qty` unit), konfirmasi stok & jadwal produksi via WhatsApp.
  3. **Alur Pemesanan Reseller:** 4 langkah sederhana (Pilih produk & hitung estimasi -> Hubungi WhatsApp -> Konfirmasi stok, harga final & ongkir -> Pembayaran & pengiriman).
  4. **Aturan Harga Transparan:** Menampilkan teks dinamis dari database (mis. *"1 – 20 unit: Harga Normal | Mulai 21 unit ke atas: Diskon 15% Harga Reseller"*).
  5. **Embed Komponen Livewire:** `<livewire:reseller-calculator />`.
- [ ] Pada `reseller-calculator.blade.php`:
  - Gunakan `type="text" inputmode="numeric"` atau `type="number" step="1"` dengan validasi server-side tetap aktif (menggunakan `inputmode="numeric"` memudahkan pengujian input non-angka di browser agar pesan error validasi server terlihat jelas).
  - Tampilkan rincian hasil: Kategori Harga (Badge `"Harga Normal"` atau `"Harga Reseller (Diskon X%)"`), Harga Satuan, Jumlah Unit, Total Normal, Potongan Diskon, dan **Total Estimasi**.
  - Tampilkan kotak peringatan jelas (FR-14): *"Catatan: Angka di atas hanyalah estimasi. Harga final, ketersediaan stok, dan biaya pengiriman disepakati langsung melalui WhatsApp."*
  - Tampilkan tombol CTA hijau/cokelat **Hubungi WhatsApp Kemitraan**.

---

## 5. Best Practices Phase 4

1. **Sinkronisasi Locale di Livewire:** Request AJAX Livewire memanggil endpoint `/livewire/update` yang tidak melewati prefix `/{locale}` di URL. Menyimpan `$locale` sebagai properti komponen dan memanggil `app()->setLocale($this->locale)` di `hydrate()` / `updated()` mencegah bug di mana pesan error atau hasil kalkulator tiba-tiba berubah ke Bahasa Indonesia saat user sedang berada di halaman `/en/tentang-kami`.
2. **Jangan Percaya Validasi HTML Saja:** Atribut HTML `min="1"` mudah dilewati lewat DevTools; validasi server-side Laravel (`integer|min:1`) di komponen Livewire adalah penjaga utama FR-15.
3. **Clear Stale Result on Error:** Selalu kosongkan `$this->result` saat validasi gagal agar pengguna tidak salah membaca hasil perhitungan sebelumnya ketika input barunya tidak valid.

---

## 6. Checklist Verifikasi & Kriteria Selesai Phase 4

- [ ] Seksi Kemitraan Reseller tampil lengkap di halaman Tentang Kami dalam Bahasa Indonesia dan Inggris.
- [ ] Angka batas jumlah (`20`) dan persentase diskon yang tampil di aturan harga & kalkulator berubah otomatis ketika admin mengubahnya di Filament `ManageResellerSettings`.
- [ ] Uji batas kalkulator:
  - `qty = 19` -> Harga Normal (`harga × 19`, diskon `0`).
  - `qty = 20` -> Harga Normal (`harga × 20`, diskon `0`).
  - `qty = 21` -> Harga Reseller (`harga × 21 × (1 - diskon/100)`).
- [ ] Uji validasi masukan: `0`, `-1`, `20.5`, dan `"abc"` ditolak dengan pesan error sesuai bahasa aktif dan tidak memunculkan hasil estimasi.
- [ ] Keterangan bahwa hasil hanyalah estimasi tampil jelas di bawah total perhitungan.
- [ ] Tombol WhatsApp kemitraan membuka `wa.me` dengan pesan pembuka yang menyertakan nama produk & jumlah unit.
