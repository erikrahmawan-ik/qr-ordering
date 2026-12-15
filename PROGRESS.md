# Progres QR Table Ordering

## Status tahap

| Tahap | Status |
|---|---|
| 1. Analisis kebutuhan | Analisis awal telah ditinjau. Keputusan outlet pada daftar ISS masih terbuka. |
| 2. Perancangan sistem | Arsitektur awal, rute, dan hak akses telah dipetakan. |
| 3. Inisialisasi proyek | Halaman awal dan konfigurasi dasar lolos pengujian lokal. |
| 4. Desain database | Skema dan data dummy telah diuji. PHP berhasil membaca database lokal melalui MySQLi. Selesai diuji di lingkungan lokal. |
| 5. Fondasi frontend | HTML dan CSS mobile-first katalog telah diuji di Laragon. |
| 6. Identifikasi meja | Pembacaan URL, validasi meja, session, dan indikator katalog telah diuji. Pembuatan QR menjadi langkah berikutnya. |
| 7–15. Pengelolaan menu hingga deployment | Belum dimulai. |

## Keputusan teknis

- Aplikasi mandiri dengan PHP Native dan MySQL. Opaper menjadi referensi fungsional.
- Laragon digunakan untuk pengembangan lokal. Shared hosting menjadi target demonstrasi.
- Folder `public/` menjadi document root. Konfigurasi aplikasi berada di `config/`.
- Rute direncanakan melalui satu titik masuk PHP dengan parameter query.
- Alamat publik untuk QR akan ditentukan melalui konfigurasi lingkungan.
- Takeaway boleh tanpa meja. Bayar di kasir diperbolehkan, dan pesanan baru dapat diproses setelah pembayaran lunas.
- Nama pemesan wajib. Email bersifat opsional dan menggantikan nomor WhatsApp dalam rancangan checkout.

- Admin mengatur penerimaan pesanan secara manual melalui status `outlet.is_menerima_pesanan`. Status awal adalah tutup. Rancangan ini menggantikan pengaturan buka-tutup otomatis di PRD dan SRS.
- Saat outlet tutup, katalog tetap dapat dilihat. PHP akan memeriksa status outlet pada saat checkout dikirim. Pesanan yang sudah masuk tetap dapat ditangani kasir.

- QR meja tidak valid menampilkan peringatan untuk memindai ulang. Meja sah yang sudah ada pada session tetap dipertahankan.

## File pada langkah ini

- `public/index.php` menampilkan katalog contoh dan mengatur konteks Dine-in dari URL QR yang divalidasi ke MySQL.
- `config/app.php` mengembalikan pengaturan dasar aplikasi.
- `PROGRESS.md` mencatat kemajuan dan hasil pengujian.
- Konfigurasi Apache Laragon `qr-ordering.test.conf` diarahkan ke folder publik proyek.
- `database/01_katalog_dan_meja.sql` membuat tabel outlet, meja, kategori, dan menu. Tabel outlet menyimpan status penerimaan pesanan.

- `database/02_opsi_menu.sql` membuat tabel grup opsi dan pilihan opsi.

- `database/03_pesanan.sql` membuat tabel pesanan, item pesanan, dan pilihan item pesanan.

- `database/04_staf_dan_pembayaran.sql` membuat tabel akun staf dan pembayaran kasir.

- `database/05_pembatalan.sql` membuat tabel catatan pembatalan.

- `database/data_dummy_lokal.sql` memuat data contoh untuk satu outlet, meja, kategori, menu, dan pilihan opsi.

- `config/database.php` membuat koneksi MySQLi dengan gaya prosedural melalui `mysqli_connect()`.
- `config/database.example.php` menyediakan template pengaturan database.
- `config/database.local.php` menyimpan pengaturan lingkungan lokal dan dikecualikan dari Git melalui `.gitignore`.

- `public/assets/css/katalog.css` mengatur tampilan mobile-first untuk header, navigasi kategori, dan kartu menu.

## Kendala dan pengujian

- Virtual host awal mengarah ke folder proyek. Akses web diarahkan ke `public/`.
- Pemuatan ulang langsung dari Apache gagal karena Apache dijalankan oleh Laragon. Konfigurasi berhasil dimuat ulang melalui Laragon.
- Sintaks `public/index.php`, `config/app.php`, dan konfigurasi Apache lulus pemeriksaan.
- `http://qr-ordering.test/` mengembalikan HTTP 200 dengan nama outlet dan pesan halaman awal.
- Akses ke konfigurasi dan dokumen dari domain proyek mengembalikan HTTP 404. Akses konfigurasi melalui jalur bawaan Laragon mengembalikan HTTP 403.

- Skema bagian pertama berhasil diimpor ke database lokal `qr_ordering` pada MySQL 8.0.30.
- Nomor meja yang sama di dua outlet diterima. Duplikat dalam satu outlet dan nomor 0 ditolak.
- Menu tanpa foto tersimpan dengan status aktif dan tersedia secara bawaan. Status habis dapat diubah tanpa menonaktifkan menu.
- Kategori yang tidak ada dan harga negatif ditolak. Seluruh data uji dibatalkan dengan `ROLLBACK`.

- Skema opsi menu berhasil diimpor ke database lokal `qr_ordering`. Grup Suhu wajib, add-on opsional berbayar, dan penonaktifan opsi lolos pengujian.
- MySQL menolak batas minimum yang melebihi maksimum, relasi ke menu atau grup yang tidak ada, dan harga tambahan negatif. Seluruh data uji opsi dibatalkan dengan `ROLLBACK`.

- Skema pesanan berhasil diimpor ke database lokal. Takeaway tanpa meja dan email serta Dine-in dengan meja lolos pengujian.
- Perubahan nama dan harga dalam katalog tidak mengubah nama dan harga pada rincian pesanan yang tercatat.
- MySQL menolak kode pesanan duplikat, Dine-in tanpa meja, jenis layanan dan status yang tidak valid, nominal negatif, kuantitas nol, serta rujukan ke opsi yang tidak ada. Seluruh data uji dibatalkan dengan `ROLLBACK`.

- Skema akun staf dan pembayaran kasir berhasil diimpor. Tagihan diambil dari pesanan. Konfirmasi Lunas mencatat staf dan waktu bayar, sementara status pengerjaan tetap Baru.
- MySQL menolak username atau pembayaran duplikat, peran atau metode yang belum didukung, status bayar yang tidak valid, serta pelunasan tanpa staf dan waktu yang sah. Riwayat pembayaran tetap terhubung ketika staf dinonaktifkan. Seluruh data uji dibatalkan dengan `ROLLBACK`.

- Tabel jadwal lokal telah diverifikasi kosong sebelum dihapus. Impor skema terbaru dari database kosong berhasil. Status awal tutup, perubahan buka-tutup, dan penolakan nilai selain 0 atau 1 lolos uji SQL.
- Pembatalan pesanan lunas mempertahankan riwayat pembayaran. MySQL menolak alasan kosong, staf yang tidak terdaftar, dan pembatalan ganda. Simulasi kegagalan pencatatan menggunakan `SAVEPOINT` untuk mengembalikan status pesanan. Seluruh data uji dibatalkan dengan `ROLLBACK`.

- Data dummy berhasil dimuat ke `qr_ordering`: 1 outlet tutup, 5 meja, 2 kategori, 5 menu, 2 grup opsi, dan 3 pilihan. Relasi katalog, status menu habis dan nonaktif, serta harga add-on telah diperiksa dengan query MySQL.

- Setelah koneksi dialihkan ke MySQLi, sintaks lulus dan PHP 8.1.10 membaca outlet demo berstatus tutup beserta tiga menu aktif dan tersedia. Koneksi memakai charset utf8mb4. Halaman awal tetap merespons HTTP 200.
- Akses HTTP ke pengaturan database privat mendapat 404 dari domain proyek dan 403 melalui jalur bawaan Laragon.

- Struktur katalog lulus pemeriksaan sintaks dan mengembalikan HTTP 200 di Laragon. Status tutup, dua tujuan tautan kategori, harga Rupiah, dan label Habis terverifikasi pada HTML yang dikirim server.

- CSS katalog termuat dengan HTTP 200. Chrome desktop dengan emulasi viewport 360, 390, dan 430 piksel serta viewport desktop 1024 piksel menampilkan kartu satu kolom tanpa gulir horizontal pada halaman. Tautan kategori memiliki tinggi 44 piksel. Navigasi dapat digeser saat kategori melebihi lebar layar.

- Uji HTTP Laragon membuktikan Meja 4 tampil dan bertahan dengan cookie session, termasuk saat membuka katalog tanpa parameter. Meja 5 nonaktif, nomor 777, serta input kosong, nol, teks dan array ditolak dengan peringatan. QR tidak valid tidak mengganti konteks meja yang sebelumnya sah.

## Langkah berikutnya

- Rencanakan pembuatan QR per meja dari alamat publik terkonfigurasi. Hubungkan reset konteks meja saat keranjang dikosongkan atau transaksi selesai pada tahap terkait.
