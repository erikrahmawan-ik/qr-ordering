<?php

declare(strict_types=1);

function konfirmasiPembayaranKasir(mysqli $conn, int $pesananId, int $stafId): bool
{
    mysqli_begin_transaction($conn);

    try {
        // Kunci baris pembayaran sampai waktu dan identitas kasir selesai dicatat.
        $sql = "SELECT b.pembayaran_id, b.status_pembayaran, p.status_pesanan
                FROM pembayaran b
                JOIN pesanan p ON p.pesanan_id = b.pesanan_id
                JOIN akun_staf s ON s.outlet_id = p.outlet_id
                WHERE p.pesanan_id = ? AND s.staf_id = ? AND s.is_aktif = TRUE
                  AND s.peran = 'kasir' AND b.metode_pembayaran = 'bayar_di_kasir'
                FOR UPDATE";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'ii', $pesananId, $stafId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $pembayaranId, $statusBayar, $statusPesanan);
        $ditemukan = mysqli_stmt_fetch($stmt);
        mysqli_stmt_close($stmt);

        if (!$ditemukan) {
            throw new DomainException('Pembayaran tidak ditemukan atau akun kasir tidak berwenang.');
        }

        if ($statusBayar === 'lunas') {
            mysqli_commit($conn);
            return false;
        }

        if ($statusPesanan !== 'baru' || $statusBayar !== 'menunggu_kasir') {
            throw new DomainException('Pembayaran pesanan ini sudah tidak bisa dikonfirmasi.');
        }

        $sql = "UPDATE pembayaran
                SET status_pembayaran = 'lunas', lunas_pada = CURRENT_TIMESTAMP, dikonfirmasi_oleh = ?
                WHERE pembayaran_id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'ii', $stafId, $pembayaranId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        mysqli_commit($conn);
        return true;
    } catch (Throwable $kesalahan) {
        mysqli_rollback($conn);
        throw $kesalahan;
    }
}
