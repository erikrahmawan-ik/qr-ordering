<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function jawabNotifikasiMidtrans(int $status, string $pesan): never
{
    http_response_code($status);
    echo json_encode(['pesan' => $pesan], JSON_THROW_ON_ERROR);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    jawabNotifikasiMidtrans(405, 'Gunakan POST.');
}

$badan = file_get_contents('php://input', false, null, 0, 65537);
if ($badan === false || strlen($badan) > 65536) {
    jawabNotifikasiMidtrans(400, 'Isi notifikasi tidak valid.');
}
$notifikasi = json_decode($badan, true);
$kode = $notifikasi['order_id'] ?? null;
$kodeStatus = $notifikasi['status_code'] ?? null;
$nominal = $notifikasi['gross_amount'] ?? null;
$tandaTangan = $notifikasi['signature_key'] ?? null;

if (!is_string($kode) || preg_match('/^[A-Za-z0-9_.~-]{1,50}$/D', $kode) !== 1
    || (!is_string($kodeStatus) && !is_int($kodeStatus)) || preg_match('/^[0-9]{3}$/D', (string) $kodeStatus) !== 1
    || !is_string($nominal) || preg_match('/^[0-9]{1,10}(?:\.[0-9]{2})?$/D', $nominal) !== 1
    || !is_string($tandaTangan) || preg_match('/^[a-fA-F0-9]{128}$/D', $tandaTangan) !== 1) {
    jawabNotifikasiMidtrans(400, 'Data notifikasi tidak lengkap atau tidak valid.');
}

$lokasi = $akarProyek . '/config/app.local.php';
$config = is_file($lokasi) ? require $lokasi : [];
$rahasia = $config['midtrans_signature_secret_key'] ?? null;
if (!is_string($rahasia) || trim($rahasia) === '') {
    jawabNotifikasiMidtrans(503, 'Konfigurasi notifikasi belum tersedia.');
}

$harapan = hash('sha512', $kode . $kodeStatus . $nominal . trim($rahasia));
if (!hash_equals($harapan, strtolower($tandaTangan))) {
    jawabNotifikasiMidtrans(403, 'Tanda tangan tidak valid.');
}

require_once $akarProyek . '/app/bersama/harga.php';
require_once $akarProyek . '/app/bersama/pesanan.php';
require_once __DIR__ . '/midtrans.php';
$serverKey = serverKeySandbox();
if ($serverKey === null) {
    jawabNotifikasiMidtrans(503, 'Konfigurasi Sandbox belum tersedia.');
}

try {
    $conn = require $akarProyek . '/config/database.php';
    $pesanan = ambilBuktiPesanan($conn, $kode);
    if ($pesanan === null || !in_array($pesanan['metode_bayar'], ['qris', 'virtual_account'], true)
        || $pesanan['status_bayar'] !== 'menunggu_digital' || $pesanan['status'] !== 'baru') {
        jawabNotifikasiMidtrans(200, 'Tidak ada pembayaran menunggu untuk diperbarui.');
    }

    // Payload webhook memicu pengecekan; hanya jawaban GET Status yang dapat mengubah pembayaran.
    $status = cekStatusMidtransSandbox($conn, $pesanan, $serverKey);
    $notifikasiAkhir = in_array($notifikasi['transaction_status'] ?? null, ['settlement', 'cancel', 'expire'], true);
    if ($status === null || ($notifikasiAkhir && $status === 'pending')) {
        jawabNotifikasiMidtrans(503, 'Status terbaru belum tersedia.');
    }
} catch (RuntimeException $kesalahan) {
    error_log('Notifikasi Midtrans belum dapat diproses: ' . get_class($kesalahan));
    jawabNotifikasiMidtrans(503, 'Notifikasi belum dapat diproses.');
}

jawabNotifikasiMidtrans(200, 'Notifikasi diterima.');
