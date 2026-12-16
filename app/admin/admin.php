<?php

declare(strict_types=1);

function ambilKategoriAdmin(mysqli $conn, int $outletId): array
{
    $sql = 'SELECT k.kategori_id, k.nama_kategori, k.urutan_tampil, COUNT(m.menu_id)
            FROM kategori k
            LEFT JOIN menu m ON m.kategori_id = k.kategori_id
            WHERE k.outlet_id = ?
            GROUP BY k.kategori_id, k.nama_kategori, k.urutan_tampil
            ORDER BY k.urutan_tampil, k.kategori_id';
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $outletId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $id, $nama, $urutan, $jumlahMenu);
    $daftar = [];

    while (mysqli_stmt_fetch($stmt)) {
        $daftar[(int) $id] = [
            'id' => (int) $id,
            'nama' => $nama,
            'urutan' => (int) $urutan,
            'jumlah_menu' => (int) $jumlahMenu,
        ];
    }

    mysqli_stmt_close($stmt);
    return $daftar;
}

function bacaTeksFormAdmin(array $input, string $kolom): string
{
    $nilai = $input[$kolom] ?? '';
    return is_string($nilai) ? $nilai : '';
}

function bacaIdAdmin(mixed $nilai): int|false
{
    return filter_var($nilai, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 4294967295],
    ]);
}

function bacaHargaAdmin(string $input): string
{
    $harga = str_replace(',', '.', trim($input));
    if (!preg_match('/\A[0-9]{1,10}(?:\.[0-9]{1,2})?\z/', $harga)) {
        throw new DomainException('Isi harga tanpa pemisah ribuan, dengan maksimal dua angka desimal.');
    }

    return $harga;
}

function jalankanPerubahanDenganKunciOutlet(mysqli $conn, int $outletId, callable $perubahan): string
{
    mysqli_begin_transaction($conn);
    try {
        // Gunakan kunci outlet yang sama dengan checkout agar perubahan data admin tidak menyela penyimpanan pesanan.
        $stmt = mysqli_prepare($conn, 'SELECT outlet_id FROM outlet WHERE outlet_id = ? FOR UPDATE');
        mysqli_stmt_bind_param($stmt, 'i', $outletId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $pesan = $perubahan();
        mysqli_commit($conn);
        return $pesan;
    } catch (Throwable $kesalahan) {
        mysqli_rollback($conn);
        throw $kesalahan;
    }
}
