<?php

declare(strict_types=1);

// Baca antrean dan jalankan tindakan kasir pada pesanan.
function ambilDaftarPesananKasir(mysqli $conn, int $outletId): array
{
    $sql = 'SELECT p.kode_pesanan, p.nama_pemesan, m.nomor_meja, p.total_tagihan,
                   p.status_pesanan, p.dibuat_pada, b.status_pembayaran, b.lunas_pada,
                   (p.status_pesanan = \'baru\' AND b.status_pembayaran = \'lunas\') AS siap_diproses
            FROM pesanan p
            JOIN pembayaran b ON b.pesanan_id = p.pesanan_id
            LEFT JOIN meja m ON m.meja_id = p.meja_id
            WHERE p.outlet_id = ?
            ORDER BY siap_diproses DESC,
                     CASE WHEN siap_diproses THEN b.lunas_pada END ASC,
                     CASE WHEN siap_diproses THEN p.pesanan_id END ASC,
                     p.dibuat_pada DESC, p.pesanan_id DESC';
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $outletId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $kode, $nama, $nomorMeja, $total, $status, $waktu, $statusBayar, $lunasPada, $siapDiproses);
    $daftar = [];

    while (mysqli_stmt_fetch($stmt)) {
        $daftar[] = [
            'kode' => $kode,
            'nama' => $nama,
            'meja' => $nomorMeja,
            'total_sen' => hargaDalamSen($total),
            'status' => $status,
            'waktu' => $waktu,
            'status_bayar' => $statusBayar,
            'lunas_pada' => $lunasPada,
            'siap_diproses' => (bool) $siapDiproses,
        ];
    }

    mysqli_stmt_close($stmt);
    return $daftar;
}


function ubahStatusPesananKasir(mysqli $conn, int $pesananId, int $stafId, string $statusTujuan): bool
{
    $statusSebelumnya = match ($statusTujuan) {
        'diproses' => 'baru',
        'selesai' => 'diproses',
        default => throw new DomainException('Status tujuan pesanan tidak dikenal.'),
    };

    mysqli_begin_transaction($conn);

    try {
        $status = kunciStatusPesananKasir($conn, $pesananId, $stafId);
        $statusPesanan = $status['pesanan'];
        $statusBayar = $status['pembayaran'];

        if ($statusBayar !== 'lunas') {
            throw new DomainException('Konfirmasi pembayaran sebelum memproses pesanan.');
        }

        if ($statusPesanan === $statusTujuan) {
            mysqli_commit($conn);
            return false;
        }

        if ($statusPesanan !== $statusSebelumnya) {
            throw new DomainException('Status pesanan tidak bisa diubah ke ' . ucfirst($statusTujuan) . ' dari posisi saat ini.');
        }

        $stmt = mysqli_prepare($conn, 'UPDATE pesanan SET status_pesanan = ? WHERE pesanan_id = ?');
        mysqli_stmt_bind_param($stmt, 'si', $statusTujuan, $pesananId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        mysqli_commit($conn);
        return true;
    } catch (Throwable $kesalahan) {
        mysqli_rollback($conn);
        throw $kesalahan;
    }
}


// Panggil dari dalam transaksi sebelum mengubah status pesanan.
function kunciStatusPesananKasir(mysqli $conn, int $pesananId, int $stafId): array
{
    $sql = "SELECT p.status_pesanan, b.status_pembayaran
            FROM pesanan p
            JOIN pembayaran b ON b.pesanan_id = p.pesanan_id
            JOIN akun_staf s ON s.outlet_id = p.outlet_id
            WHERE p.pesanan_id = ? AND s.staf_id = ?
              AND s.is_aktif = TRUE AND s.peran = 'kasir'
            FOR UPDATE";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ii', $pesananId, $stafId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $statusPesanan, $statusBayar);
    $ditemukan = mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);

    if (!$ditemukan) {
        throw new DomainException('Pesanan tidak ditemukan atau akun kasir tidak berwenang.');
    }

    return ['pesanan' => $statusPesanan, 'pembayaran' => $statusBayar];
}

function batalkanPesananKasir(mysqli $conn, int $pesananId, int $stafId, string $alasan): bool
{
    $alasan = trim($alasan);
    if ($alasan === '' || strlen($alasan) > 65535) {
        throw new DomainException('Alasan pembatalan wajib diisi dan tidak boleh terlalu panjang.');
    }

    mysqli_begin_transaction($conn);

    try {
        $status = kunciStatusPesananKasir($conn, $pesananId, $stafId);

        if ($status['pesanan'] === 'dibatalkan') {
            mysqli_commit($conn);
            return false;
        }

        if (!in_array($status['pesanan'], ['baru', 'diproses'], true)) {
            throw new DomainException('Pesanan yang sudah selesai tidak dapat dibatalkan.');
        }

        if ($status['pembayaran'] === 'menunggu_digital') {
            throw new DomainException('Tunggu hasil pembayaran digital sebelum membatalkan pesanan.');
        }

        $stmt = mysqli_prepare($conn, 'INSERT INTO catatan_pembatalan (pesanan_id, staf_id, alasan) VALUES (?, ?, ?)');
        mysqli_stmt_bind_param($stmt, 'iis', $pesananId, $stafId, $alasan);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $stmt = mysqli_prepare($conn, "UPDATE pesanan SET status_pesanan = 'dibatalkan' WHERE pesanan_id = ?");
        mysqli_stmt_bind_param($stmt, 'i', $pesananId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        mysqli_commit($conn);
        return true;
    } catch (Throwable $kesalahan) {
        mysqli_rollback($conn);
        throw $kesalahan;
    }
}

function bolehCetakStruk(array $pesanan): bool
{
    return $pesanan['status_bayar'] === 'lunas' && $pesanan['status'] !== 'dibatalkan';
}
