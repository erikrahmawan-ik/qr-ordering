<?php

declare(strict_types=1);

function bacaNomorMeja(mixed $nilai): int|false
{
    return filter_var($nilai, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 65535],
    ]);
}

function cariMeja(mysqli $conn, int $outletId, int $nomorMeja): ?array
{
    $sql = 'SELECT meja_id, nomor_meja
            FROM meja
            WHERE outlet_id = ? AND nomor_meja = ?';
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ii', $outletId, $nomorMeja);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $id, $nomor);

    $meja = mysqli_stmt_fetch($stmt) ? [
        'meja_id' => (int) $id,
        'nomor_meja' => (int) $nomor,
    ] : null;

    mysqli_stmt_close($stmt);
    return $meja;
}
