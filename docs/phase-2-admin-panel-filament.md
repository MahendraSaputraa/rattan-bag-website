# Phase 2: Panel Admin Filament (Manajemen Katalog, Galeri, Stok Manual, & Pengaturan Reseller)

**Estimasi Jadwal:** Minggu 6 (Akhir) – Minggu 7 (Awal)  
**Status Phase:** `[ ]` Belum Dimulai  
**Prasyarat:** Phase 1 selesai (`migrate:fresh --seed` sukses, Model & Trait terverifikasi).

---

## 1. Tujuan, Ruang Lingkup, & Pemetaan PRD

Phase ini membangun seluruh antarmuka pengelolaan toko di `/admin` menggunakan **Filament 5** yang dirancang khusus untuk pengguna dengan **literasi teknologi dasar** (pemilik Bali Beli Handycraft). Seluruh label, pesan validasi, notifikasi, dan tombol wajib menggunakan **Bahasa Indonesia** yang jelas dan lugas.

### Kebutuhan PRD yang Dicakup
- **FR-06:** Stok bernilai `0` tampil jelas dengan status **Habis**.
- **FR-16 & FR-28:** Halaman Pengaturan Reseller untuk mengubah batas jumlah unit (`20`) dan persentase diskon tanpa menyentuh kode.
- **FR-19:** Input konten dua bahasa (Indonesia wajib, Inggris opsional dengan keterangan fallback) untuk produk dan kategori.
- **FR-22:** Panel admin tetap berbahasa Indonesia (terlepas dari bahasa yang dipilih pengunjung di situs publik).
- **FR-23:** Login panel di `/admin`; hanya akun admin sah yang boleh masuk.
- **FR-24:** `ProductResource` (CRUD produk lengkap).
- **FR-25:** `CategoryResource` (CRUD kategori dua bahasa).
- **FR-26:** Unggah foto dengan validasi format `JPG, JPEG, PNG` dan ukuran maksimal `2 MB` (`2048 KB`), mendukung galeri multi-foto berurutan (`product_images`).
- **FR-27:** Pembaruan stok menyimpan nilai baru (`>= 0`) dan mencatat waktu pembaruan (`stock_updated_at`).
- **NFR-01 & NFR-04:** Panel sederhana untuk skor SUS >= 68; proteksi CSRF, validasi input, dan otorisasi akses.

---

## 2. Tabel & Relasi Database yang Disentuh

Pada Phase 2, panel admin melakukan operasi **Create, Read, Update, Delete (CRUD)** terhadap 4 tabel berikut:
1. `users`: Autentikasi login `/admin` melalui `FilamentUser::canAccessPanel()`.
2. `categories` (`1:N` ke `products`): Penambahan & pengubahan kategori. Saat menghapus kategori, sistem memeriksa apakah `$record->products()->exists()`; jika ya, tombol hapus dicegah/menampilkan notifikasi Bahasa Indonesia *"Kategori tidak dapat dihapus karena masih memiliki produk."*
3. `products` (`N:1` ke `categories`, `1:N` ke `product_images`): Penyimpanan produk beserta pembaruan `stock_updated_at` otomatis ketika nilai `stock` berubah. Relasi `images` dikelola langsung melalui komponen `Repeater` Filament dengan `relationship('images')` dan kolom `sort_order`.
4. `settings`: Dibaca dan diperbarui melalui halaman kustom `ManageResellerSettings`, yang otomatis menghapus cache pengaturan (`Setting::setValue(...)`).

---

## 3. Langkah-Langkah Pengerjaan (Step-by-Step)

### Langkah 2.1: Konfigurasi `AdminPanelProvider` (Bahasa Indonesia & Tema Rotan)
- [ ] Edit `app/Providers/Filament/AdminPanelProvider.php`:
  - `->id('admin')` dan `->path('admin')`.
  - `->brandName('Bali Beli Handycraft')`.
  - Warna primer bernuansa cokelat rotan hangat (mis. `Color::hex('#8B5E3C')` atau `Color::Amber`).
  - Paksa locale panel tetap Bahasa Indonesia dengan menambahkan middleware kecil (mis. `ForceAdminIndonesianLocale`) pada `->middleware([...])` panel yang menjalankan `app()->setLocale('id')` agar tidak pernah terpengaruh session bahasa Inggris dari situs publik (FR-22).
  - Nonaktifkan registrasi akun baru (`->registration(false)`) dan atur navigasi grup yang rapi: `"Katalog Toko"`, `"Pengaturan"`, dan `"Analitik"` (untuk Phase 5).
- [ ] Pastikan berkas terjemahan Bahasa Indonesia untuk Laravel & Filament tersedia (`lang/id/` atau publikasi terjemahan Filament jika diperlukan).

### Langkah 2.2: Pembuatan `CategoryResource` (FR-25)
- [ ] Generate resource: `php artisan make:filament-resource Category`
- [ ] Konfigurasi Form (`CategoryForm`):
  - `TextInput::make('name_id')`: Label `"Nama Kategori (Indonesia)"`, `required()`, `maxLength(100)`, `live(onBlur: true)` untuk mengisi otomatis `slug` saat tambah baru.
  - `TextInput::make('name_en')`: Label `"Nama Kategori (Inggris)"`, `nullable()`, `maxLength(100)`, helperText: *"Opsional. Jika dikosongkan, website akan menampilkan nama Bahasa Indonesia."*
  - `TextInput::make('slug')`: Label `"Slug URL"`, `required()`, `unique(ignoreRecord: true)`, `maxLength(120)`.
- [ ] Konfigurasi Table (`CategoriesTable`):
  - Kolom: `name_id` (`searchable()`, `sortable()`), `name_en` (placeholder `"-"`), `products_count` (`counts('products')`, label `"Jumlah Produk"`), `updated_at` (`dateTime('d M Y H:i')`).
  - Proteksi Delete Action: gunakan `before()` hook pada `DeleteAction` untuk mengecek `$record->products()->exists()` dan membatalkan dengan `Notification::make()->danger()` jika masih dipakai produk.

### Langkah 2.3: Pembuatan `ProductResource` (FR-24, FR-26, FR-27)
- [ ] Generate resource: `php artisan make:filament-resource Product`
- [ ] Konfigurasi Form (`ProductForm`) menggunakan `Tabs` atau `Section` agar tidak terasa panjang/menakutkan bagi pemilik UMKM:
  1. **Tab/Bagian 1 — Informasi Dasar & Stok:**
     - `Select::make('category_id')`: Label `"Kategori"`, `relationship('category', 'name_id')`, `required()`, `searchable()`, `preload()`.
     - `TextInput::make('price')`: Label `"Harga Normal (Rp)"`, `numeric()`, `integer()`, `minValue(0)`, `prefix('Rp')`, `required()`.
     - `TextInput::make('stock')`: Label `"Stok Tersedia (Unit)"`, `numeric()`, `integer()`, `minValue(0)`, `default(0)`, `required()`, helperText: *"Isi 0 jika barang habis. Catat perubahan stok di hari yang sama setelah pesanan WhatsApp."*
     - `Toggle::make('is_active')`: Label `"Tampilkan di Website"`, `default(true)`.
  2. **Tab/Bagian 2 — Konten Bahasa Indonesia (Wajib):**
     - `TextInput::make('name_id')`: Label `"Nama Produk (Indonesia)"`, `required()`, `maxLength(150)`, auto-fill `slug` saat create.
     - `TextInput::make('slug')`: `required()`, `unique(ignoreRecord: true)`.
     - `Textarea::make('description_id')` / `RichEditor` sederhana (atau `Textarea` agar bebas masalah sanitasi HTML & mudah dijelaskan — direkomendasikan `Textarea` dengan `rows(4)`): Label `"Deskripsi Produk (Indonesia)"`, `required()`.
     - `Textarea::make('cultural_narrative_id')`: Label `"Narasi Budaya / Cerita Produk (Indonesia)"`, `rows(4)`, `required()`.
  3. **Tab/Bagian 3 — Konten Bahasa Inggris (Opsional dengan Fallback):**
     - `TextInput::make('name_en')`: Label `"Product Name (English)"`, `nullable()`, `maxLength(150)`.
     - `Textarea::make('description_en')`: Label `"Product Description (English)"`, `nullable()`, `rows(4)`.
     - `Textarea::make('cultural_narrative_en')`: Label `"Cultural Narrative (English)"`, `nullable()`, `rows(4)`.
  4. **Tab/Bagian 4 — Galeri Foto Produk (FR-26):**
     - `Repeater::make('images')` dengan `->relationship('images')` dan `->orderColumn('sort_order')` + `->reorderable()`:
       - `FileUpload::make('image_path')`: Label `"Foto Produk"`, `image()`, `disk('public')`, `directory('products')`, `acceptedFileTypes(['image/jpeg', 'image/png'])`, `maxSize(2048)` (maks. 2 MB), `required()`, helperText: *"Format JPG/JPEG/PNG, ukuran maksimal 2 MB. Foto paling atas menjadi foto utama."*
       - Atur `->defaultItems(1)` dan `->addActionLabel('Tambah Foto Lainnya')`.

- [ ] **Otomatisasi `stock_updated_at` (FR-27):**
  - Pada `CreateProduct::mutateFormDataBeforeCreate(array $data)`: set `$data['stock_updated_at'] = now()`.
  - Pada `EditProduct::mutateFormDataBeforeSave(array $data)`: bandingkan `(int) $data['stock'] !== (int) $this->record->stock`; jika berubah, set `$data['stock_updated_at'] = now()`.

- [ ] **Konfigurasi Tabel & Action Cepat Stok (`ProductsTable`):**
  - Kolom:
    - `ImageColumn::make('primaryImage.image_path')` (`disk('public')`, square thumbnail).
    - `name_id` (label `"Nama Produk"`, `searchable()`, `sortable()`).
    - `category.name_id` (label `"Kategori"`, `sortable()`).
    - `price` (`money('IDR', locale: 'id')`, `sortable()`).
    - `stock` dengan `BadgeColumn` / `TextColumn::badge()`: jika `0` tampilkan `"Habis"` berwarna `danger` (merah); jika `1..5` tampilkan `"{$state} unit"` berwarna `warning`; jika `> 5` berwarna `success`.
    - `stock_updated_at` (label `"Stok Diperbarui"`, `since()` / `dateTime('d M Y H:i')`).
  - Filter: `SelectFilter::make('category_id')` dan `TernaryFilter::make('habis')` untuk menyaring stok `0`.
  - **Table Action Khusus `"Perbarui Stok"` (SOP Bagian 5.3 PRD):**
    - Tombol satu klik di setiap baris produk yang membuka modal kecil berisi 1 field: `TextInput::make('stock')` (`integer`, `minValue(0)`, `required`, `default(fn ($record) => $record->stock)`).
    - Saat disimpan, memperbarui `stock` dan `stock_updated_at = now()`, lalu memunculkan notifikasi sukses `"Stok produk berhasil diperbarui."`

### Langkah 2.4: Halaman Pengaturan Reseller & Kontak (`ManageResellerSettings`) (FR-28)
- [ ] Generate page: `php artisan make:filament-page ManageResellerSettings`
- [ ] Atur label navigasi: `"Pengaturan Reseller & Toko"`, grup `"Pengaturan"`.
- [ ] Form menggunakan state yang dimuat dari `Setting::getValue(...)` pada `mount()`:
  - `TextInput::make('reseller_min_qty')`: Label `"Batas Minimum Harga Normal (Unit)"`, `integer()`, `minValue(1)`, `required()`, helperText: *"Pesanan di atas angka ini (mis. mulai 21 jika diisi 20) otomatis mendapat harga reseller."*
  - `TextInput::make('reseller_discount_percent')`: Label `"Persentase Diskon Reseller (%)"`, `numeric()`, `minValue(0)`, `maxValue(99)`, `suffix('%')`, `required()`.
  - `TextInput::make('whatsapp_number')`: Label `"Nomor WhatsApp Toko (Format 628...)"`, `required()`, `regex('/^62[0-9]{8,15}$/')`, helperText: *"Gunakan awalan 62 tanpa tanda + atau spasi, contoh: 6281234567890."*
  - `TextInput::make('visit_retention_days')`: Label `"Masa Simpan Riwayat Kunjungan (Hari)"`, `integer()`, `minValue(30)`, `maxValue(1095)`, `required()`, helperText: *"Bawaan: 365 hari (12 bulan)."*
- [ ] Saat `save()`, panggil `Setting::setValue(...)` untuk masing-masing kunci dan tampilkan notifikasi sukses Bahasa Indonesia.

---

## 4. Best Practices Phase 2

1. **UX Untuk Literasi Teknologi Dasar (NFR-01):** Hindari istilah teknis seperti *slug*, *nullable*, atau *fallback* pada label utama; letakkan penjelasan singkat dalam Bahasa Indonesia sehari-hari di `helperText`.
2. **Keamanan Unggahan File (FR-26, NFR-04):** Validasi ganda tipe MIME (`image/jpeg`, `image/png`) dan ukuran (`maxSize(2048)`) di Filament. Pastikan `public/storage/products` tidak mengeksekusi skrip PHP.
3. **Pembersihan File Lama:** Filament `FileUpload` secara otomatis menangani penghapusan file saat tombol silang ditekan di form, namun pastikan model event `ProductImage::deleted` (dari Phase 1) tetap aktif saat seluruh baris `Repeater` atau seluruh `Product` dihapus.
4. **Isolasi Bahasa Panel (FR-22):** Middleware panel admin memastikan walaupun admin sebelumnya membuka situs publik dalam mode `/en`, ketika membuka `/admin` seluruh antarmuka tetap 100% Bahasa Indonesia.

---

## 5. Checklist Verifikasi & Kriteria Selesai Phase 2

- [ ] Mengakses `/admin` tanpa login otomatis diarahkan ke halaman login Filament.
- [ ] Pengguna dengan `is_admin = false` ditolak masuk ke `/admin` (HTTP 403).
- [ ] Seluruh menu, tombol, pesan validasi, dan notifikasi di `/admin` tampil dalam Bahasa Indonesia.
- [ ] CRUD Kategori berjalan lancar; menghapus kategori yang masih memiliki produk ditolak dengan pesan error ramah.
- [ ] CRUD Produk berjalan lancar; unggah 2–3 foto JPG/PNG < 2 MB berhasil, urutan foto dapat digeser, unggah file > 2 MB atau `.pdf`/`.php` ditolak.
- [ ] Mengubah stok lewat modal cepat `"Perbarui Stok"` mengubah angka stok dan memperbarui `stock_updated_at`; stok `0` tampil sebagai lencana merah **Habis**; stok `-1` ditolak.
- [ ] Mengubah diskon reseller & batas jumlah di `ManageResellerSettings` langsung tersimpan di tabel `settings` dan cache ter-refresh.
