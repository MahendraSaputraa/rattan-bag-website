# PRD: Website Katalog Rattan Bag Bali (Laravel dan Filament)

**Mitra:** Bali Beli Handycraft\
**Pemilik proyek:** Rahayu Wulandari (2301020022)\
**Versi dokumen:** 1.0 (draf)\
**Metode:** Waterfall, 16 minggu\
**Sumber:** Brief Pembangunan Website Katalog Rattan Bag Bali (Versi Laravel dan Filament)

## 1. Ringkasan Produk

Website katalog digital untuk produk rattan bag khas Bali milik Bali Beli Handycraft, UMKM kerajinan rotan di Bali. Website memusatkan informasi produk (harga, stok, foto, cerita budaya), tersedia dalam dua bahasa (Indonesia dan Inggris), dan melayani dua segmen: wisatawan serta calon mitra bisnis atau reseller. Pemesanan dilakukan lewat tombol WhatsApp di luar sistem. Admin mengelola seluruh konten melalui panel Filament, termasuk memantau riwayat kunjungan.

### Perubahan dari rencana awal

- Teknologi: PHP native menjadi Laravel (situs) dan Filament (panel admin).
- Dua bahasa: Indonesia dan Inggris.
- Riwayat kunjungan: pencatatan durasi dan aktivitas pengunjung.
- Dari revisi dosen: halaman Kemitraan Reseller dengan harga berbeda untuk pesanan di atas 20 unit, dan prosedur pembaruan stok manual.

## 2. Tujuan dan Metrik Keberhasilan

### Tujuan

1. Memusatkan informasi produk (harga, stok, foto, deskripsi, narasi budaya) dalam satu katalog online.
2. Memudahkan pengunjung menghubungi pemilik lewat WhatsApp dengan pesan pembuka otomatis.
3. Memberi kejelasan harga reseller melalui aturan dan kalkulator estimasi.
4. Memberi pemilik data kunjungan untuk memahami minat pengunjung.
5. Memungkinkan pemilik (literasi teknologi dasar) mengelola konten tanpa bantuan developer.

### Metrik keberhasilan

| Metrik | Target |
| --- | --- |
| Skor System Usability Scale | minimal 68 (10 responden: 1 owner, 9 pengunjung) |
| Skenario pengujian | seluruhnya lulus |
| Tugas uji penerimaan mitra | 10 tugas dijalankan pemilik tanpa bantuan, surat pernyataan ditandatangani |
| Kelengkapan konten dua bahasa | seluruh produk tampil lengkap dalam ID dan EN |
| Riwayat kunjungan | tercatat dan tampil di dashboard tanpa data pribadi langsung |

## 3. Ruang Lingkup

### Dalam lingkup

- Situs publik: Beranda, Tentang Kami (termasuk Kemitraan Reseller), Produk, Detail Produk, Kontak, Kebijakan Privasi, pemberitahuan cookie.
- Panel admin Filament: produk, kategori, foto, stok, pengaturan reseller, dashboard dan riwayat kunjungan.
- Dua bahasa untuk situs publik (panel admin tetap berbahasa Indonesia).
- Tombol WhatsApp (tautan wa.me) dengan pesan pembuka sesuai bahasa.
- Kalkulator estimasi harga reseller.
- Pencatatan riwayat kunjungan dan penghapusan data lama otomatis.

### Di luar lingkup

- Keranjang belanja, pembayaran online (payment gateway), formulir pesan, dan pengiriman email.
- Pencatatan pesanan di sistem (stok tidak berkurang otomatis).
- Akun pengunjung, login pengunjung, dan peran lain selain admin dan pengunjung.
- Pelacakan data pribadi (nama, email, telepon, IP mentah, lokasi tepat).
- Panel admin berbahasa Inggris.

## 4. Persona dan Peran

| Peran | Deskripsi | Kebutuhan utama |
| --- | --- | --- |
| Admin | Pemilik atau pengelola usaha. Satu-satunya yang login (panel Filament, alamat /admin). Literasi teknologi dasar. | Panel sederhana berbahasa Indonesia; kelola produk, kategori, foto, harga, stok, konten dua bahasa, diskon reseller; lihat statistik kunjungan. |
| Pengunjung wisatawan | Lokal dan mancanegara, tanpa akun. | Tampilan menarik, cerita budaya, harga dan ketersediaan jelas, bahasa pilihan. |
| Pengunjung calon mitra atau reseller | Tanpa akun. | Kejelasan harga reseller, stok, syarat, dan jalur pemesanan. |

## 5. Alur Pengguna Utama

### 5.1 Alur pengunjung

1. Membuka website (bahasa bawaan Indonesia; dapat diganti ke Inggris lewat saklar ID dan EN di header).
2. Melihat Beranda, lalu masuk ke halaman Produk untuk mencari atau menyaring berdasarkan kategori.
3. Membuka Detail Produk: galeri foto, harga, status stok, deskripsi, narasi budaya sesuai bahasa terpilih.
4. Menekan tombol WhatsApp; sistem membuka percakapan ke nomor pemilik via wa.me dengan pesan pembuka berisi nama produk dalam bahasa terpilih.
5. Pemesanan, konfirmasi, dan pembayaran terjadi di WhatsApp (di luar sistem).
6. Selama menjelajah, sistem mencatat kunjungan secara pasif.

### 5.2 Alur admin

1. Login ke panel Filament.
2. Mengelola produk dan kategori (unggah foto; isi nama, deskripsi, narasi budaya dalam dua bahasa).
3. Mengatur batas jumlah dan persentase diskon reseller di halaman Pengaturan.
4. Memantau statistik dan riwayat kunjungan di dashboard.
5. Perubahan langsung tampil di website.

### 5.3 Prosedur pesanan dan stok manual

1. Pembeli memesan lewat WhatsApp; pemilik mengecek stok fisik dan mengonfirmasi.
2. Bila stok cukup dan disepakati, harga dan pembayaran diselesaikan di WhatsApp.
3. Pada hari yang sama, admin mengurangi stok produk terkait di panel.
4. Sistem menyimpan stok dan waktu pembaruan; stok nol otomatis tampil sebagai Habis.
5. Pesanan batal atau dikembalikan: admin menambah kembali stok.
6. Rekonsiliasi berkala (usulan seminggu sekali): cocokkan stok fisik dengan stok di website.
7. Halaman detail memuat catatan bahwa stok dapat berubah dan ketersediaan dikonfirmasi via WhatsApp.

## 6. User Stories

### Pengunjung

- Sebagai pengunjung, saya ingin mengganti bahasa ke Inggris agar dapat memahami produk dan ceritanya.
- Sebagai pengunjung, saya ingin mencari produk berdasarkan nama dan menyaring berdasarkan kategori agar cepat menemukan tas yang saya mau.
- Sebagai pengunjung, saya ingin melihat galeri foto, harga, dan status stok agar dapat memutuskan membeli.
- Sebagai pengunjung, saya ingin menekan satu tombol untuk chat WhatsApp dengan pesan yang sudah berisi nama produk agar pemesanan cepat.
- Sebagai calon reseller, saya ingin memahami syarat, alur, dan aturan harga reseller serta menghitung estimasi agar dapat merencanakan pesanan.
- Sebagai pengunjung, saya ingin tahu data apa yang dicatat melalui pemberitahuan cookie dan Kebijakan Privasi.

### Admin

- Sebagai admin, saya ingin menambah, mengubah, dan menghapus produk beserta foto dan teks dua bahasa agar katalog selalu terbarui.
- Sebagai admin, saya ingin mengubah stok dengan cepat setelah pesanan agar informasi stok akurat.
- Sebagai admin, saya ingin mengatur batas jumlah dan persentase diskon reseller tanpa mengubah kode.
- Sebagai admin, saya ingin melihat jumlah kunjungan, rata-rata durasi, dan produk paling sering dilihat agar tahu produk yang diminati.

## 7. Kebutuhan Fungsional

### 7.1 Situs publik

| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| FR-01 | Header berisi logo, menu (Beranda, Tentang Kami, Produk, Kontak), saklar ID dan EN, dan tombol Hubungi Kami. | Wajib |
| FR-02 | Footer berisi identitas usaha, tautan, dan kontak. | Wajib |
| FR-03 | Beranda menampilkan banner dan enam produk terbaru. | Wajib |
| FR-04 | Halaman Produk menyediakan pencarian berdasarkan nama, penyaringan kategori, dan kartu produk. | Wajib |
| FR-05 | Detail Produk menampilkan galeri foto, harga, status stok, deskripsi, narasi budaya, catatan ketersediaan, dan tombol WhatsApp. | Wajib |
| FR-06 | Stok bernilai nol otomatis ditampilkan sebagai Habis. | Wajib |
| FR-07 | Tombol WhatsApp membuka wa.me ke nomor pemilik dengan pesan pembuka (nama produk) sesuai bahasa terpilih. | Wajib |
| FR-08 | Halaman Tentang Kami memuat cerita usaha, dua nilai utama, dan bagian Kemitraan Reseller. | Wajib |
| FR-09 | Halaman Kontak memuat informasi kontak dan tombol Chat via WhatsApp. | Wajib |
| FR-10 | Halaman Kebijakan Privasi dan pemberitahuan cookie dalam dua bahasa. | Wajib |

### 7.2 Kemitraan Reseller dan kalkulator

| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| FR-11 | Bagian Kemitraan Reseller memuat penjelasan program, syarat, alur pemesanan, aturan harga, kalkulator estimasi, dan tombol WhatsApp kemitraan. | Wajib |
| FR-12 | Kalkulator: jumlah sampai batas (bawaan 20) memakai harga normal; jumlah di atas batas (mulai 21) memakai harga reseller. | Wajib |
| FR-13 | Rumus: total = harga × jumlah; untuk jumlah di atas batas, total = harga × jumlah × (1 − diskon/100). | Wajib |
| FR-14 | Hasil ditampilkan sebagai estimasi dengan keterangan bahwa harga final disepakati di WhatsApp. | Wajib |
| FR-15 | Validasi masukan kalkulator (angka bulat positif; tolak nol, negatif, dan non-angka). | Wajib |
| FR-16 | Batas jumlah dan persentase diskon dibaca dari pengaturan, bukan ditulis langsung di kode. | Wajib |

### 7.3 Dua bahasa

| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| FR-17 | Teks antarmuka memakai berkas bahasa Laravel (lang/id dan lang/en) dan fungsi terjemahan. | Wajib |
| FR-18 | Middleware SetLocale menentukan bahasa: awalan alamat /id dan /en, bawaan Indonesia, pilihan disimpan di session. | Wajib |
| FR-19 | Nama, deskripsi, dan narasi budaya produk (serta nama kategori) tersedia dalam dua bahasa. | Wajib |
| FR-20 | Bila versi Inggris kosong, tampilkan versi Indonesia (fallback). | Wajib |
| FR-21 | Halaman Tentang Kami, Kemitraan Reseller, dan Kebijakan Privasi tersedia dalam dua bahasa. | Wajib |
| FR-22 | Panel admin tetap berbahasa Indonesia. | Wajib |

### 7.4 Panel admin (Filament)

| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| FR-23 | Login panel di /admin; hanya akun admin yang boleh mengakses. | Wajib |
| FR-24 | ProductResource: tambah, ubah, hapus produk (nama, deskripsi, narasi budaya dua bahasa, kategori, harga, stok, foto). | Wajib |
| FR-25 | CategoryResource: kelola kategori dengan nama dua bahasa. | Wajib |
| FR-26 | Unggah foto dengan validasi JPG, JPEG, PNG, maksimal 2 MB; galeri beberapa foto bila diputuskan (tabel product\_images dengan urutan). | Wajib |
| FR-27 | Pembaruan stok menyimpan nilai baru dan waktu pembaruan; stok tidak boleh negatif. | Wajib |
| FR-28 | Halaman Pengaturan Reseller: ubah batas jumlah dan persentase diskon. | Wajib |
| FR-29 | Dashboard: widget kunjungan hari ini, 7 hari terakhir, dan rata-rata durasi; grafik kunjungan per hari. | Wajib |
| FR-30 | Tabel produk paling sering dilihat beserta rata-rata lama dilihat. | Sebaiknya (tunda bila jadwal mepet) |
| FR-31 | Tabel riwayat kunjungan hanya baca dengan filter tanggal, bahasa, dan perangkat; ekspor CSV bila diperlukan. | Wajib (CSV opsional) |

### 7.5 Riwayat kunjungan

| ID | Kebutuhan | Prioritas |
| --- | --- | --- |
| FR-32 | Middleware TrackVisit pada rute publik membuat kunjungan baru bila belum ada kode (UUID di session atau cookie) dan mencatat setiap halaman dibuka. | Wajib |
| FR-33 | Rute admin dan permintaan bot tidak dicatat. | Wajib |
| FR-34 | Skrip JavaScript mengirim ping tiap 15 detik hanya saat tab aktif (Page Visibility API); ping terakhir saat halaman ditutup lewat navigator.sendBeacon. | Wajib |
| FR-35 | Server memperbarui waktu terakhir aktif; durasi = waktu terakhir aktif dikurangi waktu mulai. | Wajib |
| FR-36 | Kunjungan dianggap berakhir setelah 30 menit tanpa ping (nilai dapat dikonfigurasi). | Wajib |
| FR-37 | Endpoint ping dibatasi laju (throttle) dan dilindungi token CSRF. | Wajib |
| FR-38 | Perintah terjadwal menghapus data kunjungan lama (usulan 12 bulan). | Wajib |
| FR-39 | Pencatatan per halaman (page\_views) dan per produk. | Sebaiknya (tunda bila jadwal mepet; cukup per kunjungan) |

**Data yang dicatat.** Per kunjungan: kode acak, waktu mulai, waktu terakhir aktif, durasi (detik), jumlah halaman, halaman awal, bahasa, jenis perangkat (dari user agent), penanda bot. Per halaman: id kunjungan, alamat halaman, id produk (bila ada), waktu dibuka, lama di halaman.

**Tidak dicatat:** nama, email, nomor telepon, alamat IP mentah, lokasi tepat.

## 8. Aturan Bisnis

1. Hanya ada dua peran: admin (login) dan pengunjung (tanpa akun).
2. Tidak ada pencatatan pesanan; stok diperbarui manual oleh admin pada hari yang sama dengan pesanan.
3. Stok nol tampil sebagai Habis.
4. Pesanan sampai 20 unit memakai harga normal; mulai 21 unit memakai harga reseller (harga normal dikurangi diskon \[X\] persen yang ditetapkan pemilik).
5. Hasil kalkulator hanyalah estimasi; harga final disepakati di WhatsApp.
6. Durasi kunjungan adalah perkiraan dan menunjukkan ketertarikan, bukan bukti penjualan.

## 9. Kebutuhan Nonfungsional

| ID | Kategori | Kebutuhan |
| --- | --- | --- |
| NFR-01 | Usability | Panel admin sederhana, berbahasa Indonesia, dapat dipakai pemilik tanpa bantuan; skor SUS minimal 68. |
| NFR-02 | Tampilan | Tema putih dan cokelat rotan; satu layout utama untuk semua halaman publik. |
| NFR-03 | Responsif | Berfungsi baik di laptop dan ponsel; diuji pada dua perangkat dan dua browser. |
| NFR-04 | Keamanan | Eloquent atau query builder (tanpa SQL dari masukan mentah); keluaran Blade ter-escape (hindari HTML mentah dari masukan pengguna); kata sandi ter-hash; CSRF; validasi masukan; hanya admin mengakses panel. |
| NFR-05 | Produksi | Mode debug mati; rahasia di berkas .env di luar repositori; throttle pada endpoint ping. |
| NFR-06 | Privasi | Sesuai UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi; tidak menyimpan data pribadi langsung; pemberitahuan cookie dan Kebijakan Privasi dua bahasa. |
| NFR-07 | Konfigurabilitas | Batas reseller, persentase diskon, dan masa simpan data kunjungan dapat diubah tanpa mengubah kode. |
| NFR-08 | Pemeliharaan | Versi Laravel, Filament, dan PHP dikunci sejak awal; kode dapat dipahami dan dijelaskan oleh Rahayu. |
| NFR-09 | Performa | Halaman publik dimuat cepat; pelacakan tidak mengganggu pengalaman (ping ringan dan asinkron). |

## 10. Arsitektur dan Teknologi

- **Kerangka situs:** Laravel dengan MySQL.
- **Panel admin:** Filament (resource produk dan kategori, halaman pengaturan reseller, widget statistik).
- **Interaksi:** Livewire (dibawa Filament), contohnya kalkulator estimasi.
- **Tampilan publik:** Blade dan Tailwind CSS; JavaScript secukupnya (galeri, menu ponsel, ping kunjungan).
- **Penyimpanan foto:** storage Laravel dengan tautan storage.
- **Alat:** Laragon atau XAMPP, Composer, Node.js, Git, Visual Studio Code.
- **Versi:** Brief mencatat Filament 5 dan Laravel 13 sudah tersedia. Pilih satu kombinasi Laravel, Filament, dan PHP yang saling kompatibel berdasarkan dokumentasi resmi, lalu kunci versinya.

### Struktur yang diusulkan

- **Model:** Product, Category, ProductImage (bila galeri), Setting, Visit, PageView, User (admin).
- **Filament:** ProductResource, CategoryResource, halaman Pengaturan Reseller, widget statistik kunjungan.
- **Controller publik:** beranda, tentang, produk, detail produk, kontak, endpoint ping.
- **Middleware:** SetLocale dan TrackVisit.

### Hosting

Laravel dan Filament membutuhkan versi PHP dan ekstensi tertentu, Composer, dan root web yang menunjuk ke folder public. Banyak hosting murah tidak mendukungnya. Hosting dan domain harus dipastikan sebelum implementasi. Bila belum ada hosting, uji coba mitra dapat dilakukan secara lokal, tetapi tahap penerapan sebaiknya memakai hosting.

## 11. Model Data

Catatan: nama tabel memakai bahasa Inggris sesuai konvensi Laravel; catat pemetaan ke istilah Indonesia di ERD.

| Tabel | Kolom utama |
| --- | --- |
| users | id, nama, email atau username, kata sandi ter-hash |
| categories | id, nama (ID dan EN) |
| products | id, category\_id, nama, deskripsi, narasi budaya (ID dan EN), harga, stok, foto, updated\_at |
| product\_images (opsional) | id, product\_id, berkas, urutan |
| settings | nama pengaturan, nilai (batas reseller 20, persentase diskon) |
| visits | id, kode acak (UUID), waktu mulai, waktu terakhir aktif, durasi detik, jumlah halaman, halaman awal, bahasa, perangkat, penanda bot |
| page\_views | id, visit\_id, alamat halaman, product\_id (bila ada), waktu dibuka, lama di halaman |

**Relasi:** satu kategori memiliki banyak produk; satu produk memiliki banyak foto; satu kunjungan memiliki banyak page view.

## 12. Pengujian

| No | Jenis | Jumlah usulan |
| --- | --- | --- |
| 1 | Black-box fungsional | 40 skenario |
| 2 | Keamanan dasar | 8 skenario |
| 3 | Logika harga reseller dan stok (jumlah 19, 20, 21, masukan tidak valid, kurangi dan tambah stok) | 10 skenario |
| 4 | Responsif dan kompatibilitas | 4 kombinasi (2 perangkat × 2 browser) |
| 5 | Usability (SUS) | 10 responden, skor minimal 68 |
| 6 | Uji penerimaan mitra | 10 tugas, surat pernyataan bertanda tangan |

**Tambahan karena fitur baru:**

- Riwayat kunjungan: kunjungan tercatat, durasi bertambah, rute admin dan bot tidak tercatat, data lama terhapus.
- Dua bahasa: saklar mengganti teks, fallback saat versi Inggris kosong.

Jumlah skenario di proposal perlu ditulis ulang bila bertambah. Mutu terjemahan diperiksa oleh penutur atau ahli bahasa Inggris sebelum pengujian.

## 13. Jadwal (16 Minggu, Waterfall)

| Minggu | Kegiatan |
| --- | --- |
| 1 sampai 3 | Analisis kebutuhan: wawancara pemilik, pengrajin, pembeli, dan calon mitra |
| 4 sampai 5 | Perancangan: UML, ERD, wireframe, mockup, desain dua bahasa dan riwayat kunjungan |
| 6 sampai 10 | Implementasi dan uji unit. Urutan: penyiapan proyek dan basis data; panel Filament (kategori, produk, pengaturan); halaman publik; dua bahasa; kalkulator reseller; riwayat kunjungan dan dashboard |
| 11 sampai 13 | Pengujian sistem dan usability |
| 14 | Penerapan dan uji coba mitra |
| 15 | Pemeliharaan terbatas dan serah terima |
| 16 | Laporan dan persiapan sidang |

**Risiko jadwal:** Laravel dan Filament membutuhkan waktu belajar, dan riwayat kunjungan menambah pekerjaan. Implementasi tidak boleh melewati lima minggu. Bila mepet, tunda pencatatan per halaman (FR-30 dan FR-39) dan cukup catat per kunjungan.

## 14. Pembagian Peran Pengerjaan (Usulan)

- **Rahayu (pemilik proyek):** wawancara dan validasi dengan mitra, desain UML dan ERD, keputusan fitur, pengujian, dokumentasi, laporan, dan artikel.
- **Teman (developer pendamping):** membantu penyiapan Laravel dan Filament, implementasi, review kode, dan perbaikan bug.

Rahayu harus memahami dan dapat menjelaskan seluruh kode karena akan diuji; teman berperan sebagai pendamping, bukan pengganti.

## 15. Risiko dan Mitigasi

| Risiko | Dampak | Mitigasi |
| --- | --- | --- |
| Perubahan ke Laravel dan Filament belum disetujui dosen (proposal disetujui dengan PHP native) | Proposal dan kode bertentangan | Konsultasi ke dosen pembimbing sebelum implementasi; perbarui proposal (bagian 17) |
| Kurva belajar Laravel dan Filament | Jadwal implementasi melebihi 5 minggu | Batasi implementasi 5 minggu; tunda fitur per halaman |
| Hosting tidak mendukung Laravel | Penerapan terhambat | Pastikan hosting dan domain sebelum implementasi; cadangan uji coba lokal |
| Stok tidak sinkron dengan stok fisik | Informasi stok menyesatkan | Prosedur pembaruan manual di hari yang sama, rekonsiliasi mingguan, catatan stok dapat berubah |
| Data kunjungan kurang akurat (pemblokir skrip, tab latar, kunjungan satu halaman) | Salah tafsir | Cantumkan batasan di dashboard dan laporan; durasi sebagai perkiraan |
| Isu privasi data kunjungan | Pelanggaran UU PDP | Tanpa data pribadi langsung, pemberitahuan cookie, kebijakan privasi, penghapusan otomatis |
| Mutu terjemahan | Kesan kurang profesional | Pemeriksaan oleh penutur atau ahli bahasa Inggris |
| Rahayu kurang memahami kode | Gagal saat pengujian dan sidang | Teman berperan pendamping; review kode bersama |

## 16. Keputusan yang Masih Terbuka

| No | Keputusan | Opsi |
| --- | --- | --- |
| 1 | Versi Laravel, Filament, PHP yang dikunci dan dukungan hosting | Sesuai dokumentasi resmi |
| 2 | Terjemahan konten produk | Kolom terpisah (nama\_id, nama\_en; paling sederhana) atau Spatie Translatable dengan plugin Filament |
| 3 | Galeri foto | Satu foto atau beberapa foto per produk |
| 4 | Riwayat kunjungan | Per kunjungan saja, atau juga per halaman dan per produk |
| 5 | Lama simpan data kunjungan dan bentuk pemberitahuan cookie | Usulan 12 bulan |
| 6 | Rincian diskon reseller dari pemilik | Persentase diskon; berlaku untuk seluruh unit atau hanya unit di atas 20; per produk atau total pesanan |
| 7 | Porsi kerja teman dan cara menyebutkannya di laporan | Dibahas dengan pembimbing |

## 17. Dampak ke Proposal (Harus Diperbarui)

1. Ruang lingkup 1.5: ganti PHP native menjadi Laravel dan Filament; tambahkan riwayat kunjungan.
2. Subbab 2.1.8: tulis ulang menjadi Laravel dan Filament beserta alasan dan konsekuensinya.
3. Subbab keamanan dasar: sesuaikan dengan bagian keamanan.
4. Tabel teknologi: tambahkan Laravel, Filament, Livewire, Tailwind.
5. Subbab 2.3.1, 2.4, rencana desain, sumber daya: ganti kata PHP native.
6. Kebutuhan fungsional dan nonfungsional, tabel fitur, hak akses: tambahkan riwayat kunjungan dan privasi.
7. Basis data dan ERD: tambahkan visits, page\_views, settings.
8. Rencana pengujian, indikator, dan jadwal: sesuaikan jumlah dan pembagian minggu.
9. Slide dan naskah sempro: siapkan jawaban atas pertanyaan "mengapa Laravel dan Filament, padahal proposal PHP native".

## 18. Definisi Selesai

1. Seluruh skenario pengujian lulus.
2. Skor usability minimal 68 dari 10 responden.
3. Admin dapat mengelola produk, kategori, stok, dan diskon reseller tanpa bantuan.
4. Informasi produk tampil lengkap dalam dua bahasa.
5. Riwayat kunjungan tercatat dan tampil di dashboard tanpa menyimpan data pribadi langsung.
6. Pemilik menyatakan menerima sistem lewat uji coba langsung dan surat pernyataan bertanda tangan.
7. Tautan website aktif, panduan penggunaan diserahkan, dan tidak ada kata sandi atau data contoh yang tersisa.
