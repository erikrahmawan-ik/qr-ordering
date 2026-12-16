<?php

declare(strict_types=1);

$lokasiKonfigurasi = __DIR__ . '/database.local.php';

if (!is_file($lokasiKonfigurasi)) {
    throw new RuntimeException('Konfigurasi database belum tersedia.');
}

$konfigurasi = require $lokasiKonfigurasi;
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = mysqli_connect(
        $konfigurasi['host'],
        $konfigurasi['pengguna'],
        $konfigurasi['kata_sandi'],
        $konfigurasi['nama_database'],
        $konfigurasi['port']
    );

    mysqli_set_charset($conn, 'utf8mb4');
    mysqli_query($conn, "SET time_zone = '+07:00'");

    return $conn;
} catch (mysqli_sql_exception $error) {
    error_log($error->getMessage());
    http_response_code(500);
    echo 'Koneksi database gagal.';
    exit(1);
}
