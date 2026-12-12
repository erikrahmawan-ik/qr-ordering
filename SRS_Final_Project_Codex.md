**NOTE: This template is shareware downloaded from [www.processimpact.com](http://www.processimpact.com/). All shareware payments are donated to the Norm Kerth Benefit Fund to help a consultant who is disabled with a brain injury. Please visit <http://www.processimpact.com/norm_kerth.html> to make a shareware payment (\$10 suggested). Thank you!**

Software Requirements Specification

for

\<Sistem Pemesanan Digital\>

Version 1.0

Prepared by \<Melintino Siswoyo\>

\<organization\>

\<11.30.2026\>

eLearning versions of several popular Process Impact training seminars are available at [www.processimpact.com/elearning.shtml](http://www.processimpact.com/elearning.shtml), including “In Search of Excellent Requirements,” “Exploring User Requirements with Use Cases,” “Writing High-Quality Requirements,” “Software Inspections and Peer Reviews,” and “Project Management Best Practices”. Single-user and corporate-wide site licenses are both available.

<span id="__RefHeading___Toc26969053" class="anchor"></span>Table of Contents

Table of Contents [ii](#__RefHeading___Toc26969053)

Revision History [ii](#__RefHeading___Toc26969054)

1\. Introduction [1](#introduction)

1.1 Purpose [1](#purpose)

1.2 Document Conventions [1](#document-conventions)

1.3 Intended Audience and Reading Suggestions [1](#intended-audience-and-reading-suggestions)

1.4 Project Scope [1](#project-scope)

1.5 References [1](#references)

2\. Overall Description [2](#overall-description)

2.1 Product Perspective [2](#product-perspective)

2.2 Product Features [2](#product-features)

2.3 User Classes and Characteristics [2](#user-classes-and-characteristics)

2.4 Operating Environment [2](#operating-environment)

2.5 Design and Implementation Constraints [2](#design-and-implementation-constraints)

2.6 User Documentation [2](#user-documentation)

2.7 Assumptions and Dependencies [3](#assumptions-and-dependencies)

3\. System Features [3](#system-features)

3.1 System Feature 1 [3](#__RefHeading___Toc26969070)

3.2 System Feature 2 (and so on) [4](#__RefHeading___Toc26969071)

4\. External Interface Requirements [4](#external-interface-requirements)

4.1 User Interfaces [4](#user-interfaces)

4.2 Hardware Interfaces [4](#hardware-interfaces)

4.3 Software Interfaces [4](#software-interfaces)

4.4 Communications Interfaces [4](#communications-interfaces)

5\. Other Nonfunctional Requirements [5](#other-nonfunctional-requirements)

5.1 Performance Requirements [5](#performance-requirements)

5.2 Safety Requirements [5](#safety-requirements)

5.3 Security Requirements [5](#security-requirements)

5.4 Software Quality Attributes [5](#software-quality-attributes)

6\. Other Requirements [5](#other-requirements)

Appendix A: Glossary [5](#__RefHeading___Toc26969083)

Appendix B: Analysis Models [6](#__RefHeading___Toc26969084)

Appendix C: Issues List [6](#__RefHeading___Toc26969085)

<span id="__RefHeading___Toc26969054" class="anchor"></span>Revision History

### PANDUAN PENGISIAN — Revision History

Bagian ini mencatat siapa yang mengubah dokumen, kapan, alasan perubahan, dan nomor versi. Isi setiap kali ada revisi yang memengaruhi isi SRS. Contoh: Tim Analis \| 29 Oktober 2026 \| Penambahan kebutuhan penugasan teknisi \| 1.1. Jangan menyamakan versi dokumen dengan versi perangkat lunak.

| **Name** | **Date** | **Reason For Changes** | **Version** |
|----------|----------|------------------------|-------------|
|          |          |                        |             |
|          |          |                        |             |

# Introduction

## Purpose 

Dokumen Software Requirements Specification (SRS) ini mendefinisikan spesifikasi kebutuhan perangkat lunak untuk **Sistem Pemesanan Digital (QR Table Ordering)** versi 1.0. Sistem ini merupakan aplikasi pemesanan berbasis web yang diakses pelanggan melalui pemindaian kode QR di meja outlet untuk melakukan pemesanan langsung dengan harga outlet.

Dokumen ini disusun sebagai acuan bersama bagi pemilik usaha, analisis sistem, pengembang, penguji, dan staf operasional outlet dalam memahami, membangun, menguji, serta memvalidasi kebutuhan sistem.

## Document Conventions

Untuk menjaga konsistensi dan menghindar dari multitafsir selama proses pengembangan dan pengujian, dokumen ini menggunakan konvensi berikut:

- **Penomoran Kebutuhan:**

1.  FR-XXX : Kebutuhan Fungsional (Functional Requirements), contoh: FR-001.

2.  NFR-XXX : Kebutuhan Non-Fungsional (Non-Functional Requirements), contoh : NFR-001.

- **Kata Kunci Kewajiban:** Penggunaan kata **“harus”** menandakan persyaratan wajib yang bersifat mengikat dan dapat diuji.

- **Tingkat Prioritas:**

1.  **High:** Kebutuhan inti yang wajib tersedia agar alur pemesanan utama dapat berjalan.

2.  **Medium:** Kebutuhan penting yang mendukung kenyamanan operasional namun dapat dijadwalkan pada iterasi berikutnya.

3.  **Low:** Fitur tambahan atau peningkatan pengalaman pengguna.

> Catatan: Setiap kebutuhan fungsional memiliki tingkat prioritasnya masing-masing dan tidak otomatis diwariskan.

- **Penandaan Ketidakpastian:** Label TBD (To Be Determined) digunakan untuk informasi, aturan bisnis, atau spesifikasi teknis yang masih menunggu konfirmasi dari manajemen (Pemilik Usaha) atau penyedia platform dan dicatat pada Appendix C.

## Intended Audience and Reading Suggestions

Dokumen ini ditunjukan untuk beberapa kelompok pembaca dengan fokus bagian yang berbeda:

- **Pemilik Usaha & Manager Outlet:** Disarankan membaca **Bab 1** dan **Bab 2** untuk memastikan kesesuaian ruang lingkup bisnis, serta **Bab 3** untuk memvalidasi alur pemesanan dan aturan operasional.

- **Analis Sistem & Pengembang (Developer):** Disarankan membaca **Bab 2 hingga Bab 6** serta **Lampiran B** secara menyeluruh sebagai dasar perancangan arsitektur, basis data, dan antarmuka.

- **Penguji Perangkat Lunak:** Disarankan berfokus pada **Bab 3, Bab 4,** dan **Bab 5** untuk Menyusun skenario pengujian berdasarkan alur stimulus/respons dan kriteria penerimaan.

- **Staf Kasir & Barista/Dapur:** Disarankan meninjau Bab 2.3 (User Classes) dan Bab 3 untuk memahami bagaimana pesanan masuk dari meja pelanggan ke sistem operasional outlet.

## Project Scope

Saat ini, proses pemesanan konvensional di kedai kopi sering kali menimbulkan antrean di meja kasir pada jam sibuk serta risiko kesalahan pencatatan nomor meja atau varian menu. Sistem Pemesanan Digital dikembangkan untuk mendigitalisasi proses pemesanan mandiri (Self-service ordering) langsung dari meja pelanggan.

**Tujuan dan Manfaat Utama:**

- Mempercepat proses pemesanan pelanggan tanpa perlu mengantre di kasir.

- Mengidentifikasi nomor meja pelanggan secara otomatis dan akurat melalui parameter QR Code (table=X).

- Menyajikan katalog menu terkini beserta harga outlet secara transparan kepada pelanggan.

**Batasan Ruang Lingkup:**

- **Dalam Cakupan (In-Scope):** Akses katalog menu melalui web browser perangkat seluler, deteksi otomatis sumber akses ( qr-code-table ) dan nomor meja, pemilihan varian/catatan menu, manajemen keranjang pesanan, proses checkout, serta penerusan pesanan ke dasbor outlet.

- **Di Luar Cakupan (Out-of-Scope):** Manajemen akuntansi keuangan Perusahaan tingkat lanjut, penggajian karyawan (payroll), serta manajemen rantai pasok bahan baku (supply chain) antar-gudang.

## References

Referensi yang digunakan dalam penyusunan spesifikasi ini adalah sebagai berikut:

- \[REF-01\] Halaman Web Pemesanan Vion Coffee Karawang, Platform Opaper App, melalui URL:

\[https://www.opaper.app/vion_coffee?source=qr-code-table&table=4\]

.

- \[REF-02\] Software Requirements Specification Template, Process Impact (Karl E. Wiegers), versi 1.0 dengan Panduan Pengisian Akademik/Industri.

- \[REF-03\] Standar Operasional Prosedur (SOP) Pelayanan dan Pembayaran Outlet Vion Coffee Karawang, Manajemen Vion Coffee, versi \[TBD\], lokasi \[TBD\].

# Overall Description

## Product Perspective

Sistem Pemesanan Digital merupakan aplikasi berbasis web (Single Page Application / Progressive Web App) yang berjalan diatas infrastruktur platform point-of-sale (POS) dan pemesanan daring. Sistem ini berfungsi sebagai antarmuka depan (customer-facing storefront) yang terhubung langsung dengan sistem penerimaan pesanan di outlet.

Pelanggan tidak perlu mengunduh aplikasi tambahan; cukup memindai kode QR fisik yang tertempel dimeja untuk membuka halaman web khusus outlet yang membawa metadata lokasi meja.

## Product Features

Secara garis besar, fitur-fitur utama yang disediakan oleh sistem meliputi:

1.  Identifikasi Konteks Meja Otomatis: Membaca parameter URL dari kode QR untuk menetapkan jenis layanan (Dine-in) dan nomor meja pelanggan secara otomatis.

2.  Eksplorasi Katalog Menu: Menampilkan daftar kategori produk (kopi, non-kopi, makanan berat, makanan ringan, dll.), foto produk, deskripsi, harga outlet, serta status ketersediaan stok.

3.  Kustomisasi Item & Keranjang Belanja: Memungkinkan pelanggan memilih varian (misalnya: Hot/Ice, tingkat gula, ukuran), menambahkan catatan khusus, serta mengubah jumlah item dalam keranjang.

4.  Proses Checkout & Pembayaran: Mengumpulkan identitas pemesan (nama/nomor WhatsApp), menghitung rincian biaya (subtotal, pajak/biaya layanan jika ada), dan memfasilitasi pemilihan metode pembayaran (pembayaran digital/QRIS atau bayar dikasir).

5.  Konfirmasi & Pelacakan Status Pesanan: Menampilkan ringkasan transaksi yang berhasil dibuat beserta status pemrosesan pesanan oleh outlet.

## User Classes and Characteristics

Pengguna sistem diklasifikasikan kedalam tiga kelompok utama berdasarkan peran dan hak aksesnya:

| Kelas Pengguna                       | Deskripsi & Karakteristik                                                                                                                                                                        | Hak Akses & Aktivitas Utama                                                                                                                                      |
|--------------------------------------|--------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| Pelanggan Outlet (Customer)          | Pengunjung Outlet dengan tingkat literasi digital beragam; mengakses sistem menggunakan ponsel pintar (smartphone) melalui browser tanpa perlu registrasi akun terlebih dahulu (guest checkout). | Melihat menu, memfilter kategori, menyesuaikan varian pesanan, mengelola keranjang, mengisi data pemesan, melakukan pembayaran, dan melihat bukti pesanan.       |
| Kasir / Staf Outlet (Outlet Staff)   | Karyawan operasional di Outlet yang terlatih menggunakan sistem POS/dasbor pesanan.                                                                                                              | Menerima notifikasi pesanan masuk beserta nomor mejanya, memverifikasi pembayaran (khususnya tunai/kasir), memperbarui status pesanan, dan mencetak struk dapur. |
| Admin / Pemilik Outlet (Store Owner) | Pengelola outlet yang memiliki wewenang penuh atas konfigurasi toko digital.                                                                                                                     | Mengelola daftar menu, mengatur harga outlet, memperbarui ketersediaan stok (sold out), mencetak kode QR per meja, dan melihat laporan penjualan.                |

## Operating Environment

- Sisi Klien (Client-Side): Sistem harus dapat berjalan dengan baik pada browser web seluler modern (Google Chrome, Safari, Samsung Internet, Mozilla Firefox) pada sistem operasi Android dan iOS tanpa memerlukan instalasi aplikasi nativa.

- Sisi Server & Infrastruktur: Dihosting pada infrastruktur cloud yang dikelola oleh platform.

- Jaringan: Membutuhkan koneksi internet seluler atau Wi-Fi lokal yang stabil agar dapat memuat aset gambar menu dan mengirim transaksi secara real-time.

## Design and Implementation Constraints

- Ketergantungan Platform: Antarmuka dan alur transaksi mengikuti arsitektur dan batasan kustomisasi yang disediakan oleh ekosistem platform.

- Bahasa Antarmuka: Bahasa utama yang digunakan pada antarmuka pelanggan adalah Bahasa Indonesia yang komunikatif dan sesuai dengan target pasar lokal.

- Desain Mobile-First: Karena titik masuk utama sistem adalah pemindaian kode QR melalui kamera ponsel di meja, tata letak antarmuka wajib dioptimalkan untuk layer vertical ponsel (responsive mobile-first design).

- Kebijakan Harga: Harga yang ditampilkan pada halaman pemesanan ini harus sesuai dengan harga resmi di outlet (“Pesan Dengan Harga Outlet Disini”), bukan harga mark-up aplikasi pesan-antar pihak ketiga.

## User Documentation

- Panduan Singkat Pelanggan (Table Tent / Sticker QR): Instruksi visual singkat (3 langkah: Scan QR $\rightarrow$ Pilih Menu $\rightarrow$ Bayar) yang dicetak Bersama kode QR disetiap meja outlet.

- Panduan Operasional Kasir & Admin: Dokumentasi digital (PDF/Pusat bantuan daring) mengenai cara memproses pesanan masuk dari QR meja dan mengelola ketersediaan menu \[TBD\].

## Assumptions and Dependencies

- Asumsi (A-01): Pelanggan yang memindai kode QR memiliki perangkat ponsel pintar yang dilengkapi kamera pemindai QR, browser aktif, serta koneksi internet memadai.

- Asumsi (A-02): Kode QR yang terpasang pada setiap meja fisik di Outlet memiliki parameter URL (table=X) yang sesuai dengan nomor meja sebenarnya di area outlet.

- Ketergantungan (D-01): Ketersediaan layanan dan waktu aktif (uptime) server sepenuhnya bergantung pada infrastruktur cloud Pengelola Aplikasi.

- Ketergantungan (D-02): Pembayaran non-tunai (seperti QRIS atau e-wallet) bergantung pada integrasi payment gateway pihak ketiga yang terhubung dengan akun merchant Outlet \[TBD\].

# System Features

## Deteksi Konteks Meja dan Inisialisasi Sesi Pemesanan

### Description and Priority

### *Fitur ini memungkinkan sistem mengenali secara otomatis bahwa pelanggan mengakses halaman pemesanan melalui pemindaian QR meja serta menangkap nomor meja yang bersangkutan (contoh: source=qr-code-table&table=4).*

***Prioritas: High** (Esensial untuk memastikan pesanan dikirim ke meja yang tepat tanpa input manual yang rentan kesalahan).*

### *Stimulus/Response Sequences*

### *Alur Normal:*

1.  *Pelanggan memindai kode QR yang tertera pada Meja 4 di Outlet.*

2.  *Browser membuka URL*

*\[https://www.opaper.app/vion_coffee?source=qr-code-table&table=4\]*

*(<https://www.opaper.app/vion_coffee?source=qr-code-table&table=4>)*

3.  *Sistem memprasing parameter source dan table dari URL.*

4.  *Sistem menampilkan halaman toko “Vion Coffe, Karawang” dengan indicator tipe pesanan Dine-in dan informasi “Meja 4” tersimpan pada sesi pemesanan pelanggan.*

***Alur Alternatif / Kesalahan:***

- *Jika pelanggan mengakses URL utama*

*\[https://www.opaper.app/vion_coffee\]*

*(https://www.opaper.app/vion_coffee)*

*Tanpa parameter table, sistem tetap memuat katalog menu dan meminta pelanggan memilih jenis layanan (Dine-in / Takeaway) serta mengisi nomor meja secara manual saat checkout.*

- *Jika parameter table berisi nilai tidak valid (misalnya karakter acak atau nomor meja tidak terdaftar), sistem menampilkan peringatan atau meminta konfirmasi ulang nomor meja kepada pelanggan \[TBD\].*

### Functional Requirements

- ***FR-001:** Sistem harus dapat membaca parameter source dan table dari string kueri URL saat halaman pertama kali dimuat.*

- ***FR-002:** Sistem harus otomatis menetapkan mode pemesanan menjadi Dine-in dan mengikat nomor meja sesuai nilai parameter table apabila parameter source=qr-code-table terdeteksi.*

- ***FR-003:** Sistem harus menampilkan identitas outlet ("Vion Coffee, Karawang") beserta informasi nomor meja aktif pada antarmuka pemesanan agar dapat diverifikasi oleh pelanggan.*

- ***FR-004:** Sistem harus mempertahankan informasi nomor meja selama sesi belanja berlangsung hingga transaksi selesai atau keranjang dikosongkan.*

##  Penjelajahan Katalog Menu dan Pencarian Produk

### Description and Priority

*Fitur ini menyajikan daftar lengkap menu minuman dan makanan Vion Coffee yang dikelompokkan berdasarkan kategori, lengkap dengan harga outlet dan status ketersediaan stok.*

***Prioritas: High.***

### Stimulus/Response Sequences

***Alur Normal:***

1.  *Setelah halaman selesai dimuat, sistem menampilkan daftar kategori menu dan produk unggulan.*

2.  *Pelanggan menggulir halaman, memilih tab kategori tertentu (Misalnya Coffee, Non-Coffee, Snacks), atau mengetik kata kunci pada bilah pencarian.*

3.  *Sistem menyaring dan menampilkan daftar menu yang sesuai beserta nama item. Gambar, deskripsi singkat, dan harga outlet.*

***Alur Kesalahan:***

- *Jika kata kunci pencarian tidak cocok dengan menu apa pun, sistem menampilkan pesan informatif bahwa menu tidak ditemukan.*

- *Jika suatu item ditandai habis (Out of Stock) oleh admin outlet, sistem menampilkan label “Habis” dan menonaktifkan tombol tambah ke keranjang untuk item tersebut.*

### Functional Requirements

- ***FR-005:** Sistem harus menampillkan seluruh menu aktif Outlet yang dikelompokkan berdasarkan kategori produk.*

- ***FR-006:** Sistem harus menampilkan informasi nama produk, harga outlet dalam mata uang Rupiah (IDR), foto produk (jika tersedia), dan deskripsi singkat pada setiap kartu menu.*

- ***FR-007:** Sistem harus menyediakan fitur pencarian menu berdasarkan nama produk secara real-time.*

- ***FR-008:** Sistem harus mencegah pelanggan memilih produk yang berstatus tidak tersedia atau stok habis (Sold Out).*

## Kustomisasi Menu dan Pengelolaan Keranjang Belanja (Cart)

### Description and Priority

*Fitur ini memungkinkan pelanggan memilih opsi tambahan/varian pada suatu menu (Seperti suhu penyajian atau add-ons), menuliskan catatan khusus, serta mengatur kuantitas item sebelum pembayaran.*

***Prioritas: High.***

### Stimulus/Response Sequences

***Alur Normal:***

1.  *Pelanggan menekan salah satu item menu yang tersedia.*

2.  *Sistem menampilkan rincian produk beserta pilihan varian wajib/opsional dan kolom catatan (notes).*

3.  *Pelanggan memilih varian yang diinginkan, menentukan kuantitas, lalu menekan tombol “Tambah ke Keranjang”.*

4.  *Sistem memperbarui ringkasan jumlah item dan total harga sementara pada bilah keranjang di bagian bawah layer.*

5.  *Pelanggan membuka halaman keranjang untuk meninjau ulang pesanan, menambah/mengurangi kuantitas, atau menghapus item.*

***Alur Kesalahan:***

- *Jika pelanggan belum memilih varian yang bersifat wajib (misalnya pilihan Hot atau Ice), sistem menonaktifkan tombol konfirmasi atau menampilkan pesan peringatan untuk melengkapi pilihan wajib tersebut.*

### Functional Requirements

- ***FR-009:** Sistem harus mewajibkan pelanggan memilih opsi varian yang ditandai sebagai required sebelum item dapat dimasukan ke keranjang.*

- ***FR-010:** Sistem harus menyediakan kolom teks bebas bagi pelanggan untuk menambahkan catatan khusus per item (contoh: “less ice”, “gula terpisah” “extra sugar”).*

- ***FR-011:** Sistem harus menghitung ulang subtotal harga item secara otomatis apabila pelanggan memilih opsi tambahan (add-ons) yang memiliki biaya ekstra.*

- ***FR-012:** Pelanggan harus dapat menambahkan kuantitas, mengurangi kuantitas, atau menghapus item langsung dari halaman keranjang belanja.*

- ***FR-013:*** *Sistem harus menghitung total keseluruhan harga keranjang secara akurat setiap kali terjadi perubahan item atau kuantitas.*

## Proses Checkout, Pembayaran, dan Pengiriman Pesanan

### Description and Priority

*Fitur ini memproses penyelesaian transaksi pelanggan dengan mengumpulkan data pemesan yang diperlukan, menampilkan rincian tagihan akhir, memproses metode pembayaran yang dipilih, dan mengirimkan data pesanan ke outlet.*

***Prioritas: High.***

### Stimulus/Response Sequences

***Alur Normal:***

1.  *Pelanggan menekan tombol “Lanjut ke Pembayaran / Checkout” pada halaman keranjang.*

2.  *Sistem menampilkan formulir ringkasan pesanan, nomot meja (terisi otomatis dari QR), kolom identitas pemesan (Nama & Nomor WhatsApp), serta pilihan metode pembayaran.*

3.  *Pelanggan mengisi identitas pemesanan dan memilih metode pembayaran (misalnya QRIS atau bayar di kasir).*

4.  *Pelanggan menekan tombol “Pesan Sekarang”.*

5.  *Sistem memvalidasi kelengkapan data, membuat nomor pesanan unik (Order ID), dan menampilkan halaman instruksi pembayaran atau struk konfirmasi pesanan.*

***Alur Kesalahan:***

- *Jika (seperti Nama Pemesan atau Nomor WhatsApp) kosong atau format nomor telepon tidak valid, sistem menolak pengiriman pesanan dan menyoroti kolom yang harus diperbaiki.*

- *Jika pembayaran digital (QRIS) gagal atau melewati batas waktu (expired), sistem membatalkan transaksi secara otomatis dan memberi tahu pelanggan.*

### Functional Requirements

- ***FR-014:** Sistem harus mewajibkan pengisian identitas pemesan (minimal Nama Pemesan; Nomor WhatsApp bersifat \[TBD\] wajib/opsional sesuai konfigurasi outlet) sebelum pesanan diproses.*

- ***FR-015:** Sistem harus menampilkan rincian biaya secara transparan meliputi subtotal pesanan, biaya tambahan/pajak (jika diberlakukan outlet), dan total akhir yang harus dibayar.*

- ***FR-016:** Sistem harus mendukung metode pembayaran yang diaktifkan oleh Outlet (antara lain pembayaran digital QRIS/Virtual Account dan/atau pembayaran langsung di kasir) \[TBD\].*

- ***FR-017:** Sistem harus menghasilkan kode referensi pesanan (Order ID) yang unik dan meneruskan rincian pesanan (daftar menu, varian, catatan, kuantitas, nomor meja, dan status bayar) ke sistem penerima pesanan outlet secara real-time.*

- ***FR-018:*** *Sistem harus menampilkan halaman bukti/ringkasan pesanan kepada pelanggan setelah pesanan berhasil dikirimkan.*

# External Interface Requirements

## User Interfaces

- **Antarmuka Pelanggan (Web Mobile):**

1.  Menggunakan tata letak satu kolom (single-column mobile layout) yang ramah sentuhan jari (touch-friendly).

2.  Header Toko: Menampilkan logo/nama Outlet, Status operasional toko (Buka/Tutup), dan badge indicator nomor meja (contoh: Meja 4).

3.  Navigasi Kategori: Tab Horizontal yang dapat digeser (scrollable) dibagian atas untuk berpindah antar-kategori dengan cepat.

4.  Floating Cart Bar: Tombol melayang dibagian bawah layer yang menampilkan jumlah total item dan estimasi total harga saat keranjang tidak kosong.

5.  Indikator Pemrosesan: Menampilkan layer muat (loading indicator, seperti transisi “Tunggu Sebentar”) saat aplikasi sedang mengambil data katalog dari server.

## Hardware Interfaces

- Perangkat Pelanggan: Ponsel pintar (smartphone) atau tablet dengan layer sentuh dan kamera untuk memindai kode QR. Tidak diperlukan perangkat keras khusus tambahan di sisi pelanggan.

- Perangkat Outlet (Kasir/Bar): Perangkat tablet, computer kasir (POS terminal), dan printer termal (Thermal receipt printer) untuk menerima pesanan dan mencetak struk dapur/pelanggan.

## Software Interfaces

- ***Platform Opaper App:** Sistem berjalan sebagai modul toko daring di dalam ekosistem Opaper (opaper.app) yang terintegrasi dengan basis data produk, manajemen pesanan, dan laporan transaksi Opaper.*

- ***Layanan Payment Gateway:** Terhubung dengan penyedia gerbang pembayaran digital yang didukung Opaper untuk memproses transaksi QRIS/e-wallet dan menerima callback status pelunasan secara otomatis \[TBD\].*

- ***Layanan Pesan / WhatsApp API (Opsional):** Jika diaktifkan oleh platform, sistem dapat mengirimkan ringkasan struk digital ke nomor WhatsApp pelanggan \[TBD\].*

## Communications Interfaces

- **Protokol Jaringan:** Seluruh pertukaran data antara browser pelanggan dan server Opaper harus menggunakan protokol komunikasi terenkripsi **HTTPS (TLS 1.2 atau lebih baru)**.

- **Format Pertukaran Data:** Komunikasi API antara antarmuka web (frontend) dan layanan backend menggunakan format JSON melalui protokol RESTful HTTP.

# Other Nonfunctional Requirements

## Performance Requirements

- **NFR-001 (Waktu Muat Awal):** Pada koneksi internet seluler 4G standar, halaman katalog utama Outlet harus selesai dimuat dan siap berinteraksi dalam waktu maksimal **3 detik** untuk 95% permintaan.

- **NFR-002 (Respons Interaksi Keranjang):** Penambahan atau pengurangan item di keranjang belanja harus memberikan pembaruan visual pada antarmuka dalam waktu kurang dari **500 milidetik //coba selipin algoritma untuk DAA**.

- **NFR-003 (Kecepatan Pengiriman Pesanan):** Proses pengiriman data pesanan dari saat pelanggan menekan tombol "Pesan Sekarang" hingga munculnya konfirmasi pesanan harus selesai dalam waktu maksimal **5 detik**.

## Safety Requirements

- **NFR-004 (Pencegahan Pesanan Ganda / Double Submission):** Sistem harus menonaktifkan tombol pengiriman pesanan sesaat setelah ditekan pertama kali untuk mencegah terbentuknya dua transaksi ganda akibat ketukan tidak sengaja atau latensi jaringan pelanggan.

- **NFR-005 (Integritas Data Transaksi):** Pesanan yang sudah masuk dan terkonfirmasi pembayarannya tidak boleh hilang atau terhapus secara sepihak tanpa pencatatan pembatalan (void log) oleh staf berwenang di kasir.

## Security Requirements

- **NFR-006 (Enkripsi Transmisi Data):** Seluruh data identitas pelanggan dan informasi transaksi pembayaran wajib dikirimkan melalui saluran HTTPS yang aman.

- **NFR-007 (Validasi Parameter Meja):** Sistem harus melakukan sanitasi terhadap nilai parameter URL (source dan table) untuk mencegah serangan injeksi skrip lintas situs (Cross-Site Scripting / XSS).

- **NFR-008 (Perlindungan Privasi Pelanggan):** Data nomor telepon/WhatsApp pelanggan hanya digunakan untuk keperluan identifikasi pesanan dan pengiriman bukti transaksi sesuai kebijakan privasi platform.

## Software Quality Attributes

- **Usability (Kemudahan Penggunaan):** Pelanggan baru yang belum pernah menggunakan sistem ini harus dapat menemukan menu, memasukkannya ke keranjang, dan menyelesaikan pesanan tanpa bantuan staf dalam waktu kurang dari **3 menit**.

- **Availability (Ketersediaan Layanan):** Sistem pemesanan Digital harus tersedia minimal **99,5%** selama jam operasional harian Outlet.

- **Compatibility (Kompatibilitas):** Antarmuka harus tampil proporsional tanpa elemen terpotong pada layar ponsel dengan lebar mulai dari 360px hingga 430px pada browser Chrome (Android) dan Safari (iOS).

# Other Requirements

- **Lokalisasi & Mata Uang:** Seluruh nominal harga pada aplikasi wajib ditampilkan dalam format mata uang Rupiah Indonesia (Rp) dengan pemisah ribuan titik sesuai kaidah penulisan di Indonesia.

- **Jam Operasional Outlet:** Sistem harus dapat menyesuaikan status penerimaan pesanan secara otomatis berdasarkan jadwal buka-tutup outlet yang diatur oleh admin.

<span id="__RefHeading___Toc26969083" class="anchor"></span>Appendix A: Glossary

- **Checkout:** Tahap akhir proses pemesanan di mana pelanggan mengonfirmasi rincian pesanan, mengisi data diri, dan memilih metode pembayaran.

- **Opaper App:** Platform perangkat lunak berbasis cloud yang menyediakan layanan kasir digital (POS) dan sistem pemesanan Digital (web ordering) bagi pelaku usaha kuliner.

- **QR Table Ordering:** Metode pemesanan mandiri di mana pelanggan memindai kode QR khusus yang terpasang di meja untuk membuka katalog menu yang terhubung langsung dengan nomor meja tersebut.

- **QRIS (Quick Response Code Indonesian Standard):** Standar kode QR pembayaran nasional di Indonesia yang memungkinkan pembayaran dari berbagai aplikasi dompet digital dan mobile banking.

- **SRS (Software Requirements Specification):** Dokumen spesifikasi kebutuhan perangkat lunak yang menjelaskan perilaku fungsional dan non-fungsional suatu sistem secara lengkap.

- **TBD (To Be Determined):** Penanda bagi informasi atau aturan bisnis yang masih menunggu konfirmasi atau keputusan final dari pemangku kepentingan.

<span id="__RefHeading___Toc26969084" class="anchor"></span>Appendix B: Analysis Models

> Catatan versi Markdown untuk Codex: keenam gambar UML asli dikonversi menjadi tabel, daftar relasi, dan kode Mermaid yang dapat dibaca sebagai teks. Model ini adalah acuan konseptual, bukan keputusan implementasi tambahan. Seluruh ketentuan TBD tetap terbuka.

1.  **Use Case Diagram**

Diagram ini menggambarkan batas sistem (System Boundary), aktor yang berinteraksi, serta hubungan antar Use Case (\<\<include\>\> , \<\<extend\>\> , dan generalization).

#### Representasi tekstual Use Case Diagram

Batas sistem: Sistem Pemesanan Digital. Aktor eksternal dan asosiasi:

| Aktor | Use case |
|---|---|
| Pelanggan (Meja / Dine-in) | UC-01, UC-02, UC-03, UC-04, UC-08 |
| Kasir / Staf Outlet | UC-07, UC-09, UC-10 |
| Admin / Owner | UC-11; generalisasi dari Kasir / Staf Outlet |
| Payment Gateway (QRIS / E-Wallet) | UC-06 |

| ID | Nama |
|---|---|
| UC-01 | Scan QR & Deteksi Konteks Meja |
| UC-02 | Jelajahi & Cari Katalog Menu |
| UC-03 | Kustomisasi Item & Kelola Keranjang |
| UC-04 | Checkout & Isi Identitas Pemesan |
| UC-05 | Pilih Metode Pembayaran |
| UC-06 | Bayar Digital (QRIS / E-Wallet) |
| UC-07 | Bayar di Kasir |
| UC-08 | Lihat Bukti & Status Pesanan |
| UC-09 | Terima Notifikasi & Detail Pesanan |
| UC-10 | Konfirmasi Bayar & Update Status Pesanan |
| UC-11 | Kelola Menu, Harga & Stok (Sold Out) |

Relasi UML:
- UC-04 --include--> UC-05.
- UC-04 --include--> UC-09.
- UC-06 --extend--> UC-05.
- UC-07 --extend--> UC-05.
- Admin / Owner --generalization--> Kasir / Staf Outlet.
- UC-06 berasosiasi dengan Payment Gateway.



2.  **Use Case Description (Spesifikasi Use Case)**

Berikut adalah rincian skenario untuk use case utama pada Sistem Pemesanan Digital

1.  **UC-01: Scan QR & Deteksi Konteks Meja**

- **Aktor Utama**: Pelanggan

- **Deskripsi Singkat**: Sistem membaca parameter URL dari kode QR yang dipindai pelanggan dimeja untuk menetapkan mode layanan Dine-in dan nomor meja secara otomatis.

- **Prakondisi**: Pelanggan berada di meja Outlet yang memiliki stiker/kartu QR aktif dan perangkat terhubung ke internet.

- **Alur Utama (Basic Flow):**

1.  Pelanggan memindai kode QR pada meja (contoh: Meja 4) menggunakan kamera ponsel.

2.  Browser membuka URL

\[https://www.opaper.app/vion_coffee?source=qr-code-table&table=4\](https://www.opaper.app/vion_coffee?source=qr-code-table&table=4)

3.  Sistem memparsing parameter source dan table dari kueri URL.

4.  Sistem menampikan halaman toko “apaanamanyanyak” dengan status Dine-in dan indicator “Meja 4”.

- **Alur Alternatif / Eksepsi (Alternative / Exception Flow):**

- **A1 (Akses tanpa parameter meja):** Pelanggan membuka URL utama tanpa table=X. Sistem tetap memuat katalog menu dan meminta pelanggan memilih tipe layanan serta mengisi nomor meja pada saat checkout.

- **Pascakondisi:** Sesi belanja aktif dengan identitas nomor meja tersimpan.

  1.  **UC-03: Kustomisasi Item & Kelola Keranjang**

<!-- -->

- **Aktor Utama:** Pelanggan

- **Deskripsi Singkat:** Pelanggan memilih varian menu, menuliskan catatan khusus, serta mengatur jumlah item di dalam keranjang belanja.

- **Prakondisi (Preconditions):** Halaman katalog menu Vion Coffee sudah termuat dan item menu berstatus tersedia (in stock).

- **Alur Utama (Basic Flow):**

1.  Pelanggan memilih salah satu item menu dari katalog.

2.  Sistem menampilkan detail menu beserta pilihan varian (misal: Hot/Ice, ukuran) dan kolom catatan.

3.  Pelanggan memilih varian wajib, menambahkan catatan (opsional), menentukan kuantitas, lalu menekan **"Tambah ke Keranjang"**.

4.  Sistem menghitung subtotal item dan memperbarui ringkasan pada floating cart bar.

5.  Pelanggan membuka halaman keranjang untuk meninjau, mengubah kuantitas, atau menghapus item.

- **Alur Alternatif / Eksepsi (Alternative / Exception Flow):**

- **E1 (Varian wajib belum dipilih):** Sistem menonaktifkan tombol konfirmasi atau menampilkan pesan peringatan agar pelanggan melengkapi pilihan varian wajib terlebih dahulu.

- **Pascakondisi (Postconditions): Keranjang belanja menyimpan daftar item terpilih beserta total estimasi harga sementara.**

  1.  **UC-04: Checkout & Isi Identitas Pemesan**

<!-- -->

- **Aktor Utama:** Pelanggan (melibatkan Kasir dan Payment Gateway)

- **Deskripsi Singkat:** Pelanggan menyelesaikan pesanan dengan mengisi data pemesan, memilih metode pembayaran, dan mengirimkan pesanan ke sistem kasir outlet.

- **Prakondisi (Preconditions):** Keranjang belanja berisi minimal 1 item menu yang tersedia.

- **Alur Utama (Basic Flow):**

1.  Pelanggan menekan tombol **“Checkout”** dari halaman keranjang.

2.  Sistem menampilkan ringkasan pesanan, nomor meja otomatis, kolom Nama Pemesan & Nomor WhatsApp, serta opsi metode pembayaran (\<\<include\>\> UC-05).

3.  Pelanggan melengkapi identitas diri, memilih metode pembayaran (Qris atau Bayar di Kasir), dan menekan **“Pesan Sekarang”.**

4.  Sistem memvalidasi data, membuat Order IDE unik, dan memproses pembayaran sesuai metode terpilih (\<\<extend\>\> UC-06 atau UC-07).

5.  Sistem mengirimkan notifikasi pesanan baru ke dasbor kasir (\<\<include\>\> UC-09) dan menampilkan halaman bukti pesanan kepada pelanggan.

- **Alur Alternatif / Eksepsi (Alternative / Exception Flow):**

- **E1 (Data wajib kosong):** Sistem menolak pengiriman dan menyoroti kolom Nama/No. WhatsApp yang harus diisi.

- **E2 (Pembayaran QRIS kedaluwarsa):** Jika pelanggan tidak membayar hingga batas waktu habis, sistem membatalkan pesanan secara otomatis.

- **Pascakondisi (Postconditions):** Pesanan tercatat di basis data dengan Order IDE unik dan diteruskan ke outlet.

  1.  **UC-10: Konfirmasi Bayar & Update Status Pesanan**

<!-- -->

- **Aktor Utama:** Kasir / Staf Outlet

- **Deskripsi Singkat:** Kasir memverifikasi pembayaran (khusus metode bayar di kasir) dan memperbarui tahapan pemrosesan pesanan hingga disajikan ke meja pelanggan.

- **Prakondisi (Preconditions):** Pesanan baru dari pelanggan telah masuk ke dasbor POS outlet.

- **Alur Utama (Basic Flow):**

1.  Kasir melihat pesanan masuk beserta nomor meja pada dasbor POS.

2.  Jika metode adalah Bayar di Kasir, kasir menerima pembayaran dari pelanggan dan mengonfirmasi status lunas.

3.  Kasir mengubah status pesanan menjadi **"Diproses"** dan mencetak struk dapur/barista.

4.  Setelah minuman/makanan siap dan diantar ke meja, kasir mengubah status pesanan menjadi **"Selesai"**.

- **Alur Alternatif / Eksepsi (Alternative / Exception Flow):**

- **A1 (Pembatalan pesanan):** Jika stok bahan baku mendadak habis, kasir mengubah status menjadi **“Dibatalkan”** dan menginformasikan pelanggan di meja.

- **Pascakondisi (Postconditions):** Status Pesanan diperbarui dan riwayat transaksi tersimpan dalam laporan penjualan.

3.  **Class Diagram**

Diagram ini memodelkan struktur kelas objek, atribut, metode, serta relasi antar-komponen pada Sistem Pemesanan Digital.

#### Representasi Class Diagram (Mermaid)

```mermaid
classDiagram
    class Outlet {
        -String outletID
        -String namaOutlet
        -Boolean statusBuka
        +cekStatusOperasional() Boolean
    }
    class Meja {
        -String mejaID
        -int nomorMeja
        -String qrUrl
        -Boolean statusAktif
        +parseParameterUrl(String url) int
    }
    class KategoriMenu {
        -String kategoriId
        -String namaKategori
        -int urutanTampil
        +getDaftarMenu() List~Menu~
    }
    class Pesanan {
        -String orderID
        -String namaPemesan
        -Int noWhatsApp
        -String tipeLayanan
        -Int nomorMeja
        -Decimal subtotal
        -Decimal pajakBiaya
        -Decimal totalBayar
        -String statusPesanan
        -DateTime waktuPesan
        +buatPesanan() String
        +ubahStatus(String statusBaru) void
    }
    class Keranjang {
        -String sessionId
        -int nomorMeja
        -Decimal totalSementara
        +tambahItem(ItemPesanan item) void
        +ubahKuantitas(String itemId, Int qty) void
        +hapusItem(String itemId) void
        +hitungTotal() Decimal
    }
    class Pembayaran {
        -String paymentId
        -String metodeBayar
        -Decimal nominal
        -String statusBayar
        -String kodeQris
        -DateTime waktuLunas
        +prosesPembayaran() Boolean
        +verifikasiCallback() void
    }
    class ItemPesanan {
        -String itemId
        -Int kuantitas
        -Decimal hargaSatuan
        -String catatanKhusus
        -Decimal subtotalItem
        +hitungSubtotal() Decimal
    }
    class Menu {
        -String menuId
        -String namaMenu
        -String deskripsi
        -Decimal hargaOutlet
        -string fotoUrl
        -Boolean isSoldOut
        +getVarian() List~VarianMenu~
    }
    class VarianMenu {
        -String varianId
        -String namaGrup
        -String namaOpsi
        -Decimal hargaTambahan
        -Boolean isRequired
    }
    Outlet "1" *-- "1..*" Meja : memiliki
    Outlet "1" *-- "1..*" KategoriMenu : mengelola
    Meja "1" -- "0..*" Pesanan : asal pesanan
    KategoriMenu "1" o-- "1..*" Menu : mengelompokkan
    Pesanan "1" -- "1" Pembayaran : dibayar melalui
    Pesanan "1" *-- "1..*" ItemPesanan : terdiri dari
    Keranjang "1" o-- "0..*" ItemPesanan : menampung
    ItemPesanan "0..*" --> "1" Menu : merujuk pada
    Menu "1" *-- "0..*" VarianMenu : memiliki opsi
```

Catatan konversi: tipe data konseptual mengikuti diagram asli (termasuk `noWhatsApp: Int`). Ini bukan skema SQL final. Saat merancang basis data, diskusikan tipe nomor telepon yang menjaga nol awal dan kode negara, serta hubungan meja untuk Takeaway dan penyimpanan pilihan varian item. Jangan menetapkan perubahan model sebelum disepakati.



4.  ***Activity Diagram***

*Diagram ini menggambarkan alur aktivitas pararel dan percabangan keputusan (Decision nodes) antara pelanggan, sistem, layanan pembayaran, serta kasir/barista di outlet.*

#### Representasi Activity Diagram (Mermaid)

```mermaid
flowchart TD
    A([Mulai]) --> B["Pelanggan: scan QR pada meja"]
    B --> C["Pelanggan: buka URL web di browser"]
    C --> D["Sistem: parsing parameter URL"]
    D --> E["Sistem: tetapkan Dine-in dan nomor meja"]
    E --> F["Sistem: tampilkan katalog harga outlet"]
    F --> G["Pelanggan: pilih kategori atau cari menu"]
    G --> H["Pelanggan: tentukan varian, catatan, kuantitas"]
    H --> I["Pelanggan: klik Tambah ke Keranjang"]
    I --> J["Sistem: validasi opsi wajib dan hitung subtotal"]
    J --> K["Sistem: perbarui tampilan keranjang"]
    K --> L{"Tambah menu lain?"}
    L -->|Ya| G
    L -->|Tidak| M["Pelanggan: buka keranjang dan klik Checkout"]
    M --> N["Sistem: tampilkan ringkasan dan nomor meja"]
    N --> O["Pelanggan: isi nama dan data kontak"]
    O --> P["Pelanggan: pilih metode pembayaran"]
    P --> Q["Pelanggan: klik Pesan Sekarang"]
    Q --> R{"Sistem: data valid dan stok tersedia?"}
    R -->|Tidak| S["Sistem: tampilkan pesan kesalahan atau stok habis"]
    S --> T["Pelanggan: perbaiki input atau pilih menu lain"]
    R -->|Ya| U["Buat Order ID unik"]
    U --> V{"Metode pembayaran?"}
    V -->|QRIS atau E-Wallet| W["Pelanggan: bayar melalui aplikasi"]
    W --> X{"Pembayaran berhasil sebelum expired?"}
    X -->|Ya| Y["Sistem: tandai pembayaran Lunas"]
    X -->|Tidak| Z["Sistem: batalkan pesanan (Expired)"]
    Z --> AA([Akhir: dibatalkan])
    V -->|Bayar di kasir| AB["Sistem: catat pesanan Menunggu Kasir"]
    Y --> AC["Kasir: terima notifikasi pesanan dan nomor meja"]
    AB --> AC
    AC --> AD["Kasir/barista: proses pesanan dan siapkan menu"]
    AD --> AE["Kasir/barista: antar pesanan ke meja pelanggan"]
    AE --> AF["Pelanggan: terima dan nikmati pesanan"]
    AF --> AG([Selesai])
```

Catatan konversi: diagram asli mengulang kotak "Membuat Order ID unik" pada cabang digital. Representasi menyatukannya sesuai UC-04 dan FR-017: satu Order ID unik untuk satu pesanan. Alur penanganan varian tidak lengkap, akses tanpa QR meja, dan verifikasi pembayaran di kasir dijelaskan pada Use Case Description dan sequence diagram. Metode pembayaran aktual tetap mengikuti ISS-001 (TBD).



5.  ***Sequence Diagram***

*Berikut adalah tiga Sequence Diagram yang memetakan urutan interaksi objek secara kronologis untuk skenario utama:*

1.  ***Sequence Diagram – Scan QR Meja & Kustomisasi Keranjang (UC-01 s.d. UC-03)***

#### Representasi Sequence Diagram 1 (Mermaid)

```mermaid
sequenceDiagram
    actor P as Pelanggan
    participant B as Browser / UI Web
    participant S as Server Aplikasi Sistem Pemesanan Digital
    participant DB as Database Outlet
    P->>B: 1. Scan QR Meja 4 dan buka URL (?source=qr-code-table&table=4)
    B->>S: 2. GET /...?source=qr-code-table&table=4
    S->>S: 3. Parse parameter source dan table (Meja 4)
    S->>DB: 4. Query data outlet dan daftar menu aktif
    DB-->>S: 5. Data outlet, kategori, menu, varian dan stok
    S-->>B: 6. Render halaman (Mode Dine-in, Meja 4)
    B-->>P: 7. Tampilkan katalog menu dan badge Meja 4
    P->>B: 8. Pilih menu, varian (Hot/Ice), catatan dan kuantitas
    B->>B: 9. Validasi varian wajib dan hitung subtotal item
    alt Varian wajib belum lengkap
        B-->>P: 10. Tampilkan pesan Pilih varian wajib terlebih dahulu
    else Varian lengkap
        B->>B: 11. Simpan item ke state Keranjang dan hitung ulang total
        B-->>P: 12. Perbarui tampilan Floating Cart Bar
    end
```


2.  ***Sequence Diagram – Proses Checkout & Pembayaran (UC-04 s.d. UC-07)***

#### Representasi Sequence Diagram 2 (Mermaid)

```mermaid
sequenceDiagram
    actor P as Pelanggan
    participant B as Browser / UI Web
    participant S as Server Aplikasi
    participant G as Payment Gateway
    participant K as Dasbor Kasir Outlet
    P->>B: 1. Isi nama, No. WA, pilih metode bayar dan klik Pesan Sekarang
    B->>S: 2. POST /api/orders (keranjang, meja=4, identitas, metode)
    S->>S: 3. Validasi input dan ketersediaan stok menu
    alt Data tidak valid atau stok habis
        S-->>B: 4. 400 Bad Request (detail kesalahan)
        B-->>P: 5. Tampilkan notifikasi error pada form
    else Data valid
        S->>S: 6. Generate Order ID dan simpan pesanan
        alt Metode QRIS atau E-Wallet
            S->>G: 7. Request kode QRIS (orderId, totalBayar)
            G-->>S: 8. Payload QRIS dan batas waktu bayar
            S-->>B: 9. 200 OK (orderId, dataQRIS)
            B-->>P: 10. Tampilkan kode QRIS
            P->>G: 11. Bayar melalui aplikasi bank atau e-wallet
            G->>S: 12. Webhook / Callback pembayaran Lunas
            S->>S: 13. Update status pembayaran = Lunas
        else Metode Bayar di Kasir
            S->>S: 14. Set status pembayaran = Menunggu Kasir
            S-->>B: 15. 200 OK (orderId, instruksi bayar di kasir)
            B-->>P: 16. Tampilkan kode pesanan untuk dibayar di kasir
        end
        S->>K: 17. Push notifikasi pesanan masuk (orderId, Meja 4, item)
        K-->>S: 18. Konfirmasi diterima (ACK)
        S-->>B: 19. Kirim data konfirmasi / struk digital
        B-->>P: 20. Tampilkan halaman Bukti dan Status Pesanan
    end
```

Catatan: sequence asli menunjukkan alur pembayaran digital berhasil; jika kedaluwarsa, ikuti alur alternatif UC-04 dan Activity Diagram. Nama server di bagian bawah gambar asli adalah Server Aplikasi Opaper. Integrasi aktual harus diklarifikasi sebelum implementasi. Nomor WA dan metode pembayaran tetap tunduk pada ISS-001 dan ISS-002.



3.  ***Sequence Diagram – Pemrosesan Pesanan oleh Kasir Outlet (UC-09 & UC-10)***

#### Representasi Sequence Diagram 3 (Mermaid)

```mermaid
sequenceDiagram
    actor K as Kasir / Staf Outlet
    participant D as Dasbor Kasir (POS)
    participant S as Server Aplikasi Sistem Pemesanan Digital
    participant DB as Database Outlet
    participant B as Browser Pelanggan
    D->>K: 1. Bunyikan notifikasi pesanan baru (Meja 4)
    K->>D: 2. Buka detail pesanan dan verifikasi pembayaran
    K->>D: 3. Klik Terima dan Proses Pesanan
    D->>S: 4. PATCH /api/orders/{orderId}/status (status Diproses)
    S->>DB: 5. Update status pesanan = Diproses
    DB-->>S: 6. Berhasil diperbarui
    S-->>D: 7. 200 OK (status Diproses)
    S-->>B: 8. Push pembaruan status ke layar pelanggan
    D->>K: 9. Cetak struk dapur / barista
    Note over K,B: Barista menyiapkan pesanan dan mengantar ke Meja 4
    K->>D: 10. Klik Selesaikan Pesanan
    D->>S: 11. PATCH /api/orders/{orderId}/status (status Selesai)
    S->>DB: 12. Update status pesanan = Selesai
    DB-->>S: 13. Berhasil diperbarui
    S-->>D: 14. 200 OK (status Selesai)
    S-->>B: 15. Push pembaruan status = Selesai
```

Catatan: pembatalan oleh kasir dijelaskan pada UC-10 dan persyaratan pencatatan void log dalam NFR-005.



Appendix C: Issues List

| ID Isu      | Deskripsi Pertanyaan / Ketidakpastian                                                                                                                                            | Dampak                                                                                | Pemilik Keputusan                  | Status  |
|-------------|----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|---------------------------------------------------------------------------------------|------------------------------------|---------|
| **ISS-001** | Apakah metode pembayaran untuk pemesanan QR meja mewajibkan pembayaran langsung di awal (pay-first via QRIS/e-wallet) atau diperbolehkan memilih bayar dikasir (pay-at-counter)? | Memengaruhi alur validasi pesanan pada FR-016 dan proses kerja kasir.                 | Manajemen Outlet                   | Terbuka |
| **ISS-002** | Apakah nomor WhatsApp pelanggan bersiftat wajib diisi saat checkout untuk pengiriman struk digital, atau cukup nama pemesan saja ?                                               | Memengaruhi validasi formulir pada FR-014.                                            | Manajemen Outlet                   | Terbuka |
| **ISS-003** | Apakah terdapat penerapan pajak restoran (PB1) atau biaya layanan (service charge) tambahan di luar harga menu yang tertera pada katalog?                                        | Memengaruhi perhitungan total tagihan akhir pada FR-015.                              | Manajemen Outlet                   | Terbuka |
| **ISS-004** | Bagaimana daftar lengkap kategori menu, daftar item beserta harga outlet, serta opsi varian (Hot/Ice, ukuran, add-ons) terbaru yang aktif di outlet ?                            | Dibutuhkan untuk melengkapi data uji dan skenario penerimaan pada Bab 4.2 dan Bab 4.3 | Admin Outlet                       | Terbuka |
| **ISS-005** | Bagaimana penanganan sistem jika pelanggan mengakses URL dengan parameter nomor meja di luar rentang kapasitas meja fisik (misal table=777)?                                     | Memengaruhi aturan validasi parameter URL pada FR-001 dan FR-002.                     | Tim Analis dan Pengembang Aplikasi | Terbuka |
