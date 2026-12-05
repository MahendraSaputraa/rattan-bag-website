# Phase 1: Inisialisasi Proyek, Penguncian Lingkungan, dan Arsitektur Database

**Estimasi Jadwal:** Minggu 6 (Awal Implementasi)  
**Status Phase:** `[ ]` Belum Dimulai  
**Prasyarat:** Database server MySQL 8+ dan PHP 8.3 tersedia di lingkungan lokal (Laragon).

---

## 1. Tujuan, Ruang Lingkup, & Pemetaan PRD

Phase ini membangun fondasi aplikasi yang kokoh, aman, dan versi-terkunci (*version-locked*) sebelum fitur admin maupun halaman publik dibuat. Seluruh struktur tabel, indeks, relasi database, dan model Eloquent diselesaikan di phase ini agar tidak terjadi perubahan skema berulang di tengah jalan.

### Kebutuhan PRD yang Dicakup
- **FR-16 / NFR-07:** Penyimpanan parameter bisnis dinamis (`reseller_min_qty`, `reseller_discount_percent`, `whatsapp_number`, `visit_retention_days`, `visit_timeout_minutes`) di tabel `settings`.
- **FR-19 & FR-20:** Struktur kolom terpisah `_id` dan `_en` pada `categories` dan `products` beserta logika *fallback* ke Bahasa Indonesia.
- **FR-23:** Penyiapan tabel `users` dengan penanda/akses admin yang aman.
- **FR-26:** Dukungan galeri multi-foto berurutan melalui tabel `product_images`.
- **FR-27:** Kolom `stock` (`unsignedInteger`, tidak boleh negatif) dan `stock_updated_at` pada tabel `products`.
- **NFR-04, NFR-05, NFR-08:** Keamanan dasar `.env`, hashing password, penguncian versi `composer.lock` & `package-lock.json`.

---

## 2. Desain Skema & Relasi Database Detail

### 2.1 Diagram Relasi Model Eloquent

```mermaid
erDiagram
    categories ||--o{ products : "hasMany (restrictOnDelete)"
    products ||--o{ product_images : "hasMany (cascadeOnDelete)"
    visits ||--o{ page_views : "hasMany (cascadeOnDelete)"
    products ||--o{ page_views : "hasMany (nullOnDelete)"
```

### 2.2 Spesifikasi Kolom Per Tabel

#### 1) `users`
| Kolom | Tipe Laravel / MySQL | Aturan & Constraint | Keterangan |
| --- | --- | --- | --- |
| `id` | `id()` (`BIGINT UNSIGNED`) | PK, Auto Increment | ID pengguna |
| `name` | `string('name', 100)` | NOT NULL | Nama pemilik/admin |
| `email` | `string('email', 150)` | UNIQUE, NOT NULL | Email login panel `/admin` |
| `password` | `string('password')` | NOT NULL | Hash Bcrypt/Argon2id (NFR-04) |
| `is_admin` | `boolean('is_admin')` | DEFAULT `true` | Penanda eksplisit hak akses panel admin |
| `remember_token` | `rememberToken()` | NULLABLE | Token sesi "Ingat Saya" |
| `created_at`, `updated_at` | `timestamps()` | NULLABLE | Waktu buat & ubah |

#### 2) `categories`
| Kolom | Tipe Laravel / MySQL | Aturan & Constraint | Keterangan |
| --- | --- | --- | --- |
| `id` | `id()` (`BIGINT UNSIGNED`) | PK, Auto Increment | ID kategori |
| `slug` | `string('slug', 120)` | UNIQUE, NOT NULL | Slug URL ramah (auto dari `name_id`) |
| `name_id` | `string('name_id', 100)` | NOT NULL | Nama kategori Bahasa Indonesia |
| `name_en` | `string('name_en', 100)` | NULLABLE | Nama kategori Bahasa Inggris (fallback ke `name_id`) |
| `created_at`, `updated_at` | `timestamps()` | NULLABLE | Waktu buat & ubah |

#### 3) `products`
| Kolom | Tipe Laravel / MySQL | Aturan & Constraint | Keterangan |
| --- | --- | --- | --- |
| `id` | `id()` (`BIGINT UNSIGNED`) | PK, Auto Increment | ID produk |
| `category_id` | `foreignId('category_id')` | FK -> `categories.id`, `restrictOnDelete()` | Kategori produk |
| `slug` | `string('slug', 180)` | UNIQUE, NOT NULL | Slug URL halaman detail produk |
| `name_id` | `string('name_id', 150)` | NOT NULL, INDEX | Nama produk (ID) |
| `name_en` | `string('name_en', 150)` | NULLABLE, INDEX | Nama produk (EN) |
| `description_id` | `text('description_id')` | NOT NULL | Deskripsi produk (ID) |
| `description_en` | `text('description_en')` | NULLABLE | Deskripsi produk (EN) |
| `cultural_narrative_id` | `text('cultural_narrative_id')` | NOT NULL | Narasi budaya anyaman rotan (ID) |
| `cultural_narrative_en` | `text('cultural_narrative_en')` | NULLABLE | Narasi budaya (EN) |
| `price` | `unsignedBigInteger('price')` | NOT NULL | Harga normal dalam Rupiah utuh (tanpa desimal) |
| `stock` | `unsignedInteger('stock')` | DEFAULT `0` | Jumlah stok saat ini (`0` = Habis) |
| `stock_updated_at` | `timestamp('stock_updated_at')` | NULLABLE | Waktu terakhir stok diubah admin (FR-27) |
| `is_active` | `boolean('is_active')` | DEFAULT `true`, INDEX | Status tampil di katalog publik |
| `created_at`, `updated_at` | `timestamps()` | NULLABLE | `created_at` dipakai untuk 6 produk terbaru |

*Indeks Tambahan:* `index(['category_id', 'is_active', 'created_at'])` untuk mempercepat filter kategori dan pengurutan produk terbaru di Beranda & Katalog.

#### 4) `product_images`
| Kolom | Tipe Laravel / MySQL | Aturan & Constraint | Keterangan |
| --- | --- | --- | --- |
| `id` | `id()` (`BIGINT UNSIGNED`) | PK, Auto Increment | ID foto |
| `product_id` | `foreignId('product_id')` | FK -> `products.id`, `cascadeOnDelete()` | Produk pemilik foto |
| `image_path` | `string('image_path', 255)` | NOT NULL | Path relatif di disk `public` (mis. `products/abc.jpg`) |
| `sort_order` | `unsignedSmallInteger('sort_order')` | DEFAULT `0` | Urutan tampil; angka terkecil jadi foto utama |
| `created_at`, `updated_at` | `timestamps()` | NULLABLE | Waktu unggah |

*Indeks Tambahan:* `index(['product_id', 'sort_order'])`.

#### 5) `settings`
| Kolom | Tipe Laravel / MySQL | Aturan & Constraint | Keterangan |
| --- | --- | --- | --- |
| `key` | `string('key', 100)` | PK (`primary()`) | Kunci pengaturan unik |
| `value` | `text('value')` | NULLABLE | Nilai pengaturan (disimpan sebagai string) |
| `updated_at` | `timestamp('updated_at')` | NULLABLE | Waktu perubahan terakhir |

#### 6) `visits`
| Kolom | Tipe Laravel / MySQL | Aturan & Constraint | Keterangan |
| --- | --- | --- | --- |
| `id` | `id()` (`BIGINT UNSIGNED`) | PK, Auto Increment | ID internal kunjungan |
| `visit_token` | `uuid('visit_token')` | UNIQUE, NOT NULL | Token acak anonim (disimpan di session/cookie) |
| `started_at` | `timestamp('started_at')` | NOT NULL, INDEX | Waktu mulai kunjungan |
| `last_active_at` | `timestamp('last_active_at')` | NOT NULL, INDEX | Waktu ping/aktivitas terakhir |
| `duration_seconds` | `unsignedInteger('duration_seconds')` | DEFAULT `0` | Perkiraan durasi (`last_active_at - started_at`) |
| `page_count` | `unsignedSmallInteger('page_count')` | DEFAULT `1` | Jumlah halaman yang dibuka dalam sesi |
| `landing_page` | `string('landing_page', 255)` | NOT NULL | Path halaman pertama yang dibuka |
| `locale` | `char('locale', 2)` | DEFAULT `'id'`, INDEX | Bahasa kunjungan (`id` atau `en`) |
| `device_type` | `string('device_type', 20)` | DEFAULT `'desktop'`, INDEX | `mobile`, `tablet`, atau `desktop` |
| `is_bot` | `boolean('is_bot')` | DEFAULT `false` | Penanda bot (diabaikan pada statistik) |
| `created_at`, `updated_at` | `timestamps()` | NULLABLE | Audit timestamp Laravel |

#### 7) `page_views` *(Disiapkan untuk Sub-phase 5B)*
| Kolom | Tipe Laravel / MySQL | Aturan & Constraint | Keterangan |
| --- | --- | --- | --- |
| `id` | `id()` (`BIGINT UNSIGNED`) | PK, Auto Increment | ID tayangan halaman |
| `visit_id` | `foreignId('visit_id')` | FK -> `visits.id`, `cascadeOnDelete()` | Sesi kunjungan terkait |
| `product_id` | `foreignId('product_id')` | NULLABLE, FK -> `products.id`, `nullOnDelete()` | Diisi jika halaman adalah Detail Produk |
| `page_url` | `string('page_url', 255)` | NOT NULL | Path URL halaman yang dilihat |
| `viewed_at` | `timestamp('viewed_at')` | NOT NULL, INDEX | Waktu halaman dibuka |
| `duration_seconds` | `unsignedInteger('duration_seconds')` | DEFAULT `0` | Perkiraan lama melihat halaman ini |

---

## 3. Langkah-Langkah Pengerjaan (Step-by-Step)

### Langkah 1.1: Verifikasi Lingkungan & Pembuatan Database
- [ ] Pastikan PHP CLI dan web server Laragon menggunakan **PHP 8.3** (`php -v` menampilkan `8.3.x`).
- [ ] Pastikan ekstensi PHP aktif: `bcmath`, `ctype`, `fileinfo`, `intl`, `json`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `gd`/`imagick`.
- [ ] Buat database MySQL kosong bernama `rattan_bag_bali` dengan collation `utf8mb4_unicode_ci`.

### Langkah 1.2: Inisialisasi Laravel 13 & Instalasi Filament 5
- [ ] Buat proyek Laravel 13 di root workspace (atau subdirektori sesuai struktur repo):
  ```powershell
  composer create-project laravel/laravel:^13.0 .
  ```
- [ ] Pasang Filament 5 (di PowerShell gunakan tanda `~` agar tidak terganggu karakter `^`):
  ```powershell
  composer require filament/filament:"~5.0"
  php artisan filament:install --panels
  ```
- [ ] Pasang dependensi frontend Node/Vite & Tailwind CSS v4:
  ```powershell
  npm install
  ```
- [ ] Pastikan `composer.lock` dan `package-lock.json` ikut di-track di Git untuk mengunci versi (NFR-08).

### Langkah 1.3: Konfigurasi Dasar `.env`, Timezone, & Storage
- [ ] Atur `.env` (jangan pernah commit `.env` ke Git, pastikan `.gitignore` mencakup `.env`):
  - `APP_NAME="Bali Beli Handycraft"`
  - `APP_LOCALE=id`
  - `APP_FALLBACK_LOCALE=id`
  - `APP_TIMEZONE=Asia/Makassar`
  - `FILESYSTEM_DISK=public`
  - `DB_CONNECTION=mysql`, `DB_DATABASE=rattan_bag_bali`, dst.
- [ ] Buat symbolic link storage agar foto produk dapat diakses publik:
  ```powershell
  php artisan storage:link
  ```

### Langkah 1.4: Pembuatan Migrasi Database Secara Berurutan
Buat dan isi 7 file migrasi di `database/migrations/` sesuai urutan ketergantungan Foreign Key:
- [ ] `0001_01_01_000000_create_users_table.php` (tambahkan kolom `is_admin`).
- [ ] `create_categories_table.php`
- [ ] `create_products_table.php`
- [ ] `create_product_images_table.php`
- [ ] `create_settings_table.php`
- [ ] `create_visits_table.php`
- [ ] `create_page_views_table.php`
- [ ] Jalankan `php artisan migrate` dan pastikan tidak ada galat.

### Langkah 1.5: Pembuatan Trait Terjemahan & Model Eloquent
- [ ] Buat trait `app/Models/Concerns/HasBilingualAttributes.php`:
  - Menyediakan method `translated(string $field, ?string $locale = null): ?string`.
  - Logika: ambil locale aktif (`$locale ?? app()->getLocale()`). Jika `'en'`, cek kolom `{$field}_en`; jika kosong/`null`/whitespace saja, otomatis kembalikan `{$field}_id` (FR-20).
- [ ] Buat/lengkapi seluruh Model di `app/Models/`:
  1. `User`: implementasikan `Filament\Models\Contracts\FilamentUser` (`canAccessPanel()` hanya `true` jika `$this->is_admin === true`).
  2. `Category`: `use HasBilingualAttributes`, relasi `products(): HasMany`.
  3. `Product`: `use HasBilingualAttributes`, `$casts` (`price => 'integer'`, `stock => 'integer'`, `stock_updated_at => 'datetime'`, `is_active => 'boolean'`), relasi `category(): BelongsTo`, `images(): HasMany` (urut `sort_order`), `primaryImage(): HasOne` (`ofMany('sort_order', 'min')`), `pageViews(): HasMany`, serta scope `active()` dan `inStock()`.
  4. `ProductImage`: relasi `product(): BelongsTo`, serta model event `deleted` untuk menghapus file fisik `Storage::disk('public')->delete($image->image_path)` agar tidak meninggalkan file sampah.
  5. `Setting`: `$primaryKey = 'key'`, `$incrementing = false`, `$keyType = 'string'`, `const CREATED_AT = null`. Sediakan method statis `Setting::getValue(string $key, mixed $default = null): mixed` dengan `Cache::rememberForever("setting.{$key}", ...)` dan `Setting::setValue(string $key, mixed $value): void` yang sekaligus menghapus cache.
  6. `Visit`: `$casts` (`started_at => 'datetime'`, `last_active_at => 'datetime'`, `is_bot => 'boolean'`), relasi `pageViews(): HasMany`.
  7. `PageView`: `public $timestamps = false`, `$casts` (`viewed_at => 'datetime'`), relasi `visit(): BelongsTo`, `product(): BelongsTo`.

### Langkah 1.6: Pembuatan Database Seeder
- [ ] `AdminUserSeeder`: membuat akun admin awal menggunakan email & password dari `.env` atau nilai sementara (wajib diganti sebelum produksi di Phase 7).
- [ ] `SettingSeeder`: mengisi nilai bawaan menggunakan `updateOrCreate`:
  - `reseller_min_qty` = `'20'`
  - `reseller_discount_percent` = `'15'` (nilai placeholder hingga dikonfirmasi mitra)
  - `whatsapp_number` = `'6281234567890'` (placeholder hingga diisi nomor resmi mitra)
  - `visit_retention_days` = `'365'`
  - `visit_timeout_minutes` = `'30'`
- [ ] `CatalogDemoSeeder`: hanya dijalankan saat `app()->environment('local')` (berisi 3–4 kategori dan 6–8 contoh produk rattan bag khas Bali dalam 2 bahasa) untuk memudahkan pengembangan Phase 2–5.
- [ ] Jalankan `php artisan migrate:fresh --seed` dan verifikasi isi tabel di MySQL.

---

## 4. Best Practices Phase 1

1. **Simpan Harga sebagai Integer (Rupiah Utuh):** Jangan memakai `float` atau `double` untuk kolom `price` agar bebas dari galat pembulatan aritmatika. Gunakan `unsignedBigInteger`.
2. **Validasi Stok di Dua Lapis:** Selain validasi form di Filament, gunakan tipe kolom `unsignedInteger` di MySQL agar database secara fisik menolak nilai stok negatif (`< 0`).
3. **Kode Mudah Dijelaskan Saat Sidang (NFR-08):** Hindari *over-engineering* seperti *polymorphic translation table* yang rumit. Trait `HasBilingualAttributes` berjumlah ~20 baris kode yang sangat mudah dipahami dan dipresentasikan.
4. **Zero Orphan Files:** Selalu kaitkan penghapusan `ProductImage` dengan penghapusan file di `storage/app/public`, dan pastikan penghapusan `Product` juga memicu pembersihan file foto terkait (mis. lewat `Product::deleting` yang memanggil `$product->images->each->delete()`).

---

## 5. Checklist Verifikasi & Kriteria Selesai Phase 1

- [ ] `php -v` adalah `8.3.x`, `composer.lock` dan `package-lock.json` terbentuk.
- [ ] `php artisan migrate:fresh --seed` berjalan sukses tanpa error atau warning.
- [ ] Seluruh 7 tabel (`users`, `categories`, `products`, `product_images`, `settings`, `visits`, `page_views`) beserta Foreign Key dan indeksnya terverifikasi di MySQL.
- [ ] Uji cepat via `php artisan tinker`:
  - `Product::first()->translated('name', 'en')` mengembalikan `name_en` (atau `name_id` jika `name_en` null).
  - `Setting::getValue('reseller_min_qty')` mengembalikan `'20'`.
  - Menghapus `Category` yang masih punya `Product` melempar `QueryException` (`restrictOnDelete` bekerja).
- [ ] Symbolic link `public/storage` terhubung ke `storage/app/public`.
