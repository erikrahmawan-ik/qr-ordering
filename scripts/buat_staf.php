<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$peran = $argv[1] ?? '';
$nama = trim($argv[2] ?? '');
$username = trim($argv[3] ?? '');

if (!in_array($peran, ['kasir', 'admin'], true) ||
    $nama === '' || mb_strlen($nama, 'UTF-8') > 100 || $username === '' || mb_strlen($username, 'UTF-8') > 50) {
    fwrite(STDERR, "Cara pakai: php scripts/buat_staf.php kasir|admin \"Nama Staf\" username, lalu masukkan kata sandi lewat STDIN.\n");
    exit(1);
}

$baris = fgets(STDIN);
$kataSandi = $baris === false ? '' : rtrim($baris, "\r\n");
if (mb_strlen($kataSandi, 'UTF-8') < 15 || strlen($kataSandi) > 72) {
    fwrite(STDERR, "Gunakan kata sandi minimal 15 karakter dan maksimal 72 byte.\n");
    exit(1);
}

$conn = require dirname(__DIR__) . '/config/database.php';
$outlet = mysqli_fetch_assoc(mysqli_query($conn, 'SELECT MIN(outlet_id) AS id FROM outlet HAVING COUNT(*) = 1'));
if ($outlet === null) {
    fwrite(STDERR, "Pastikan instalasi ini memiliki satu outlet.\n");
    exit(1);
}

$outletId = (int) $outlet['id'];
$hash = password_hash($kataSandi, PASSWORD_DEFAULT);
$stmt = mysqli_prepare($conn, "INSERT INTO akun_staf (outlet_id, nama_staf, username, password_hash, peran)
                              VALUES (?, ?, ?, ?, ?)");
mysqli_stmt_bind_param($stmt, 'issss', $outletId, $nama, $username, $hash, $peran);
try {
    mysqli_stmt_execute($stmt);
} catch (mysqli_sql_exception $kesalahan) {
    if ($kesalahan->getCode() === 1062) {
        fwrite(STDERR, "Username sudah dipakai.\n");
        exit(1);
    }
    throw $kesalahan;
}

echo "Akun {$peran} berhasil dibuat.\n";
