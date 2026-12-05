# Buku Panduan Pengguna Panel Admin & SOP Stok Manual

**Mitra:** Bali Beli Handycraft  
**Alamat Panel Admin:** `https://domain-anda.com/admin` *(atau `http://localhost:8000/admin` saat uji coba lokal)*  
**Bahasa Panel:** Bahasa Indonesia

---

## 1. Masuk (Login) & Keluar (Logout) Panel Admin
1. Buka alamat `/admin` di browser (Chrome/Safari/Edge).
2. Masukkan **Email** dan **Kata Sandi** akun admin pemilik toko.
3. Klik **Masuk**. Jika ingin keluar setelah selesai mengelola katalog, klik ikon profil di pojok kanan atas lalu pilih **Keluar**.

---

## 2. Mengelola Kategori Produk (`Katalog Toko -> Kategori`)
1. Klik menu **Kategori** di bilah kiri.
2. Untuk menambah baru, klik **Tambah Kategori**.
3. Isi **Nama Kategori (Indonesia)** (wajib). **Alamat URL (Slug)** terisi otomatis.
4. Isi **Nama Kategori (Inggris)** (opsional; jika dikosongkan, halaman Inggris otomatis memakai nama Indonesia).
5. Klik **Buat** untuk menyimpan.
   - *Catatan:* Kategori yang masih memiliki produk tidak dapat dihapus untuk mencegah produk kehilangan kategori.

---

## 3. Mengelola Produk & Galeri Foto (`Katalog Toko -> Produk`)
1. Klik menu **Produk**, lalu klik **Tambah Produk** (atau **Ubah** pada baris produk).
2. Isi 4 tab secara berurutan:
   - **Tab 1 — Informasi Utama & Stok:** Pilih Kategori, isi Harga Normal dalam Rupiah (angka saja tanpa titik), isi Stok Tersedia (`0` bila habis), dan aktifkan tombol tampil di katalog publik.
   - **Tab 2 — Bahasa Indonesia (Wajib):** Isi Nama Produk, Deskripsi, dan Narasi Budaya / Cerita Produk.
   - **Tab 3 — Bahasa Inggris (Opsional):** Isi terjemahan Bahasa Inggris bila tersedia. Jika dikosongkan, website tetap aman menampilkan versi Bahasa Indonesia.
   - **Tab 4 — Galeri Foto:** Klik **Tambah Foto Produk** untuk mengunggah foto format **JPG / JPEG / PNG maksimal 2 MB**. Foto paling atas otomatis menjadi foto utama di halaman katalog; seret urutan foto untuk mengubah foto utama.

---

## 4. SOP Pembaruan Stok Manual (Wajib Dijalankan Rutin)
Karena pemesanan dan pembayaran dilakukan di WhatsApp di luar sistem:
1. **Saat Pesanan Masuk via WhatsApp:** Cek ketersediaan stok fisik di workshop sebelum mengonfirmasi pembayaran kepada pembeli.
2. **Pada Hari yang Sama Setelah Deal/Bayar:**
   - Buka menu **Produk** di `/admin`.
   - Klik tombol kuning **Perbarui Stok** di sebelah kanan produk terkait.
   - Masukkan jumlah stok terbaru (minimal `0`) lalu klik **Kirim**.
   - Jika stok diisi `0`, website publik otomatis menampilkan label **Habis**.
3. **Jika Pesanan Dibatalkan / Dikembalikan:** Tambahkan kembali jumlah stok melalui tombol **Perbarui Stok**.
4. **Rekonsiliasi Mingguan (Setiap 1 Minggu Sekali):** Cocokkan stok fisik di rak penyimpanan dengan angka stok pada daftar Produk di `/admin`.

---

## 5. Mengatur Diskon Reseller & Nomor WhatsApp (`Pengaturan -> Pengaturan Reseller & Toko`)
1. Buka menu **Pengaturan Reseller & Toko**.
2. Ubah nilai sesuai kebijakan toko:
   - **Batas Minimum Harga Normal (Unit):** Bawaan `20` (mulai `21` unit ke atas mendapat harga reseller).
   - **Persentase Diskon Reseller (%):** Masukkan angka diskon (mis. `15`).
   - **Nomor WhatsApp Pemilik:** Format `628...` tanpa spasi atau tanda `+` (contoh: `6281238409120`).
   - **Masa Simpan Riwayat Kunjungan (Hari):** Bawaan `365` hari (12 bulan).
3. Klik **Simpan Pengaturan**. Perubahan langsung berlaku di website publik dan kalkulator estimasi reseller.

---

## 6. Membaca Dashboard & Riwayat Kunjungan (`Analitik Kunjungan`)
- **Dashboard (`/admin`):** Menampilkan Kunjungan Hari Ini, Total 7 Hari Terakhir, Rata-rata Durasi Kunjungan, Grafik Tren 14 Hari, dan Tabel Produk Paling Sering Dilihat.
  - *Catatan penting:* Durasi adalah perkiraan ketertarikan pengunjung (dipengaruhi oleh tab latar atau pemblokir skrip) dan bukan bukti penjualan.
- **Riwayat Kunjungan (`/admin/visits`):** Tabel hanya-baca (*read-only*) tanpa data pribadi pengunjung (tanpa nama, email, telepon, atau alamat IP). Gunakan **Filter** berdasarkan Rentang Tanggal, Bahasa (`ID`/`EN`), atau Perangkat (`Desktop`/`Mobile`/`Tablet`), atau klik **Ekspor CSV** di pojok kanan atas untuk mengunduh laporan.
