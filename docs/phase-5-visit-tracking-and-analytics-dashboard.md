# Phase 5: Sistem Riwayat Kunjungan (Privacy-First) dan Dashboard Analitik Filament

**Estimasi Jadwal:** Minggu 9 (Akhir) – Minggu 10  
**Status Phase:** `[ ]` Belum Dimulai  
**Prasyarat:** Phase 1, Phase 2, dan Phase 3 selesai.

---

## 1. Tujuan, Ruang Lingkup, & Strategi Mitigasi Jadwal

Phase ini mengimplementasikan pencatatan kunjungan pasif yang **patuh UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi** (tanpa nama, email, telepon, alamat IP mentah, atau lokasi presisi) serta menampilkannya di dashboard admin Filament.

### Strategi Pemisahan Sub-phase (Sesuai Mitigasi Risiko Jadwal PRD Bagian 13)
- **Sub-phase 5A (WAJIB / Core):** Pelacakan per sesi kunjungan (`visits`), middleware `TrackVisit`, heartbeat JS 15 detik (`Page Visibility API` + `navigator.sendBeacon`), rate-limited ping endpoint, penghapusan otomatis data lama (`visits:prune`), widget statistik & grafik dashboard (FR-29), serta tabel read-only `VisitResource` (FR-31).
- **Sub-phase 5B (SEBAIKNYA / Opsional jika Jadwal Mepet):** Pencatatan per halaman & per produk (`page_views` — FR-39) serta widget tabel produk paling sering dilihat (`MostViewedProductsTable` — FR-30). Dikendalikan lewat saklar konfigurasi `config/tracking.php` (`'track_page_views' => env('TRACK_PAGE_VIEWS', true)`).

### Kebutuhan PRD yang Dicakup
- **FR-29:** Dashboard widget kunjungan hari ini, 7 hari terakhir, rata-rata durasi, dan grafik kunjungan per hari.
- **FR-30 & FR-39 (5B):** Tabel produk paling sering dilihat beserta rata-rata lama dilihat; pencatatan `page_views`.
- **FR-31:** Tabel riwayat kunjungan hanya baca (*read-only*) dengan filter tanggal, bahasa, perangkat, serta ekspor CSV opsional.
- **FR-32 s.d. FR-38:** Middleware `TrackVisit`, abaikan `/admin` & bot, ping 15 detik + `sendBeacon`, hitung durasi, timeout 30 menit, throttle + CSRF pada ping, dan scheduled pruning 12 bulan.
- **NFR-05, NFR-06, NFR-07, NFR-09:** Throttle endpoint ping, kepatuhan UU PDP, masa simpan & timeout dapat dikonfigurasi, ping asinkron ringan.

---

## 2. Alur Kerja & Relasi Database Phase 5

```mermaid
sequenceDiagram
    actor P as Pengunjung
    participant MW as Middleware TrackVisit
    participant DB as MySQL (visits & page_views)
    participant JS as visit-tracker.js
    participant Ping as POST /visit/ping (CSRF + Throttle)

    P->>MW: GET /id/produk/tas-rotan-bulat
    MW->>MW: Cek bukan /admin & bukan Bot
    MW->>DB: Buat/perbarui baris visits (visit_token UUID)
    MW->>DB: (5B) Insert page_views (product_id, viewed_at)
    MW-->>P: Render halaman + CSRF meta + visit-tracker.js

    loop Setiap 15 detik (jika tab visible)
        JS->>Ping: fetch POST /visit/ping (X-CSRF-TOKEN)
        Ping->>DB: Update visits.last_active_at & duration_seconds
        Ping->>DB: (5B) Update page_views.duration_seconds
        Ping-->>JS: 204 No Content
    end

    P->>JS: Pindah tab / Tutup halaman (visibilitychange / pagehide)
    JS->>Ping: navigator.sendBeacon('/visit/ping', FormData + _token)
    Ping->>DB: Update final last_active_at & duration_seconds
```

### Tabel yang Terlibat
- `visits`: menyimpan sesi kunjungan anonim (`visit_token` UUID, `started_at`, `last_active_at`, `duration_seconds`, `page_count`, `landing_page`, `locale`, `device_type`, `is_bot`).
- `page_views` *(5B)*: terhubung ke `visits.id` (`cascadeOnDelete`) dan `products.id` (`nullOnDelete`).
- `settings`: membaca `visit_timeout_minutes` (default `30`) dan `visit_retention_days` (default `365`).

---

## 3. Langkah-Langkah Pengerjaan (Step-by-Step)

### Sub-phase 5A: Pelacakan Sesi Kunjungan & Dashboard Wajib

#### Langkah 5.1: Helper Deteksi Bot & Klasifikasi Perangkat (`app/Support/UserAgentParser.php`)
- [ ] Buat class sederhana dengan 2 method statis tanpa library eksternal berat:
  - `isBot(?string $userAgent): bool`: mengembalikan `true` jika `$userAgent` kosong atau mengandung pola bot (`bot`, `crawl`, `spider`, `slurp`, `lighthouse`, `headless`, `curl`, `wget`, `python`, `postman`, `facebookexternalhit`, `whatsapp`, `telegrambot`).
  - `deviceType(?string $userAgent): string`: mengembalikan `'tablet'` (`ipad|tablet`), `'mobile'` (`mobile|android|iphone|ipod`), atau `'desktop'`.
- [ ] **Penting (UU PDP / NFR-06):** String `$userAgent` mentah dan IP address pengunjung **TIDAK PERNAH** disimpan ke database; hanya hasil klasifikasi `'mobile'`/`'tablet'`/`'desktop'` yang disimpan.

#### Langkah 5.2: Middleware `TrackVisit` (`app/Http/Middleware/TrackVisit.php`) (FR-32, FR-33, FR-36)
- [ ] Daftarkan middleware `TrackVisit` hanya pada grup rute publik `/{locale}/...` (setelah `SetLocale`). Rute `/admin`, `/livewire/*`, dan `/visit/ping` tidak memakai middleware ini.
- [ ] Di dalam `handle(Request $request, Closure $next)`:
  1. Jalankan `$response = $next($request);` terlebih dahulu atau cek di awal: hanya proses jika `$request->isMethod('GET')`, bukan request AJAX/Livewire/prefetch (`!$request->expectsJson()`), dan status respons `200` (atau bukan `404`/`500`).
  2. Cek `UserAgentParser::isBot($request->userAgent())`; jika `true`, langsung kembalikan `$response` tanpa mencatat ke database (FR-33).
  3. Baca `visit_timeout_minutes` dari `Setting::getValue('visit_timeout_minutes', 30)`.
  4. Cari `visit_token` di `session('visit_token')` (atau cookie aman `visit_token`). Cari baris `Visit::where('visit_token', $token)->first()`.
  5. Jika belum ada atau `now()->diffInMinutes($visit->last_active_at) > $timeoutMinutes` (FR-36):
     - Generate UUID baru (`Str::uuid()->toString()`).
     - Simpan baris baru `Visit`: `started_at = now()`, `last_active_at = now()`, `duration_seconds = 0`, `page_count = 1`, `landing_page = '/' . ltrim($request->path(), '/')`, `locale = app()->getLocale()`, `device_type = UserAgentParser::deviceType(...)`, `is_bot = false`.
     - Simpan `visit_token` baru ke session (`session(['visit_token' => $newToken])`).
  6. Jika masih aktif:
     - Perbarui `$visit`: `increment('page_count')`, `last_active_at = now()`, `duration_seconds = $visit->started_at->diffInSeconds(now())`.

#### Langkah 5.3: Endpoint Heartbeat `VisitPingController` & Rate Limiting (FR-34, FR-35, FR-37)
- [ ] Definisikan Rate Limiter di `AppServiceProvider::boot()`:
  ```php
  RateLimiter::for('visit-ping', function (Request $request) {
      $key = $request->session()->get('visit_token') ?: $request->ip();
      return Limit::perMinute(10)->by($key);
  });
  ```
- [ ] Tambahkan rute di `routes/web.php`:
  ```php
  Route::post('/visit/ping', [VisitPingController::class, 'store'])
      ->middleware(['web', 'throttle:visit-ping'])
      ->name('visit.ping');
  ```
- [ ] Buat `app/Http/Controllers/VisitPingController.php`:
  - Ambil `$token = $request->session()->get('visit_token')`. Jika tidak ada, kembalikan `response()->noContent()`.
  - Cari `Visit` aktif; pastikan tidak melewati batas timeout 30 menit.
  - Perbarui `last_active_at = now()` dan `duration_seconds = max(0, (int) $visit->started_at->diffInSeconds(now()))`.
  - Kembalikan `response()->noContent()` (`HTTP 204`).

#### Langkah 5.4: Skrip Klien `resources/js/visit-tracker.js` (FR-34, NFR-09)
- [ ] Buat `resources/js/visit-tracker.js` dan muat di `layouts/public.blade.php` (hanya di halaman publik):
  - Ambil CSRF token dari `<meta name="csrf-token" content="{{ csrf_token() }}">`.
  - Jalankan `setInterval(..., 15000)` (tiap 15 detik):
    - Jika `document.visibilityState === 'visible'`, kirim `fetch('/visit/ping', { method: 'POST', headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }, credentials: 'same-origin' })` dengan `.catch(() => {})` agar gagal jaringan tidak memunculkan error di konsol pengguna.
  - Pasang listener `visibilitychange` (saat `document.visibilityState === 'hidden'`) dan `pagehide`:
    - Kirim ping terakhir memakai `navigator.sendBeacon('/visit/ping', formData)` dengan `formData.append('_token', csrfToken)`.

#### Langkah 5.5: Command Pembersihan Data Lama & Scheduler (FR-38, NFR-07)
- [ ] Buat command `app/Console/Commands/PruneOldVisitsCommand.php` (signature `visits:prune`):
  - Baca `visit_retention_days` dari `Setting::getValue('visit_retention_days', 365)`.
  - Hitung batas tanggal `$cutoff = now()->subDays((int) $days)`.
  - Hapus secara bertahap (`Visit::where('started_at', '<', $cutoff)->chunkById(500, ...)` atau batch delete `limit(1000)` loop) agar aman bagi performa database.
  - Catat jumlah baris yang dihapus ke output command & log.
- [ ] Daftarkan jadwal di `routes/console.php`:
  ```php
  Schedule::command('visits:prune')->dailyAt('02:00');
  ```

#### Langkah 5.6: Widget Dashboard & `VisitResource` Read-Only di Filament (FR-29, FR-31)
- [ ] Buat Widget `VisitStatsOverview` (`StatsOverviewWidget`):
  - **Kunjungan Hari Ini:** `Visit::where('is_bot', false)->whereDate('started_at', today())->count()`
  - **Kunjungan 7 Hari Terakhir:** `Visit::where('is_bot', false)->where('started_at', '>=', now()->subDays(6)->startOfDay())->count()`
  - **Rata-rata Durasi Kunjungan (7 Hari):** `Visit::where(...)->avg('duration_seconds')`, diformat menjadi `"Xm Yd"` (mis. `"2m 15d"`), dengan deskripsi: *"Perkiraan ketertarikan pengunjung (bukan bukti transaksi)"* (Risiko PRD Bagian 15).
- [ ] Buat Widget `DailyVisitsChart` (`ChartWidget` tipe `line`):
  - Menampilkan jumlah kunjungan per hari selama 14 hari terakhir (lengkap dengan tanggal yang 0 kunjungan agar grafik tidak bolong).
- [ ] Buat `VisitResource` (Read-Only penuh — `canCreate() => false`, `canEdit() => false`, `canDelete() => false`):
  - Kolom tabel: `started_at` (Waktu Mulai), `duration_seconds` (format `Xm Yd`), `page_count` (Halaman Dilihat), `landing_page` (Halaman Awal), `locale` (Badge `ID`/`EN`), `device_type` (Badge `Desktop`/`Mobile`/`Tablet`).
  - Filter: rentang tanggal (`Filter::make('started_at')`), `SelectFilter::make('locale')`, `SelectFilter::make('device_type')`.
  - *(Opsional sesuai FR-31)*: Tambahkan Header Action / Bulk Action `"Ekspor CSV"` memakai `StreamedResponse` PHP standar (`fputcsv`) tanpa library tambahan.

---

### Sub-phase 5B: Pelacakan Per Halaman & Produk Terpopuler *(Opsional jika Jadwal Cukup)*

- [ ] Buat `config/tracking.php` dengan `'track_page_views' => env('TRACK_PAGE_VIEWS', true)`.
- [ ] Perbarui `TrackVisit`: bila `config('tracking.track_page_views')` bernilai `true`:
  - Deteksi apakah rute memiliki model `Product` (`$product = $request->route('product'); $productId = $product instanceof Product ? $product->id : null;`).
  - Simpan baris baru `PageView` (`visit_id`, `product_id`, `page_url`, `viewed_at = now()`, `duration_seconds = 0`).
  - Simpan `session(['current_page_view_id' => $pageView->id])`.
- [ ] Perbarui `VisitPingController`: bila `current_page_view_id` ada di session dan milik `visit_id` yang sama, perbarui juga `duration_seconds = $pageView->viewed_at->diffInSeconds(now())`.
- [ ] Buat Widget `MostViewedProductsTable` (`TableWidget` di Filament — FR-30):
  - Query `PageView` yang memiliki `product_id` tidak null dalam 30 hari terakhir, `groupBy('product_id')`, hitung `COUNT(*) as total_views` dan `AVG(duration_seconds) as avg_duration`, urutkan `total_views DESC`, tampilkan 10 produk teratas.

---

## 4. Best Practices Phase 5

1. **Kepatuhan Mutlak UU PDP (NFR-06):** Jangan pernah mencatat IP address, user-agent mentah, atau parameter query sensitif ke tabel `visits` / `page_views`. Simpan hanya `path()` URL (tanpa query string berpotensi sensitif).
2. **Transparansi Limitasi Data (PRD Bagian 15):** Cantumkan catatan kecil di Dashboard Filament bahwa durasi kunjungan dipengaruhi oleh pemblokir skrip (*adblocker*) atau tab latar belakang, sehingga berfungsi sebagai indikator minat pengunjung.
3. **Indeks & Query Ringan (NFR-09):** Endpoint `/visit/ping` dipanggil tiap 15 detik oleh setiap pengunjung aktif; pastikan query update hanya menargetkan kolom `visit_token` yang sudah `UNIQUE INDEX` dan mengembalikan `204 No Content` tanpa body JSON.

---

## 5. Checklist Verifikasi & Kriteria Selesai Phase 5

- [ ] Membuka halaman publik membuat tepat 1 baris baru di `visits` dengan `visit_token` UUID; berpindah halaman menambah `page_count` pada baris yang sama.
- [ ] Membiarkan tab terbuka & aktif selama > 15 detik menambah nilai `duration_seconds` di tabel `visits`.
- [ ] Menutup tab atau berpindah tab memicu `navigator.sendBeacon` ke `/visit/ping`.
- [ ] Mengakses `/admin` dan mengirim request dengan User-Agent `Googlebot/2.1` atau `curl` **tidak** menambah baris di `visits`.
- [ ] Mengirim request ke `/visit/ping` tanpa token CSRF ditolak (`HTTP 419`), dan spam ping > 10 kali/menit ditolak (`HTTP 429`).
- [ ] Menjalankan `php artisan visits:prune` menghapus data kunjungan yang lebih tua dari `visit_retention_days`.
- [ ] Dashboard Filament menampilkan widget kunjungan hari ini, 7 hari terakhir, rata-rata durasi, grafik harian, dan tabel `VisitResource` read-only dengan filter tanggal/bahasa/perangkat.
- [ ] *(Jika Sub-phase 5B aktif)* Membuka detail produk mencatat `page_views.product_id` dan widget `MostViewedProductsTable` menampilkan peringkat produk terpopuler.
