<?php

declare(strict_types=1);

$akarProyek = dirname(__DIR__);
$rute = $_GET['r'] ?? null;

if ($rute === 'notifikasi-midtrans') {
    require $akarProyek . '/app/pelanggan/notifikasi_midtrans.php';
    exit;
}

$jalurAplikasi = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
session_name('qr_ordering_session');
$https = $_SERVER['HTTPS'] ?? '';
session_start([
    'cookie_path' => $jalurAplikasi,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => $https !== '' && strtolower($https) !== 'off',
    'use_strict_mode' => true,
]);

require $akarProyek . '/app/bersama/autentikasi_staf.php';
require $akarProyek . '/app/bersama/harga.php';
require $akarProyek . '/app/bersama/meja.php';
require $akarProyek . '/app/bersama/pesanan.php';
require $akarProyek . '/app/pelanggan/katalog.php';
require $akarProyek . '/app/pelanggan/keranjang.php';
require $akarProyek . '/app/pelanggan/checkout.php';

$conn = require $akarProyek . '/config/database.php';
$katalog = ambilKatalog($conn);
$outletId = $katalog['outlet_id'];

require $akarProyek . '/app/kasir/rute_kasir.php';
require $akarProyek . '/app/admin/rute_admin.php';
require $akarProyek . '/app/pelanggan/rute_pelanggan.php';
require $akarProyek . '/app/bersama/tampilan_halaman.php';
