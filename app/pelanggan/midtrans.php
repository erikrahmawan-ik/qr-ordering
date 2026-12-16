<?php

declare(strict_types=1);

function serverKeySandbox(): ?string
{
    $lokasi = dirname(__DIR__, 2) . '/config/app.local.php';
    $config = is_file($lokasi) ? require $lokasi : [];
    $kunci = $config['midtrans_server_key'] ?? null;
    return is_string($kunci) && str_starts_with(trim($kunci), 'SB-Mid-server-') && extension_loaded('curl')
        ? trim($kunci)
        : null;
}

function clientKeySandbox(): ?string
{
    $lokasi = dirname(__DIR__, 2) . '/config/app.local.php';
    $config = is_file($lokasi) ? require $lokasi : [];
    $kunci = $config['midtrans_client_key'] ?? null;
    return is_string($kunci) && preg_match('/^(?:SB-)?Mid-client-[a-zA-Z0-9_-]+$/D', trim($kunci)) === 1
        ? trim($kunci)
        : null;
}

function tautanBuktiPesanan(string $kode): string
{
    return '?r=bukti-pesanan&kode=' . rawurlencode($kode);
}

function pembayaranSandboxAktif(): bool
{
    return serverKeySandbox() !== null && clientKeySandbox() !== null;
}

function siapkanTokenSnapSandbox(array $pesanan): string
{
    $serverKey = serverKeySandbox();
    if ($serverKey === null || clientKeySandbox() === null) {
        throw new RuntimeException('Pembayaran Sandbox belum tersedia.');
    }

    // Pengiriman ulang atau percobaan dari bukti tetap memakai token Snap yang sama.
    return $_SESSION['token_snap'][$pesanan['kode']] ??= buatTokenSnapSandbox($pesanan, $serverKey);
}

function buatTokenSnapSandbox(array $pesanan, string $serverKey): string
{
    $kanal = match ($pesanan['metode_bayar']) {
        'qris' => ['other_qris'],
        'virtual_account' => ['bni_va', 'bri_va', 'permata_va'],
    };
    $payload = [
        'transaction_details' => [
            'order_id' => $pesanan['kode'],
            'gross_amount' => intdiv($pesanan['total_sen'], 100),
        ],
        'enabled_payments' => $kanal,
    ];

    $lokasi = dirname(__DIR__, 2) . '/config/app.local.php';
    $config = is_file($lokasi) ? require $lokasi : [];
    $alamat = $config['alamat_publik'] ?? null;
    if (is_string($alamat) && filter_var($alamat, FILTER_VALIDATE_URL) !== false) {
        $bagian = parse_url($alamat);
        if (in_array($bagian['scheme'] ?? null, ['http', 'https'], true)
            && !isset($bagian['query']) && !isset($bagian['fragment']) && !isset($bagian['user'])) {
            $kembali = rtrim($alamat, '/') . '/' . tautanBuktiPesanan($pesanan['kode']);
            $payload['callbacks'] = ['finish' => $kembali, 'error' => $kembali];
        }
    }

    $curl = curl_init('https://app.sandbox.midtrans.com/snap/v1/transactions');
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 12,
        CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
        CURLOPT_USERPWD => $serverKey . ':',
        CURLOPT_HTTPHEADER => ['Accept: application/json', 'Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_THROW_ON_ERROR),
    ]);
    try {
        $hasil = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    } finally {
        curl_close($curl);
    }

    $respons = is_string($hasil) ? json_decode($hasil, true) : [];
    $token = $respons['token'] ?? null;
    if ($status !== 201 || !is_string($token) || preg_match('/^[a-zA-Z0-9-]{1,100}$/D', $token) !== 1) {
        error_log('Midtrans Snap Sandbox: gagal membuka pembayaran, HTTP ' . $status);
        throw new RuntimeException('Halaman pembayaran belum bisa dibuka. Coba lagi dari bukti pesanan ini.');
    }

    return $token;
}

function cekStatusMidtransSandbox(mysqli $conn, array $pesanan, string $serverKey): ?string
{
    $url = 'https://api.sandbox.midtrans.com/v2/' . rawurlencode($pesanan['kode']) . '/status';
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 12,
        CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
        CURLOPT_USERPWD => $serverKey . ':',
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
    ]);
    try {
        $hasil = curl_exec($curl);
        $http = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    } finally {
        curl_close($curl);
    }

    $status = is_string($hasil) ? json_decode($hasil, true) : null;
    $kodeStatus = $status['status_code'] ?? null;
    // Snap belum punya status transaksi sebelum pelanggan mengambil instruksi bayar.
    if (($http === 200 || $http === 404) && ($kodeStatus === '404' || $kodeStatus === 404)) {
        return null;
    }
    if ($http !== 200 || !is_array($status)) {
        throw new RuntimeException('Status Midtrans belum bisa diperiksa. Silakan coba lagi.');
    }

    $statusGateway = $status['transaction_status'] ?? null;
    if (!is_string($statusGateway)) {
        throw new RuntimeException('Status Midtrans belum bisa diperiksa. Silakan coba lagi.');
    }

    simpanStatusDigitalTerverifikasi($conn, $pesanan, $status);
    return $statusGateway;
}

function simpanStatusDigitalTerverifikasi(mysqli $conn, array $pesanan, array $status): void
{
    $statusGateway = $status['transaction_status'] ?? null;
    $statusBayar = match ($statusGateway) {
        'settlement' => 'lunas',
        'expire' => 'kedaluwarsa',
        'cancel' => 'gagal',
        default => null,
    };
    if ($statusBayar === null) {
        return;
    }

    $tipeBayar = match ($pesanan['metode_bayar']) {
        'qris' => 'qris',
        'virtual_account' => 'bank_transfer',
        default => null,
    };
    $jumlah = $status['gross_amount'] ?? null;
    $referensi = $status['transaction_id'] ?? null;
    if ($tipeBayar === null || ($status['payment_type'] ?? null) !== $tipeBayar
        || ($status['order_id'] ?? null) !== $pesanan['kode']
        || ($status['currency'] ?? null) !== 'IDR'
        || !is_string($jumlah) || preg_match('/^[0-9]{1,10}\.[0-9]{2}$/D', $jumlah) !== 1
        || hargaDalamSen($jumlah) !== $pesanan['total_sen']
        || !is_string($referensi) || preg_match('/^[a-zA-Z0-9_-]{1,100}$/D', $referensi) !== 1) {
        throw new RuntimeException('Data transaksi Midtrans tidak cocok dengan pesanan.');
    }
    if ($statusBayar === 'lunas'
        && (!in_array($status['status_code'] ?? null, ['200', 200], true)
            || ($status['fraud_status'] ?? 'accept') !== 'accept')) {
        throw new RuntimeException('Pelunasan belum terverifikasi oleh Midtrans.');
    }

    // Pembaruan hanya berlaku selama status masih menunggu, termasuk saat dicek berulang.
    $sql = "UPDATE pembayaran b
            JOIN pesanan p ON p.pesanan_id = b.pesanan_id
            SET b.status_pembayaran = ?, b.referensi_gateway = ?,
                b.lunas_pada = CASE WHEN ? = 'lunas' THEN CURRENT_TIMESTAMP ELSE NULL END
            WHERE b.pesanan_id = ? AND p.status_pesanan = 'baru'
              AND b.metode_pembayaran = ? AND b.status_pembayaran = 'menunggu_digital'
              AND (b.referensi_gateway IS NULL OR b.referensi_gateway = ?)";
    $stmt = mysqli_prepare($conn, $sql);
    $id = $pesanan['id'];
    $metode = $pesanan['metode_bayar'];
    mysqli_stmt_bind_param($stmt, 'sssiss', $statusBayar, $referensi, $statusBayar, $id, $metode, $referensi);
    try {
        mysqli_stmt_execute($stmt);
    } finally {
        mysqli_stmt_close($stmt);
    }
}
