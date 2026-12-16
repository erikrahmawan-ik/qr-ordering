<?php

declare(strict_types=1);

$pesanMeja = null;
if (($_GET['source'] ?? null) === 'qr-code-table') {
    $pesanMeja = 'Nomor meja tidak terdaftar. Silakan pindai ulang kode QR di meja Anda.';
    $nomorMeja = bacaNomorMeja($_GET['table'] ?? null);

    if ($outletId !== null && $nomorMeja !== false) {
        $meja = cariMeja($conn, $outletId, $nomorMeja);
        if ($meja !== null) {
            $mejaSebelumnya = $_SESSION['konteks_pesanan']['meja_id'] ?? null;
            if ($mejaSebelumnya !== null && $mejaSebelumnya !== $meja['meja_id'] && !empty($_SESSION['keranjang'])) {
                $pesanMeja = 'Kosongkan keranjang sebelum berpindah meja.';
            } else {
                $_SESSION['konteks_pesanan'] = ['jenis_layanan' => 'dine_in'] + $meja;
                $pesanMeja = null;
            }
        }
    }
}

$konteksPesanan = $_SESSION['konteks_pesanan'] ?? [];
$halamanDetail = $rute === 'detail-menu';
$halamanKeranjang = $rute === 'keranjang';
$halamanCheckout = $rute === 'checkout';
$halamanBukti = $rute === 'bukti-pesanan';
$config = require $akarProyek . '/config/app.php';
$keranjang = $_SESSION['keranjang'] ?? [];
$ringkasanKeranjang = ringkasKeranjang($keranjang);
$pesanKeranjang = null;

if ($halamanCheckout || $halamanBukti) {
    require_once __DIR__ . '/midtrans.php';
}

if ($halamanDetail || $halamanKeranjang || $halamanCheckout || $halamanBukti) {
    $tokenKeranjang = $_SESSION['token_keranjang'] ??= bin2hex(random_bytes(32));
    $post = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    $token = $_POST['token'] ?? '';
    $tokenSah = is_string($token) && hash_equals($tokenKeranjang, $token);
}

if ($ruteAdmin !== null || $ruteKasir !== null) {
    return;
}

// Simpan isi halaman sementara agar formulir bisa mengirim pengalihan sebelum HTML dikirim.
ob_start();
if ($halamanDetail) {
    require __DIR__ . '/detail_menu.php';
} elseif ($halamanKeranjang) {
    require __DIR__ . '/halaman_keranjang.php';
} elseif ($halamanCheckout) {
    require __DIR__ . '/halaman_checkout.php';
} elseif ($halamanBukti) {
    require __DIR__ . '/bukti_pesanan.php';
} else {
    $pesanTambahKeranjang = $_SESSION['pesan_tambah_keranjang'] ?? null;
    unset($_SESSION['pesan_tambah_keranjang']);
    tampilkanKatalog($katalog);
}
$isiHalamanPelanggan = ob_get_clean();
