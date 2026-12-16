# Progres QR Table Ordering

## Status tahap

| Tahap | Status |
|---|---|
| 1. Analisis kebutuhan | Analisis awal telah ditinjau. Keputusan outlet pada daftar ISS masih terbuka. |
| 2. Perancangan sistem | Arsitektur awal, rute, dan hak akses telah dipetakan. |
| 3. Inisialisasi proyek | Halaman awal dan konfigurasi dasar lolos pengujian lokal. |
| 4. Desain database | Skema dan data dummy telah diuji. PHP berhasil membaca database lokal melalui MySQLi. Selesai diuji di lingkungan lokal. |
| 5. Fondasi frontend | HTML dan CSS mobile-first katalog telah diuji di Laragon. |
| 6. Identifikasi meja | Identifikasi meja, pembentukan URL, dan pembuatan SVG QR telah diuji di Laragon. Modul QR terhubung ke dasbor admin dan dapat dicetak. |
| 7. Pengelolaan menu | Katalog MySQL, pencarian, detail menu, varian, dan add-on telah diuji di Laragon. Penambahan item dan validasi server dilanjutkan pada Tahap 8. |
| 8. Keranjang | Tambah item, pengubahan jumlah, hapus per item, ringkasan melayang, dan reset meja telah diuji di Laragon. |
| 9. Checkout | Formulir, pajak 10%, penyimpanan pesanan, pencegahan duplikasi, dan bukti pesanan telah diuji di Laragon. |
| 10. Pembayaran | Konfirmasi pembayaran kasir telah terhubung ke dasbor dan diuji dari checkout hingga bukti pesanan. |
| 11. Dasbor kasir | Login, antrean otomatis, notifikasi, pelunasan, pemrosesan, pembatalan, dan cetak struk telah diuji di Laragon. |
| 12. Dasbor admin | Login, hak akses admin, kontrol penerimaan pesanan, serta pengelolaan kategori, menu, varian, dan add-on telah diuji. Pengelolaan meja dan QR dari dasbor telah diuji. Laporan penjualan dan riwayat transaksi telah diuji. Dasbor admin selesai diuji untuk ruang lingkup tahap ini. |
| 13. Keamanan dan optimasi | Hak akses, formulir, dan pembayaran telah diuji. Pembatasan login ditunda. |
| 14. Pengujian dan debugging | Alur utama dan kinerja lokal telah diuji. Uji pengguna baru dan perangkat fisik masih terbuka. |
| 15. Dokumentasi dan deployment | Hosting publik, HTTPS, dan ketersediaan belum diverifikasi. |

## Keputusan teknis

- Aplikasi mandiri dengan PHP Native dan MySQL. Opaper menjadi referensi fungsional.
- Laragon digunakan untuk pengembangan lokal. Shared hosting menjadi target demonstrasi.
- Folder `public/` menjadi document root. Konfigurasi aplikasi berada di `config/`.
- Rute direncanakan melalui satu titik masuk PHP dengan parameter query.
- Alamat publik untuk QR dibaca dari `config/app.local.php` sesuai lingkungan. Buat file tersebut berisi array dengan kunci `alamat_publik` pada setiap instalasi yang akan menghasilkan URL QR.
- Takeaway boleh tanpa meja. Bayar di kasir diperbolehkan, dan pesanan baru dapat diproses setelah pembayaran lunas.
- Nama pemesan wajib. Email bersifat opsional dan menggantikan nomor WhatsApp dalam rancangan checkout.

- Admin mengatur penerimaan pesanan secara manual melalui status `outlet.is_menerima_pesanan`. Status awal adalah tutup. Rancangan ini menggantikan pengaturan buka-tutup otomatis di PRD dan SRS.
- Saat outlet tutup, katalog tetap dapat dilihat. PHP akan memeriksa status outlet pada saat checkout dikirim. Pesanan yang sudah masuk tetap dapat ditangani kasir.

- QR meja tidak valid menampilkan peringatan untuk memindai ulang. Meja sah yang sudah ada pada session tetap dipertahankan.

- Gambar QR dibuat dengan `chillerlan/php-qrcode` 5.0.5, dipasang melalui Composer 2.11.4. Folder `vendor/` dipasang dari `composer.lock` dan dikecualikan dari Git.

- Keranjang pelanggan disimpan dalam session PHP. Harga diambil dari MySQL saat item ditambahkan. Item dengan pilihan dan catatan yang sama digabung, sementara konteks meja dipertahankan selama keranjang berisi item.

- ISS-003: checkout mengenakan pajak 10% dari subtotal menu. Pajak dihitung dalam satuan sen dan dibulatkan ke sen terdekat. Tarif ada di `config/app.php`.

## File pada langkah ini

- `public/index.php` menampilkan katalog dari database dan mengatur konteks Dine-in dari URL QR yang divalidasi ke MySQL.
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

- `app/admin/qr_meja.php` membentuk URL untuk meja aktif. Konfigurasi `config/app.local.php` menyimpan alamat publik Laragon dan dikecualikan dari Git.

- `app/admin/qr_meja.php` membuat gambar SVG dari URL meja aktif. `composer.json` dan `composer.lock` mencatat dependensi modul.

- `app/pelanggan/katalog.php` membaca status outlet, mengelompokkan menu aktif berdasarkan kategori, dan menyediakan informasi ketersediaan untuk tampilan.

- `public/assets/js/katalog.js` menyaring kartu menu dan kategori berdasarkan nama menu yang diketik pelanggan.

- `app/pelanggan/detail_menu.php` menampilkan detail menu serta grup varian dan add-on. `app/pelanggan/katalog.php` mengambil opsi aktif dan JavaScript memperbarui estimasi harga per item.

- `app/pelanggan/keranjang.php` memvalidasi item serta menghitung harga dengan bilangan bulat dalam satuan sen. `app/pelanggan/halaman_keranjang.php` menampilkan ringkasan dan tombol kosongkan keranjang.

- `app/pelanggan/checkout.php` memvalidasi data pemesan dan menghitung subtotal terbaru. `app/pelanggan/halaman_checkout.php` menampilkan formulir dan tinjauan. `app/bersama/meja.php` memvalidasi meja aktif untuk QR dan checkout manual.

- `database/06_tagihan_pesanan.sql` menambahkan kolom pajak dan kunci unik checkout. `app/pelanggan/checkout.php` menyimpan pesanan, item, pilihan, dan pembayaran dalam satu transaksi. `app/pelanggan/bukti_pesanan.php` menampilkan bukti kepada sesi pemesan.

- `app/kasir/pembayaran.php` mengonfirmasi pelunasan untuk pesanan baru melalui kasir aktif dari outlet yang sama.

- app/kasir/rute_kasir.php menghubungkan autentikasi staf dengan halaman masuk dan dasbor kasir. Skrip CLI scripts/buat_kasir.php menambahkan akun dengan kata sandi yang dibaca melalui STDIN.

- Fungsi antrean di `app/kasir/kasir.php` dan pembacaan detail di `app/bersama/pesanan.php` membatasi data sesuai outlet staf. Aksi konfirmasi pembayaran memakai `app/kasir/pembayaran.php`.

- `app/kasir/tampilan_struk.php`, `public/assets/css/struk.css`, dan `public/assets/js/struk.js` menampilkan serta mencetak struk pesanan lunas dari dasbor kasir.

- `app/kasir/rute_kasir.php` merender antrean dan `public/assets/js/kasir.js` memperbaruinya melalui endpoint JSON privat setiap 5 detik saat tab kasir terlihat. Bunyi notifikasi aktif berdasarkan pilihan kasir.

- `app/bersama/autentikasi_staf.php` menyediakan login dan pengecekan hak akses yang dipakai admin dan kasir. `app/admin/rute_admin.php` menampilkan login serta dasbor awal admin. `scripts/buat_staf.php` dapat membuat akun untuk kedua peran melalui terminal privat.

- `app/admin/rute_admin.php` mengatur status penerimaan pesanan bagi admin aktif. Tombol Buka Pesanan dan Tutup Pesanan tersedia di dasbor admin.

- `app/admin/kategori_admin.php` menangani formulir, urutan tampil, jumlah menu, serta perubahan kategori.

- app/admin/menu_admin.php menangani formulir, daftar, filter status, dan perubahan menu di outlet aktif. Kategori tujuan dan perubahan menu dilindungi selama transaksi.

- app/admin/opsi_menu_admin.php menampilkan dan mengelola grup serta pilihan melalui rute admin/opsi-menu.

- app/admin/meja_admin.php menampilkan daftar meja serta mengelola pendaftaran dan statusnya. app/admin/qr_meja.php dan public/assets/css/qr-meja.css menyediakan kartu QR cetak dari alamat publik sesuai lingkungan.

- app/admin/laporan_admin.php menyediakan ringkasan berdasarkan waktu pelunasan dan riwayat berdasarkan waktu pembuatan pesanan. Koneksi MySQL menggunakan WIB untuk pencatatan waktu transaksi.

- Lima foto ilustrasi WebP disimpan di public/assets/img/menu. Katalog dan detail menampilkan foto yang terhubung lewat menu.jalur_foto. Data demo SQL menyertakan jalur yang sama untuk instalasi baru.

- Tampilan PHP pelanggan memakai tautan kembali bergaya tombol. Tampilan admin menata kontrol outlet dan tiga bagian navigasi, sementara kartu antrean kasir memisahkan status pesanan dan pembayaran. Gaya antarmuka ada di public/assets/css/katalog.css.

- Kode aplikasi dikelompokkan di app/pelanggan, app/kasir, app/admin, dan app/bersama. public/index.php menyiapkan sesi, koneksi, dan rute. Berkas rute_ menyiapkan data dan menangani kiriman formulir. Berkas tampilan_ merender halaman pada folder peran yang sama. Autentikasi staf, format harga, data pesanan, dan layout utama berada di app/bersama.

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

- Pembentuk URL lulus uji PHP untuk domain utama, subfolder dengan atau tanpa garis miring di akhir, alamat tidak valid, dan nomor di luar rentang. Dari data MySQL, Meja 1–4 menghasilkan URL dan Meja 5 nonaktif dikecualikan. URL yang terbentuk untuk Meja 4 membuka katalog Laragon dengan HTTP 200 dan identitas meja yang benar.

- SVG QR Meja 4 dirender di Chrome lalu dipindai ulang dari gambar. URL yang terbaca membuka katalog dengan HTTP 200 dan label Meja 4. Meja 5 yang nonaktif tidak menghasilkan QR. Pemeriksaan sintaks dan persyaratan PHP Composer lulus.

- Katalog dari MySQL mengembalikan HTTP 200, dengan empat menu aktif dalam dua kategori. Matcha Latte ditandai Habis dan Teh Lemon nonaktif disembunyikan. QR Meja 4 dan penolakan Meja 5 telah diuji kembali.
- Uji fungsi katalog memverifikasi urutan kategori, status outlet Buka saat katalog kosong, dan pemulihan data uji melalui rollback.

- Pencarian lulus uji Chrome pada viewport 360 piksel. Huruf besar-kecil dan spasi di tepi kata tidak memengaruhi hasil. Kategori tanpa hasil tersembunyi, label Habis tetap terlihat pada hasil, pencarian kosong memulihkan daftar, dan Meja 4 tetap tampil.

- Detail menu lulus uji HTTP untuk menu biasa, menu dengan opsi, menu habis, dan respons 404 untuk menu nonaktif atau ID tidak valid. Pada lebar 360 piksel, Chrome memverifikasi varian wajib, Extra Shot yang menaikkan harga Rp20.000 menjadi Rp25.000, pengosongan add-on, simulasi batas pilihan ganda, dan konteks Meja 4.

- Uji HTTP Laragon memverifikasi varian wajib, penolakan menu habis, kuantitas, penggabungan item, pemisahan catatan, harga dari server, dan isolasi antar-session. Keranjang kosong mereset meja dan QR meja lain tidak menggantikan konteks saat keranjang masih berisi item.

- Uji keranjang memverifikasi harga dan jumlah setelah tombol tambah, kurang, dan hapus per item. Penambahan jumlah pada menu yang berubah habis ditolak. Ringkasan keranjang tetap terlihat saat menggulir pada viewport Chrome 360 piksel dan hilang setelah item terakhir dihapus.

- Tinjauan checkout lulus uji HTTP untuk Takeaway tanpa meja dan email, Dine-in dari QR dan input meja manual, serta penolakan email keliru, meja nonaktif, dan input wajib kosong. PHP membaca harga terbaru dari database dan menolak menu habis. Jumlah pesanan serta pembayaran tetap sama selama pengujian tinjauan.

- Perhitungan pajak dan tampilan checkout lulus uji. Subtotal Rp36.000 menghasilkan pajak Rp3.600 dan total Rp39.600. Server memakai tarif konfigurasi dan mengabaikan nominal yang dikirim browser.

- Uji HTTP pesanan lulus untuk Dine-in dan Takeaway. Outlet tutup dan perubahan keranjang setelah tinjauan menolak pengiriman. Dua pengiriman checkout yang sama menghasilkan satu Order ID. Bukti memakai harga saat transaksi dan menolak akses dari sesi lain. Keranjang serta nomor meja direset setelah pesanan berhasil. Transaksi uji dibersihkan dan status awal outlet dipulihkan.

- Pengujian pembayaran memakai database sementara dan skema terbaru. Akses kasir nonaktif, outlet lain, dan pesanan yang dibatalkan ditolak. Pembayaran bersifat idempoten, sehingga waktu pelunasan dan staf pertama tidak tertimpa. Bukti pesanan membaca status Lunas sementara pengerjaan tetap Baru.

- Uji login Laragon memverifikasi akses akun kasir aktif, penolakan akun salah atau nonaktif, penggantian ID sesi, dan logout. Konteks meja pelanggan tetap tersedia. Skrip CLI mendapat HTTP 404 saat dicoba melalui web. Akun yang dibuat untuk pengujian telah dibersihkan.

- Uji dari checkout pelanggan hingga dasbor memverifikasi rincian Meja 4, opsi dan catatan, tagihan dengan pajak, konfirmasi pelunasan, serta pembaruan status pada bukti pelanggan. Pengiriman ulang tidak menimpa waktu atau staf yang tercatat. Akun dan transaksi uji dibersihkan.

- Uji HTTP memverifikasi pesanan yang belum lunas ditolak untuk diproses. Setelah pembayaran lunas, kasir dapat beralih dari Baru ke Diproses, lalu Selesai. Urutan tidak dapat dilompati dan status terbaru muncul pada dasbor serta bukti pelanggan. Data uji telah dibersihkan.

- Pengujian pembatalan memastikan alasan wajib, hanya pesanan Baru atau Diproses dapat dibatalkan, catatan pertama tetap tersimpan, dan riwayat pembayaran tidak berubah. Bukti pelanggan untuk pesanan batal yang belum bayar menampilkan Belum dibayar tanpa instruksi pembayaran. Data uji dibersihkan; akun dan pesanan demo pengguna tetap tersedia.

- Uji cetak memverifikasi struk berisi Order ID, meja, varian, catatan, pajak, dan total. Chrome berhasil menghasilkan PDF dengan lebar 80 mm. Pesanan belum lunas atau dibatalkan tidak dapat dicetak dari dasbor. Akun dan pesanan demo tetap tersedia setelah data uji dibersihkan.

- Chrome menerima pesanan baru dari checkout tanpa reload, menampilkan nomor meja, dan menjalankan satu bunyi notifikasi setelah tombol suara diaktifkan. Perubahan pelunasan memperbarui antrean tanpa bunyi baru. Endpoint menolak sesi yang berakhir dan menampilkan tautan masuk kembali.

- Tombol Aktifkan suara sekarang langsung memutar nada uji. Chrome melaporkan AudioContext aktif dan menjalankan dua nada saat aktivasi serta saat pesanan baru masuk. Pengujian otomatis memeriksa pemutaran di browser.

- Pengujian admin memverifikasi pemisahan akses admin dan kasir, logout dengan token, pencabutan akses akun yang dinonaktifkan, dan keberlanjutan sesi meja pelanggan. Rute antrean kasir masih berfungsi. Akun uji dibersihkan.

- Uji HTTP dengan akun demo memverifikasi buka-tutup hanya dapat dilakukan oleh admin dengan token valid. Status terbaru terlihat di katalog dan pengiriman dari tinjauan checkout lama ditolak setelah outlet tutup. Status awal dipulihkan tanpa menambah pesanan.

- Uji HTTP kategori memverifikasi akses admin, token formulir, validasi, tambah dan ubah kategori, urutan tampil, serta perlindungan penghapusan kategori yang masih dipakai menu. Kategori yang sudah kosong dapat dihapus. Data uji telah dibersihkan.

- Uji HTTP menu memverifikasi hak akses, token, validasi input, tambah dan ubah menu, perpindahan kategori, perubahan harga, status habis dan nonaktif di katalog, perlindungan data pesanan, serta penghapusan menu yang belum dipakai. Menu dan pesanan uji telah dibersihkan.

- Tampilan Kelola Menu memprioritaskan menu Tersedia. Filter Habis dan Nonaktif tetap bisa dipilih, sementara formulir hanya tampil saat menambah atau mengubah menu. Uji HTTP memverifikasi ketiga filter, form, hak akses, dan pengembalian ke filter setelah simpan. Chrome lulus pada lebar 360 dan 1024 piksel.

- Uji HTTP varian dan add-on lulus untuk hak akses, validasi batas, grup tersembunyi, varian wajib, add-on opsional, penghitungan harga di keranjang, serta perlindungan terhadap penonaktifan pilihan wajib terakhir. Menu dan opsi uji dibersihkan.

- Uji Meja & QR memverifikasi akses admin, validasi nomor, penolakan duplikat, perubahan status, QR yang terbaca kembali dari gambar Chrome, serta pembuatan PDF. Tautan QR meja nonaktif ditolak dan berfungsi kembali setelah aktivasi. Meja uji telah dibersihkan.

- Uji HTTP laporan memverifikasi akses dan pembatasan outlet, tanggal WIB, perbedaan tanggal pesanan dan pelunasan, pengecualian pesanan batal dari penjualan, rincian pajak, paginasi, serta detail dan catatan pembatalan. Data uji telah dibersihkan.

- Penyegaran katalog diuji di Chrome pada lebar 360, 768, dan 1280 piksel. Kelima aset WebP dapat diakses. Pencarian, status habis/nonaktif, dan penambahan ke keranjang tetap lulus.

- Pengujian Chrome memastikan tombol kembali serta dasbor admin dan kasir berfungsi pada lebar 360 dan 1280 piksel. Pesanan baru tampil otomatis dengan notifikasi suara dan fokus tetap pada tautan sebelumnya. Pelunasan memperbarui kartu tanpa memainkan notifikasi baru. Pesanan uji dibersihkan.

- Setelah penataan folder, 47 file PHP lulus pemeriksaan sintaks. Uji ulang mencakup tujuh halaman admin dan alur pelanggan sampai pelunasan, pemrosesan kasir, struk, dan laporan admin. Pesanan uji dibersihkan.

- Empat folder di app dipertahankan tanpa subfolder tambahan. File rute_ dan tampilan_ dibedakan lewat nama. Pengujian ulang alur QR, checkout, kasir, struk, dan laporan lulus setelah jalur pemuatan file disesuaikan.

- Empat pasangan file admin digabung. rute_admin.php menangani dasbor dan kontrol outlet. rute_meja.php serta rute_laporan.php memuat fungsi yang hanya dipakai pada rute masing-masing. qr_meja.php membentuk URL dan SVG QR. Jumlah file admin menjadi 17. Uji buka-tutup, meja, QR, dan laporan lulus.

- Struktur admin kini memakai satu berkas per fitur untuk kategori, menu, varian, meja, QR, dan laporan. rute_admin.php menangani akses, dasbor, dan tampilan masuk. admin.php berisi fungsi bersama. Jumlah file di app/admin berkurang dari 17 menjadi 8. Uji hak akses, perubahan data, QR, laporan, dan alur checkout hingga cetak struk lulus.

- Alur menu dan varian admin dirapikan menjadi persiapan data, kiriman formulir, tampilan, dan fungsi MySQL. Kedua fitur berbagi pembacaan nilai teks formulir melalui admin.php. Uji tambah/ubah menu, grup dan pilihan, filter, input keliru, dan perlindungan token lulus.

- Fungsi pembuatan pesanan dipindahkan ke app/pelanggan/checkout.php. Antrean, status, pembatalan, dan pengecekan struk berada di app/kasir/kasir.php. app/bersama/pesanan.php berisi pembacaan detail, catatan pembatalan, dan label pembayaran. File bersama turun dari 386 ke 97 baris. Uji checkout hingga struk dan uji pembatalan lulus. Pesanan uji dibersihkan.

- Folder kasir diringkas dari tujuh menjadi lima file. rute_kasir.php memuat login, dasbor, dan tampilan antrean. detail_pesanan.php memuat proses dan tampilan detail. Uji Laragon mencakup login, hak akses, antrean JSON, pelunasan, perubahan status, pembatalan, akses struk, dan logout. Dua pesanan uji dibersihkan.

- Folder pelanggan diringkas dari 13 menjadi 8 file. Rute dan tampilan digabung per halaman, sementara fungsi perhitungan serta penyimpanan checkout berada di checkout.php. Uji Laragon mencakup katalog, QR, pilihan wajib, perubahan kuantitas, Takeaway, checkout, pencegahan pesanan ganda, dan akses bukti pesanan.

- CSS aplikasi dipisah menjadi bersama.css dan tiga file peran (pelanggan.css, kasir.css, admin.css). Layout memilih CSS sesuai rute. Di Chrome, gaya elemen katalog, detail menu, keranjang, checkout, login kasir, dan login admin dibandingkan dengan stylesheet lama pada lebar 390 dan 1280 piksel. Hasilnya sama.

- Gaya QR meja digabung ke admin.css dan gaya struk ke kasir.css. Kedua template lulus lint PHP. Uji contoh markup di Chrome memeriksa visibilitas kontrol dan aturan halaman pada media layar dan cetak untuk QR, struk, dan dasbor kasir.

- Detail menu pelanggan menampilkan grup Suhu pilihan tunggal sebagai radio. Uji Chrome pada lebar 390 piksel memeriksa pilihan wajib, klik label berdampingan, dan harga detail hingga keranjang untuk Hot (Rp20.000) serta Ice dengan Extra Shot (Rp25.000).

- Teks instruksi suhu wajib dihapus. Halaman detail di Laragon tetap menampilkan kedua radio dengan validasi pilihan wajib.

- Tahap 13: uji akses HTTP di Laragon lulus untuk pengunjung, kasir, admin, pergantian peran dalam satu sesi, dan logout. Akses lintas peran diarahkan ke login yang sesuai. Antrean JSON memerlukan sesi kasir. Pembatasan percobaan login ditunda atas keputusan pengguna.

- Tahap 13: uji HTTP konfirmasi pembayaran di Laragon lulus. Pengunjung dan admin diarahkan ke login kasir. Token kosong atau salah ditolak (403), proses sebelum lunas ditolak (422). Konfirmasi kasir yang sah mencatat waktu dan identitas kasir; pengiriman ulang mempertahankan catatan pertama. Pesanan uji dibersihkan.

- Tahap 13: uji formulir pembatalan di Laragon lulus untuk pesanan baru belum bayar, diproses lunas, dan selesai. Token kosong serta alasan berisi spasi ditolak. Pembatalan sah mencatat alasan, staf, dan waktu; pengiriman ulang mempertahankan catatan awal dan riwayat pembayaran. Ketiga pesanan uji dibersihkan.

- Tahap 13: formulir kategori admin diuji di Laragon. Tambah, ubah, hapus berhasil. Nama kosong atau melebihi 100 karakter, urutan di luar rentang, serta token kosong ditolak. Dua kategori dengan nama identik dapat disimpan pada outlet yang sama; PRD dan SRS belum menetapkan keunikan nama. Kategori uji dihapus.

- Nama kategori disepakati unik per outlet. Migrasi 07_nama_kategori_unik.sql diterapkan di Laragon setelah pemeriksaan data; kategori_admin.php menampilkan pesan saat nama sudah tersedia. Uji HTTP tambah dan ubah lulus, termasuk beda kapital, spasi tepi, dan penyimpanan nama sendiri. Kategori uji dibersihkan.

- Tahap 13: uji HTTP formulir menu admin lulus. Nama kosong, kategori kosong, harga negatif atau nonnumerik, dan token kosong ditolak. Harga 25000,50 tampil sebagai Rp25.000,50. Menu habis tidak dapat ditambahkan ke keranjang; menu nonaktif hilang dari katalog dan detail memberi HTTP 404. Menu uji dihapus.

- Tahap 13: uji formulir varian dan add-on admin serta keranjang pelanggan di Chrome lulus. Token kosong, nama grup kosong, harga negatif dan batas grup tidak sah ditolak. Pilihan aktif terakhir pada grup wajib terlindungi. Setelah harga diubah, Rp20.000 + Ice Rp1.500 + Extra Shot Rp3.500 menjadi Rp25.000 per item dan Rp50.000 untuk dua item. Menu uji beserta grup dan pilihan dibersihkan.

- Tahap 13: uji HTTP meja dan QR di Laragon. Nomor tidak valid, duplikat, dan token kosong ditolak. Tautan QR mengidentifikasi meja aktif; penonaktifan menolak QR admin dan tinjauan checkout sesi lama. Aktivasi ulang memulihkan akses. Temuan tampilan: saat sesi lama membuka ulang tautan QR meja nonaktif, header masih menampilkan nomor lama bersama pesan meja tidak aktif. Meja uji dibersihkan tanpa membuat pesanan.

- Pengelolaan meja disederhanakan menjadi daftar nomor dan cetak QR. Migrasi 08_sederhanakan_meja.sql menghapus kolom status; kelima nomor dan ID lama terverifikasi tetap sama. Admin, QR, dan checkout kini memeriksa pendaftaran nomor per outlet. Uji Laragon lulus untuk tambah meja, nomor duplikat, QR lama dan baru, penolakan nomor tidak terdaftar, serta tinjauan Dine-in dan Takeaway tanpa meja. Meja uji dibersihkan. Integrasi pembayaran digital ditunda.

- Form tambah meja memberi pengingat saat nomor sudah terdaftar. Uji Chrome untuk nomor duplikat, baru, dan kosong lulus. Server Laragon juga menolak nomor duplikat (422).

- Uji HTTP checkout pelanggan dalam tiga sesi: QR Meja 3 langsung menetapkan meja tanpa kolom input; pemindaian Meja 2 saat keranjang terisi mempertahankan Meja 3. Dine-in manual menolak nomor kosong dan menerima Meja 2. Takeaway dapat ditinjau tanpa nomor meja. Tidak ada pesanan yang dikirim.

- Tahap 14 dimulai. Dua sesi pelanggan independen mengakses QR Meja 1 di Laragon. Sesi pertama memuat Americano dan sesi kedua Cokelat. Keranjang dan tinjauan checkout masing-masing hanya memuat menu miliknya, dan kedua sesi mengenali Meja 1 tanpa input ulang. Uji berhenti sebelum pengiriman pesanan. Alur pindah meja dipertahankan sesuai keputusan pengguna.

- Tahap 14: dua sesi memesan Americano dan Cokelat lewat QR Meja 1 hingga pengiriman. Kedua bukti pelanggan memiliki Order ID berbeda. Dasbor kasir menampilkan tepat satu kartu per Order ID dengan meja, nama, dan status yang sesuai (Baru, Menunggu Kasir). Detail masing-masing hanya memuat menu miliknya. Kedua transaksi uji dibersihkan.

- Tahap 14: dua sesi memesan di Meja 1. Kasir melunasi Americano saja. Dasbor kasir dan bukti pelanggan menunjukkan Americano Lunas dan Cokelat Menunggu Kasir. Tombol proses hanya muncul pada pesanan lunas. Keduanya masih Baru dan kedua transaksi uji dibersihkan.

- Tahap 14, NFR-004: uji klik pada formulir checkout di Chrome dengan navigasi ditahan menunjukkan tombol tetap aktif dan dua klik memicu dua submit. Dua POST paralel dari sesi yang sama di Laragon mengarah ke bukti yang sama; MySQL mencatat satu pesanan dan satu pembayaran. Transaksi uji dibersihkan. Persyaratan tombol terkunci belum terpenuhi.

- NFR-004 lulus setelah perbaikan halaman_checkout.php dan katalog.js. Klik ganda di Chrome mengirim formulir sekali, tombol terkunci saat mengirim, dan bukti tampil. Dua kiriman ulang menuju bukti yang sama. MySQL mencatat satu pesanan dan satu pembayaran; transaksi uji dibersihkan.

- Tahap 14: uji Chrome pada viewport 360 x 800 dan 1280 x 800 lulus untuk katalog QR, detail menu, pilihan suhu, keranjang, checkout, tinjauan, bukti, dan kembali ke katalog. Lebar konten sesuai viewport dan kontrol utama dapat diklik. Kedua transaksi uji dibersihkan.

- NFR-002 lulus pada uji lokal Laragon dengan Chrome headless 390 x 844. Sepuluh klik tambah: median 85,4 ms, maksimum 113,7 ms. Sepuluh klik kurang: median 97,1 ms, maksimum 122,7 ms. Diukur dari klik hingga verifikasi setelah dua frame animasi pada halaman hasil. Jumlah, subtotal, dan total benar; keranjang dikosongkan tanpa mengirim pesanan.

- NFR-003 lulus pada uji lokal Laragon. Chrome headless 390 x 844, 10 checkout berurutan untuk satu Americano di Meja 1. Waktu klik Pesan Sekarang hingga judul bukti dan Order ID terlihat (diverifikasi setelah dua frame): minimum 86,9 ms, median 109,6 ms, maksimum 171,2 ms. Seluruh hasil di bawah 5 detik. Sepuluh Order ID berbeda dan catatan pembayaran diverifikasi; transaksi uji dibersihkan.

- NFR-001 lulus pada simulasi lokal Laragon. Chrome headless 390 x 844, cache dinonaktifkan, simulasi 4G dengan latensi 150 ms, unduh 1,6 Mbps, unggah 0,75 Mbps. Katalog selesai dimuat dan pencarian Americano berfungsi dalam 3 detik pada 40 dari 40 percobaan. Median 618,1 ms, persentil ke-95 1.545,5 ms, maksimum 1.768,3 ms.

## Tinjauan kriteria penerimaan Tahap 14

| Kriteria | Bukti dan status |
|---|---|
| FR-001-004 | QR, meja terdaftar, konteks sesi, Dine-in manual dan Takeaway telah diuji. |
| FR-005-008 | Kategori, harga Rupiah, foto, pencarian, hasil kosong, dan penolakan menu habis tercakup dalam uji katalog. |
| FR-009-013 | Varian wajib, add-on, catatan, tambah/kurang/hapus item dan total telah diuji. |
| FR-014-016 | Nama wajib, email opsional, pajak 10 persen dan bayar di kasir telah diuji. QRIS dan VA otomatis ditunda. |
| FR-017-018 | Order ID unik, rincian di kasir dan bukti pelanggan telah diuji. |
| UC-09/UC-10 dan admin | Notifikasi, pembayaran, status, pembatalan dan cetak PDF telah diuji. Pengelolaan menu, meja/QR, laporan dan buka/tutup manual telah diuji. Kontrol manual menggantikan jadwal otomatis. |
| NFR-001-004 | Target kinerja dan pencegahan pesanan ganda tercapai secara lokal. Ukur kembali NFR-001-003 di hosting. |
| NFR-005 | Pembatalan mempertahankan riwayat pelunasan dan mencatat tindakan kasir berwenang. |
| NFR-006 | HTTPS belum diverifikasi di hosting publik. |
| NFR-007 | Input nomor meja tidak valid telah diuji. Kode memeriksa source dengan nilai tetap dan membaca table sebagai bilangan bulat. |
| NFR-008 | Kriteria WhatsApp perlu diselaraskan dengan keputusan email opsional. |
| Usability | Uji pengguna baru tanpa bantuan dengan target kurang dari 3 menit masih terbuka. |
| Availability | Target 99,5 persen selama jam operasional memerlukan pemantauan setelah hosting tersedia. |
| Compatibility dan lokalisasi | Bahasa Indonesia, Rupiah dan simulasi Chrome tercakup. Chrome Android dan Safari iOS pada perangkat fisik belum diverifikasi. |

## Skenario uji pengguna baru

**Tugas peserta**

> Bayangkan kamu sedang duduk di Meja 1. Pesan satu Americano menggunakan halaman yang sudah dibuka. Pakai nama uji yang diberikan. Setelah selesai, tunjukkan bukti pesanan yang akan kamu bawa ke kasir.

**Persiapan pengamat**

- Pilih peserta yang belum pernah memakai aplikasi ini. Gunakan sesi browser baru untuk setiap peserta.
- Di perangkat yang bisa membuka Laragon, pastikan outlet menerima pesanan dan Americano tersedia. Buka katalog melalui tautan QR Meja 1 dan periksa keranjang kosong. Berikan nama uji seperti Uji-UAT-P01.
- Mulai stopwatch sesaat setelah tugas dibacakan dan peserta boleh mulai. Peserta bebas memakai pencarian atau kategori. Amati tanpa menunjukkan tombol, urutan langkah, atau isian yang harus dipilih.
- Hentikan stopwatch saat halaman bukti pesanan menampilkan Order ID. Periksa bahwa bukti milik Meja 1 dan berisi satu Americano. Pembayaran sungguhan tidak diperlukan.
- Tandai lulus jika hasil pesanan benar, tanpa bantuan, dalam waktu kurang dari 3 menit. Jika peserta dibantu atau berhenti sebelum selesai, catat tahap dan hambatannya. Pisahkan gangguan lingkungan uji dari kesulitan memakai aplikasi.
- Catat Order ID dari sesi uji untuk pembersihan data setelah pengamatan. Simpan nama peserta sebagai kode, seperti P01.

| Peserta | Perangkat dan browser | Waktu | Bukti sesuai dan Order ID | Bantuan atau hambatan | Hasil |
|---|---|---|---|---|---|
| P01 | | | | | |

- Pelanggan kembali ke katalog setelah berhasil menambahkan item. Katalog menampilkan pesan sukses sekali dan ringkasan terbaru. Uji Laragon mencakup dua menu berturut-turut dari QR Meja 1, penolakan opsi Suhu yang belum dipilih, dan kedua item di keranjang. Keranjang uji dikosongkan tanpa mengirim pesanan.

- Uji klik Chrome pada lebar 390 dan 1280 piksel memverifikasi penambahan Americano dan Cokelat, pengalihan ke katalog, serta akses keranjang dari ringkasan. Kedua sesi uji dikosongkan tanpa mengirim pesanan.

- Pesan tambah ke keranjang tampil sebagai pop-up di atas ringkasan dan hilang setelah tiga detik. Chrome 390 dan 1280 piksel memverifikasi tampilan, penutupan otomatis, dan akses keranjang saat pop-up masih terlihat. Keranjang uji dikosongkan tanpa membuat pesanan.

- Tampilan pop-up keranjang diperjelas dengan latar hijau gelap, teks putih tebal dan ikon centang. Uji tampilan Chrome memverifikasi gaya, posisi di atas ringkasan, serta penutupan otomatis.

- Tindakan Kosongkan keranjang dibuat sekunder dan memerlukan konfirmasi. Uji klik Chrome 360 piksel memastikan layar konfirmasi dan Batal mempertahankan item, sedangkan Ya, kosongkan menghapus item.

- Simulasi alur UAT terbaru di Laragon lulus: QR Meja 1, penambahan Americano, pesan sukses, kembali dari konfirmasi pengosongan, checkout, dan bukti Menunggu Kasir. Transaksi uji dibersihkan. Pengukuran penggunaan tanpa bantuan masih menunggu peserta baru.

- Uji manual lanjutan oleh pengguna mencapai Order ID kurang dari tiga menit berdasarkan laporan pengguna. Uji terpisah dengan pengguna baru masih terbuka.

- Tombol tambah dan kurang memperbarui kartu dan total tanpa navigasi. Konfirmasi kosongkan terbuka di tempat. Uji Chrome 360 piksel dengan delapan item memverifikasi posisi scroll, subtotal dan total, batal, serta pengosongan tanpa transaksi checkout.

- Uji ulang NFR-002 di Laragon setelah pembaruan jumlah tanpa navigasi: Chrome 360 x 800, delapan baris keranjang, 20 klik (10 tambah, 10 kurang). Median tambah 79,6 ms (maksimum 86,1 ms) dan kurang 86,1 ms (maksimum 109,0 ms). Posisi scroll, jumlah, subtotal, dan total benar pada seluruh percobaan. Keranjang uji dikosongkan.

- Uji kompatibilitas keranjang di Chrome pada lebar 360, 390 dan 430 piksel: tombol muat, tetapi catatan 161 karakter tanpa spasi memicu gulir horizontal (lebar dokumen 1239 piksel). Aturan overflow-wrap: anywhere yang dicoba sementara di Chrome membuat dokumen kembali selebar viewport di ketiga ukuran. Perubahan CSS menunggu persetujuan.

- Pembungkusan teks kartu keranjang diterapkan di pelanggan.css. Uji ulang dengan catatan panjang biasa dan catatan 161 karakter tanpa spasi lulus di Chrome pada lebar 360, 390, dan 430 piksel. Lebar dokumen sama dengan viewport, semua tombol yang diperiksa muat, dan keranjang uji dikosongkan.

- Peninjauan awal hosting demo: Laragon memakai PHP 8.1.10 dan MySQL 8.0.30; persyaratan Composer untuk vendor lulus. Rencana instalasi bersih mengikuti SQL 01 sampai 08 sebelum data contoh; domain menunjuk ke public/ dan konfigurasi database serta alamat QR disiapkan per lingkungan. Instalasi bersih dengan rangkaian migrasi terbaru, konfigurasi hosting dan HTTPS belum diuji. README deployment belum dibuat.

- Simulasi instalasi bersih lulus dengan salinan proyek, server PHP lokal, dan database MySQL kosong terpisah. Migrasi 01-08 dan data contoh menghasilkan 12 tabel, lima meja, lima menu, serta outlet berstatus Tutup. Setelah status uji dibuka, katalog, aset CSS, tautan QR Meja 1, pajak 10 persen, penyimpanan pesanan dan pembayaran Menunggu Kasir, serta bukti pesanan terverifikasi. Database dan salinan uji dihapus. Hosting dan HTTPS belum diuji.

- Persiapan pembayaran digital: migrasi 09_pembayaran_digital.sql menyiapkan metode QRIS dan VA, status menunggu/gagal/kedaluwarsa, serta referensi gateway unik. Pelunasan digital memerlukan waktu dan referensi gateway, pelunasan kasir tetap memerlukan waktu dan staf. Uji database terpisah lulus, lalu migrasi diterapkan di Laragon dan enam catatan lama dipastikan identik. Checkout masih bayar di kasir; integrasi Sandbox belum dimulai.

- Checkout menampilkan Bayar di kasir sebagai pilihan aktif, dengan QRIS dan Transfer Bank (VA) bertanda belum tersedia. PHP menolak kedua metode digital selama belum aktif. Uji instalasi terpisah dengan migrasi 01-09 memastikan kedua metode digital ditolak tanpa pesanan, dan bayar di kasir berhasil hingga bukti pesanan. Database serta salinan uji dibersihkan.

- Checkout QRIS dan VA terhubung ke Snap Redirect Sandbox melalui PHP cURL. Pesanan digital tersimpan sebagai menunggu_digital dan halaman bukti membuka tautan Snap. Pembayaran digital hanya menerima total rupiah bulat; bayar di kasir tetap menerima nominal desimal. Setelah validasi tautan disesuaikan dengan jalur Snap v4 yang dikembalikan API, uji terpisah lulus untuk QRIS, VA, penggunaan ulang tautan, bayar di kasir, serta penolakan konfirmasi manual, pemrosesan dan pembatalan pesanan digital yang masih menunggu. Data lokal uji dibersihkan; transaksi simulasi dibuat di Sandbox tanpa dibayar. Sinkronisasi status dan webhook belum diterapkan.

- Bukti pesanan kini dapat mengecek status ke API Midtrans Sandbox. Pelunasan mensyaratkan settlement, nominal, rupiah, Order ID, metode dan referensi transaksi yang sesuai. Uji BNI VA melalui simulator resmi lulus hingga status Lunas dan perubahan status pesanan menjadi Diproses oleh kasir. Uji data terpisah memverifikasi penolakan data tidak cocok, status pending, QRIS settlement, idempotensi, kedaluwarsa, dan gagal. Pelunasan QRIS melalui halaman Snap belum terverifikasi karena kode tidak tampil konsisten pada akun Sandbox. Webhook publik belum diterapkan.

- Uji QRIS nyata di Sandbox lulus: checkout, gambar QR pembayaran dari Snap, pembayaran via simulator resmi, tombol Cek status pembayaran memperbarui bukti ke Lunas, dan kasir mengubah status ke Diproses. Pengujian awal menemukan render kode QR kadang kosong; pengulangan memuat tautan Snap untuk Order ID yang sama. Database dan salinan lokal uji dibersihkan. Webhook publik belum diuji.

- Checkout QRIS dan VA langsung mengarahkan Pesan Sekarang ke Snap Sandbox. URL kembali ke bukti dibentuk dari alamat_publik; status URL tidak mengubah pembayaran. Kegagalan Snap menampilkan bukti dengan tombol coba lagi, memakai pesanan yang sama. Uji database terpisah dan Chrome lulus untuk tampilan kode QR, pilihan VA, alur kasir, pengiriman ulang, kegagalan gateway, dan pemulihan. Data lokal uji dibersihkan.

- Webhook POST ?r=notifikasi-midtrans sudah diuji lokal tanpa sesi pelanggan. Aplikasi memvalidasi Signature Secret Key dan memakai GET Status Sandbox untuk memeriksa transaksi sebelum memperbarui pembayaran. QRIS dan BNI VA dibayar lewat simulator resmi; POST notifikasi bertanda tangan yang dikirim dari alat uji membuat keduanya Lunas dan dapat diproses kasir. Input tidak valid ditolak, notifikasi duplikat dan pending terlambat tidak mengubah waktu pelunasan, dan data lokal uji dibersihkan. Pengiriman langsung dari Midtrans belum diuji karena alamat HTTPS publik belum tersedia.

- Dasbor kasir dan pembaruan antrean otomatis menampilkan pesanan Baru yang Lunas paling atas, dari waktu pelunasan paling awal. Jika waktunya sama, ID pesanan menentukan urutan. Pesanan lain tetap tampil di bawah. Uji database terpisah mencakup QRIS, VA, bayar di kasir, perpindahan saat lunas, dan pengeluaran pesanan dari antrean siap saat diproses. Urutan tampilan tetap memberi kasir pilihan untuk menangani pengecualian. Database dan salinan uji dibersihkan.

- Snap Embedded disiapkan untuk QRIS dan VA di bukti pesanan. Jika midtrans_client_key Sandbox tersedia, checkout tetap di aplikasi dan memuat Snap.js memakai token transaksi. Jika Client Key belum diisi, alur Snap Redirect tetap tersedia. Uji Chrome 360 dan 390 piksel memakai pengganti Snap.js, dengan token dan tautan cadangan dari Sandbox sungguhan. Bayar di kasir tetap lulus. Tampilan komponen Midtrans sungguhan menunggu Client Key Sandbox lokal.

- Dashboard Sandbox pengguna menampilkan Client Key berawalan Mid-client-. Validasi lokal diperbarui untuk menerima format tersebut, sementara Server Key dan endpoint tetap Sandbox. Uji Snap Embedded resmi di Chrome lebar 390 piksel menampilkan gambar QRIS dan pilihan bank VA di dalam bukti pesanan pada alamat lokal. Tautan cadangan dan bayar di kasir tetap berfungsi. Salinan proyek dan database uji dibersihkan.

- Alur QRIS dan VA kini hanya memakai Snap Embedded; tombol keluar ke Midtrans dihapus. Kedua kunci Sandbox diperlukan sebelum metode digital ditawarkan. Coba lagi tampil saat pemuatan gagal dan mempertahankan Order ID. Uji Chrome 390 piksel memverifikasi QRIS dan VA resmi tampil pada URL aplikasi, token yang sama dipakai saat dicoba ulang, kegagalan Snap dapat dipulihkan dari bukti, dan bayar di kasir tetap berfungsi. Data lokal uji dibersihkan.

## Langkah berikutnya

- Siapkan hosting HTTPS, pasang URL notifikasi Sandbox ke rute notifikasi-midtrans, lalu uji webhook yang dikirim langsung oleh Midtrans.
- Jalankan skenario bersama pengguna baru dan catat hasil observasi.
