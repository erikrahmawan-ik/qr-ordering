# Product Requirements Document (PRD)

**Project:** Sistem Pemesanan Digital (QR Table Ordering) — Vion Coffee Karawang  
**Versi produk:** 1.0  
**Status:** Draft  
**Acuan:** SRS Final Project, versi 1.0, 30 November 2026

## 1. Ringkasan Eksekutif

Proyek ini bertujuan membangun aplikasi pemesanan berbasis web yang memungkinkan pelanggan Vion Coffee Karawang memesan makanan dan minuman secara mandiri melalui pemindaian kode QR pada meja outlet, tanpa instalasi aplikasi atau registrasi akun. Sistem mengenali nomor meja secara otomatis, menampilkan katalog dengan harga resmi outlet, menyediakan kustomisasi menu dan keranjang, serta meneruskan pesanan ke dasbor operasional outlet.

Sistem diharapkan mengurangi antrean kasir dan kesalahan pencatatan pesanan serta memudahkan staf dalam memverifikasi pembayaran, memproses pesanan, dan memperbarui statusnya. Admin dapat mengelola menu, harga, ketersediaan produk, QR meja, jadwal operasional, dan laporan penjualan.

**Dalam cakupan:** katalog, deteksi meja, Dine-in/Takeaway, varian dan catatan, keranjang, checkout, pembayaran sesuai konfigurasi, bukti dan status pesanan, dasbor kasir serta pengelolaan outlet.

**Di luar cakupan:** akuntansi tingkat lanjut, payroll, dan manajemen rantai pasok antar-gudang.

## 2. Tujuan Bisnis (Business Goals)

- Mempercepat pemesanan mandiri tanpa antre di kasir.
- Mengurangi kesalahan nomor meja dan pencatatan varian pesanan.
- Menyediakan informasi menu, harga outlet, dan ketersediaan produk secara transparan.
- Mempermudah penerimaan pesanan, verifikasi pembayaran, dan koordinasi kasir dengan dapur/barista.
- Menyediakan bukti transaksi, pelacakan status pesanan, dan laporan penjualan bagi pengelola outlet.

## 3. Target Audiens

| Pengguna | Karakteristik dan hak akses |
|---|---|
| Pelanggan | Pengunjung outlet dengan ponsel dan browser; dapat memesan tanpa akun (guest checkout), memilih menu, mengatur keranjang, membayar dan melihat status pesanan. |
| Kasir / Staf Outlet | Menerima notifikasi pesanan, memeriksa detail dan nomor meja, memverifikasi pembayaran di kasir, mencetak struk, serta memperbarui status pesanan. |
| Admin / Pemilik Outlet | Mengelola menu, harga, stok, QR meja, jadwal operasional, serta melihat laporan penjualan. |

## 4. Fitur & Struktur Halaman Utama

Empat kelompok fitur inti berikut memiliki prioritas High sebagaimana dinyatakan pada Bab 3 SRS. Prioritas individual dan fitur pendukung yang belum ditetapkan tidak diasumsikan sebagai keputusan final.

### A. Halaman katalog dan identifikasi meja

- Header berisi logo/nama Vion Coffee Karawang, status buka/tutup, jenis layanan dan indikator nomor meja.
- FR-001: Membaca parameter URL `source` dan `table` saat halaman dimuat.
- FR-002: Menetapkan Dine-in dan nomor meja otomatis jika `source=qr-code-table`.
- FR-003: Menampilkan identitas outlet dan nomor meja aktif.
- FR-004: Mempertahankan nomor meja hingga transaksi selesai atau keranjang dikosongkan.
- FR-005: Menampilkan seluruh menu aktif berdasarkan kategori melalui tab horizontal yang dapat digeser.
- FR-006: Menampilkan nama, harga outlet dalam Rupiah, foto jika tersedia, dan deskripsi singkat.
- FR-007: Menyediakan pencarian nama menu secara real-time serta pesan apabila menu tidak ditemukan.
- FR-008: Menandai produk habis dan mencegah produk tersebut ditambahkan ke keranjang.
- Menampilkan indikator loading saat katalog dimuat.

### B. Halaman detail produk dan keranjang

- FR-009: Memvalidasi pilihan varian wajib sebelum item ditambahkan (misalnya Hot/Ice).
- FR-010: Menyediakan catatan khusus per item.
- FR-011: Menghitung ulang subtotal item ketika add-ons berbayar dipilih.
- FR-012: Menambah, mengurangi kuantitas, dan menghapus item.
- FR-013: Menghitung total keranjang secara akurat setiap terjadi perubahan.
- Floating cart bar menampilkan jumlah item dan estimasi harga ketika keranjang tidak kosong.

### C. Halaman checkout, pembayaran dan konfirmasi

- FR-014: Meminta nama pemesan; kewajiban nomor WhatsApp mengikuti keputusan outlet (TBD). Data wajib dan format nomor telepon harus divalidasi.
- FR-015: Menampilkan subtotal, pajak/biaya layanan jika berlaku, serta total akhir.
- FR-016: Mendukung metode pembayaran yang diaktifkan outlet, seperti QRIS/Virtual Account dan/atau bayar di kasir (TBD).
- FR-017: Menghasilkan Order ID unik dan meneruskan rincian menu, varian, catatan, kuantitas, nomor meja, dan status pembayaran ke dasbor outlet secara real-time.
- FR-018: Menampilkan bukti/ringkasan pesanan setelah berhasil dikirim.
- Menampilkan instruksi pembayaran dan status pemrosesan; transaksi digital gagal atau kedaluwarsa dibatalkan otomatis dengan pemberitahuan.

### D. Dasbor kasir / staf outlet

- Notifikasi pesanan baru dan detail pesanan beserta nomor meja.
- Konfirmasi pembayaran di kasir, pencetakan struk dapur/barista, pembaruan status Diproses dan Selesai.
- Pembatalan oleh staf berwenang, disertai pencatatan void log untuk transaksi terkonfirmasi.

### E. Dasbor admin / pemilik outlet

- Pengelolaan kategori, menu, harga, varian dan ketersediaan produk (sold out).
- Pengelolaan dan pencetakan QR per meja.
- Pengaturan jadwal buka/tutup dan penerimaan pesanan otomatis sesuai jadwal.
- Laporan penjualan dan riwayat transaksi.

## 5. Alur Pengguna (User Flow)

### Pelanggan

1. Memindai QR meja melalui kamera ponsel; browser membuka URL dengan parameter `source=qr-code-table&table=4` (contoh Meja 4).
2. Sistem mengenali konteks meja dan menampilkan katalog. Jika URL tidak memuat nomor meja, pelanggan memilih Dine-in/Takeaway dan memasukkan nomor meja secara manual saat checkout untuk Dine-in.
3. Pelanggan mencari atau memilih menu, melengkapi varian wajib, catatan opsional dan kuantitas.
4. Pelanggan menambahkan item ke keranjang, meninjau pesanan, dan melanjutkan checkout.
5. Pelanggan mengisi identitas dan memilih metode pembayaran yang tersedia.
6. Sistem memvalidasi data dan membuat Order ID unik. Untuk pembayaran digital, sistem menampilkan instruksi pembayaran dan menerima status pelunasan dari gateway; untuk bayar di kasir, sistem menampilkan instruksi pembayaran di kasir.
7. Pesanan diteruskan ke dasbor outlet sesuai alur pembayaran yang berlaku. Pelanggan menerima bukti pesanan dan dapat melihat status pemrosesan.

### Kasir / staf

1. Menerima notifikasi dan membuka detail pesanan.
2. Memverifikasi pembayaran jika menggunakan metode bayar di kasir.
3. Mengubah status menjadi Diproses dan mencetak struk dapur/barista.
4. Setelah pesanan disajikan, mengubah status menjadi Selesai. Jika stok mendadak habis, melakukan pembatalan dan memberi tahu pelanggan.

### Admin

Mengelola data menu, harga, stok, QR meja dan jadwal operasional, serta meninjau laporan penjualan.

### Alur alternatif

- Parameter meja tidak valid: tampilkan peringatan atau minta konfirmasi ulang; aturan final TBD.
- Varian wajib belum dipilih, data checkout tidak valid, atau produk habis: cegah kelanjutan proses dan tampilkan pesan yang relevan.
- Pembayaran digital gagal/kedaluwarsa: batalkan transaksi dan beri tahu pelanggan.

## 6. Spesifikasi Teknis (Technical Specifications)

| Komponen | Ketentuan |
|---|---|
| Frontend | Aplikasi web dengan pendekatan SPA/PWA sesuai perspektif SRS; mobile-first, satu kolom pada ponsel, ramah sentuhan, berbahasa Indonesia. |
| Backend | Menangani sesi meja, katalog, validasi, keranjang, transaksi, pembayaran, status pesanan, dan komunikasi dengan dasbor outlet. |
| Database | Menyimpan data outlet, meja, kategori, menu, varian, pesanan, item pesanan, pembayaran dan riwayat transaksi. Keranjang menyimpan sesi dan item pilihan. DBMS belum ditentukan dalam SRS. |
| Integrasi platform | SRS menyebut Opaper sebagai platform POS, katalog dan laporan transaksi. Bentuk integrasi aktual perlu dikonfirmasi. |
| API | RESTful HTTP dengan format JSON; mekanisme pengiriman pesanan real-time harus mendukung dasbor outlet. |
| Infrastruktur | Cloud hosting; HTTPS dengan TLS 1.2 atau lebih baru. |
| Browser | Chrome, Safari, Samsung Internet, Firefox pada Android/iOS tanpa aplikasi native. |
| Perangkat | Ponsel/tablet berkamera untuk pelanggan; tablet/komputer POS dan printer termal untuk outlet. |
| Pembayaran | Payment gateway dan callback status pembayaran otomatis jika metode digital diaktifkan (TBD). |
| Notifikasi | WhatsApp API untuk struk digital bersifat opsional (TBD). |

**Usulan implementasi proyek mandiri (bukan ketentuan SRS):** HTML, CSS, JavaScript, PHP native tanpa framework, MySQL, dan Laragon untuk pengembangan lokal. Usulan ini mengikuti preferensi pengembangan sebelumnya. Integrasi Opaper dan penerapan cloud pada produksi masih perlu diputuskan; implementasi lokal bukan pengganti otomatis persyaratan integrasi SRS.

**Dokumentasi pengguna:** stiker QR dengan panduan Scan QR – Pilih Menu – Bayar; panduan digital kasir/admin (TBD).

## 7. Asumsi & Kendala

- Pelanggan memiliki ponsel berkamera, browser dan koneksi internet memadai.
- QR fisik sesuai nomor meja sebenarnya; ketersediaan sistem bergantung pada server cloud dan jaringan.
- Pembayaran digital bergantung pada gateway dan akun merchant yang didukung.
- Jika menggunakan Opaper, antarmuka dan transaksi mengikuti batasan platform.
- Harga wajib mengikuti harga resmi outlet, bukan harga mark-up aplikasi pesan-antar.

### Keputusan terbuka (TBD)

| ID | Keputusan yang diperlukan | Penanggung jawab |
|---|---|---|
| ISS-001 | Pay-first digital atau boleh bayar di kasir; metode pembayaran yang diaktifkan. | Manajemen outlet |
| ISS-002 | Nomor WhatsApp wajib atau opsional. | Manajemen outlet |
| ISS-003 | Pajak dan biaya layanan tambahan. | Manajemen outlet |
| ISS-004 | Daftar kategori, menu, harga dan varian aktual. | Admin outlet |
| ISS-005 | Penanganan nomor meja di luar kapasitas atau tidak valid. | Analis dan pengembang |

Seluruh isu di atas berstatus terbuka dalam SRS. Penyedia gateway, WhatsApp API, panduan operasional, dan versi/lokasi SOP outlet juga belum final.

## 8. Kriteria Penerimaan (Acceptance Criteria)

### A. Fungsional

| Acuan | Kriteria lulus |
|---|---|
| FR-001–004 | QR valid menetapkan Dine-in dan meja yang benar, menampilkan identitas outlet/meja, serta mempertahankan konteks selama sesi. Akses tanpa meja mendukung pilihan layanan dan input meja sesuai kebutuhan. |
| FR-005–008 | Katalog aktif tampil per kategori dengan informasi harga outlet; pencarian berfungsi, hasil kosong diberi pesan, dan produk habis tidak dapat dipesan. |
| FR-009–013 | Varian wajib tervalidasi, catatan tersimpan, add-ons dihitung, kuantitas dapat diubah dan item dihapus, serta total selalu sesuai rincian keranjang. |
| FR-014–016 | Identitas wajib tervalidasi, rincian tagihan transparan, dan metode pembayaran mengikuti konfigurasi outlet. |
| FR-017–018 | Order ID unik terbentuk, rincian pesanan lengkap diterima dasbor outlet, dan pelanggan melihat bukti pesanan. |
| UC-09/UC-10 | Kasir menerima notifikasi, mengonfirmasi pembayaran, mencetak struk, memperbarui status Diproses/Selesai, serta dapat membatalkan pesanan sesuai kewenangan. |
| SRS 2.3 dan Bab 6 | Admin dapat mengelola menu, harga, stok, QR meja, jadwal operasional dan laporan; status penerimaan mengikuti jadwal. |

### B. Nonfungsional

| ID | Kriteria lulus |
|---|---|
| NFR-001 | Katalog siap berinteraksi maksimal 3 detik untuk 95% permintaan pada koneksi 4G standar. |
| NFR-002 | Perubahan keranjang memberikan pembaruan visual kurang dari 500 ms. |
| NFR-003 | Pengiriman pesanan hingga konfirmasi maksimal 5 detik. |
| NFR-004 | Tombol Pesan Sekarang dinonaktifkan setelah klik pertama untuk mencegah transaksi ganda. |
| NFR-005 | Pesanan terkonfirmasi pembayaran tidak dapat hilang atau dihapus tanpa void log oleh staf berwenang. |
| NFR-006 | Identitas dan informasi transaksi dikirim melalui HTTPS. |
| NFR-007 | Parameter source dan table disanitasi untuk mencegah XSS. |
| NFR-008 | Nomor telepon hanya digunakan untuk identifikasi pesanan dan pengiriman bukti transaksi sesuai kebijakan privasi. |
| Usability | Pelanggan baru dapat menemukan menu, menambahkannya ke keranjang dan menyelesaikan pesanan tanpa bantuan dalam waktu kurang dari 3 menit. |
| Availability | Ketersediaan minimal 99,5% selama jam operasional outlet. |
| Compatibility | Tidak ada elemen terpotong pada lebar layar 360–430 px di Chrome Android dan Safari iOS. |
| Lokalisasi | Bahasa Indonesia dan format harga Rupiah dengan pemisah ribuan titik. |

Kriteria terkait TBD baru dapat difinalisasi setelah keputusan pemilik terkait tersedia. Kriteria di atas merupakan target penerimaan produk, bukan hasil pengujian yang telah dilakukan.

---

**Referensi:** Salinan SRS Final Project v1.0, Bab 1–6 dan Appendix B–C. Diagram use case, class, activity dan sequence pada Appendix B menjadi acuan alur dan model sistem; PRD ini tidak menggantikan spesifikasi teknis terperinci tersebut.
