<?php

declare(strict_types=1);

function ambilBuktiPesanan(mysqli $conn, string $kode, ?int $outletId = null): ?array
{
    $sql = 'SELECT p.pesanan_id, p.nama_pemesan, p.jenis_layanan, m.nomor_meja,
                   p.subtotal, p.pajak_persen, p.pajak, p.total_tagihan, p.status_pesanan, b.status_pembayaran, b.metode_pembayaran, p.dibuat_pada
            FROM pesanan p
            JOIN pembayaran b ON b.pesanan_id = p.pesanan_id
            LEFT JOIN meja m ON m.meja_id = p.meja_id
            WHERE p.kode_pesanan = ? AND (? IS NULL OR p.outlet_id = ?)';
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'sii', $kode, $outletId, $outletId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $id, $nama, $layanan, $nomorMeja, $subtotal, $persen, $pajak, $total, $status, $statusBayar, $metodeBayar, $waktu);

    $bukti = mysqli_stmt_fetch($stmt) ? [
        'id' => (int) $id,
        'kode' => $kode,
        'nama' => $nama,
        'layanan' => $layanan,
        'meja' => $nomorMeja,
        'subtotal_sen' => hargaDalamSen($subtotal),
        'waktu' => $waktu,
        'pajak_persen' => (int) $persen,
        'pajak_sen' => hargaDalamSen($pajak),
        'total_sen' => hargaDalamSen($total),
        'status' => $status,
        'status_bayar' => $statusBayar,
        'metode_bayar' => $metodeBayar,
    ] : null;
    mysqli_stmt_close($stmt);

    if ($bukti !== null) {
        $bukti['item'] = ambilItemBuktiPesanan($conn, $id);
    }
    return $bukti;
}

function ambilItemBuktiPesanan(mysqli $conn, int $pesananId): array
{
    $sql = 'SELECT i.item_pesanan_id, i.nama_menu_saat_pesan, i.harga_dasar_saat_pesan,
                   i.kuantitas, i.catatan, o.nama_pilihan_saat_pesan, o.harga_tambahan_saat_pesan
            FROM item_pesanan i
            LEFT JOIN pilihan_item_pesanan o ON o.item_pesanan_id = i.item_pesanan_id
            WHERE i.pesanan_id = ?
            ORDER BY i.item_pesanan_id, o.pilihan_item_pesanan_id';
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $pesananId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $id, $nama, $harga, $kuantitas, $catatan, $opsi, $tambahan);
    $item = [];

    while (mysqli_stmt_fetch($stmt)) {
        if (!isset($item[$id])) {
            $item[$id] = [
                'nama' => $nama,
                'kuantitas' => $kuantitas,
                'catatan' => $catatan,
                'pilihan' => [],
                'harga_satuan_sen' => hargaDalamSen($harga),
            ];
        }
        if ($opsi !== null) {
            $item[$id]['pilihan'][] = $opsi;
            $item[$id]['harga_satuan_sen'] += hargaDalamSen($tambahan);
        }
    }
    mysqli_stmt_close($stmt);
    return $item;
}

function ambilCatatanPembatalanKasir(mysqli $conn, int $outletId, int $pesananId): ?array
{
    $sql = 'SELECT c.alasan, c.dibatalkan_pada, s.nama_staf
            FROM catatan_pembatalan c
            JOIN pesanan p ON p.pesanan_id = c.pesanan_id
            JOIN akun_staf s ON s.staf_id = c.staf_id
            WHERE p.outlet_id = ? AND p.pesanan_id = ?';
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ii', $outletId, $pesananId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $alasan, $waktu, $staf);
    $catatan = mysqli_stmt_fetch($stmt) ? ['alasan' => $alasan, 'waktu' => $waktu, 'staf' => $staf] : null;
    mysqli_stmt_close($stmt);

    return $catatan;
}

function labelPembayaranPesanan(string $statusBayar, string $statusPesanan): string
{
    if ($statusBayar === 'lunas') {
        return 'Lunas';
    }

    return match (true) {
        $statusPesanan === 'dibatalkan' => 'Belum dibayar',
        $statusBayar === 'menunggu_digital' => 'Menunggu pembayaran digital',
        $statusBayar === 'gagal' => 'Pembayaran gagal',
        $statusBayar === 'kedaluwarsa' => 'Pembayaran kedaluwarsa',
        default => 'Menunggu Kasir',
    };
}

function labelMetodePembayaran(string $metode): string
{
    return match ($metode) {
        'qris' => 'QRIS',
        'virtual_account' => 'Transfer Bank (VA)',
        default => 'Bayar di kasir',
    };
}
