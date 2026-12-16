<?php

declare(strict_types=1);

function periksaLoginStaf(mysqli $conn, int $outletId, string $peran, string $username, string $kataSandi): ?int
{
    if ($username === '' || mb_strlen($username, 'UTF-8') > 50 || $kataSandi === '' || strlen($kataSandi) > 72) {
        return null;
    }

    $sql = 'SELECT staf_id, password_hash FROM akun_staf
            WHERE outlet_id = ? AND peran = ? AND username = ? AND is_aktif = TRUE';
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'iss', $outletId, $peran, $username);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $stafId, $hash);
    $ditemukan = mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);

    return $ditemukan && password_verify($kataSandi, $hash) ? (int) $stafId : null;
}

function cariStafAktif(mysqli $conn, int $outletId, string $peran, int $stafId): ?array
{
    $sql = 'SELECT nama_staf FROM akun_staf
            WHERE outlet_id = ? AND peran = ? AND staf_id = ? AND is_aktif = TRUE';
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'isi', $outletId, $peran, $stafId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $nama);
    $ditemukan = mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);

    return $ditemukan ? ['staf_id' => $stafId, 'nama' => $nama] : null;
}

function siapkanAksesStaf(mysqli $conn, ?int $outletId, string $peran, string $rute, array $tujuan): array
{
    header('Cache-Control: no-store');
    $kunciAkun = $peran . '_id';
    $kunciToken = 'token_' . $peran;
    $stafId = $_SESSION[$kunciAkun] ?? null;
    $akun = $stafId !== null && $outletId !== null ? cariStafAktif($conn, $outletId, $peran, $stafId) : null;
    if ($akun === null) {
        unset($_SESSION[$kunciAkun]);
    }

    $post = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    $token = $_SESSION[$kunciToken] ??= bin2hex(random_bytes(32));
    $tokenDikirim = $_POST['token'] ?? '';
    $tokenSah = is_string($tokenDikirim) && hash_equals($token, $tokenDikirim);
    $pesan = null;
    $username = '';

    if ($rute === $tujuan['masuk']) {
        if ($akun !== null) {
            header('Location: ?r=' . $tujuan['dasbor'], true, 303);
            exit;
        }

        if ($post) {
            if (!$tokenSah) {
                http_response_code(403);
                $pesan = 'Permintaan tidak valid. Muat ulang halaman dan coba lagi.';
            } else {
                $namaPengguna = $_POST['username'] ?? '';
                $kataSandi = $_POST['kata_sandi'] ?? '';
                $username = is_string($namaPengguna) ? trim($namaPengguna) : '';
                $akunBaru = $outletId !== null && is_string($kataSandi)
                    ? periksaLoginStaf($conn, $outletId, $peran, $username, $kataSandi)
                    : null;

                if ($akunBaru === null) {
                    $pesan = 'Username atau kata sandi tidak sesuai.';
                } elseif (!session_regenerate_id(true)) {
                    http_response_code(500);
                    $pesan = 'Sesi masuk belum bisa dibuat. Silakan coba kembali.';
                } else {
                    // Satu sesi staf memakai satu peran. Sesi pelanggan tetap tersimpan.
                    unset($_SESSION['kasir_id'], $_SESSION['admin_id'], $_SESSION['token_kasir'], $_SESSION['token_admin']);
                    $_SESSION[$kunciAkun] = $akunBaru;
                    header('Location: ?r=' . $tujuan['dasbor'], true, 303);
                    exit;
                }
            }
        }
    }

    if ($rute === $tujuan['keluar']) {
        if (!$post) {
            http_response_code(405);
            header('Allow: POST');
            $pesan = 'Gunakan tombol Keluar di dasbor.';
        } elseif (!$tokenSah) {
            http_response_code(403);
            $pesan = 'Permintaan tidak valid. Muat ulang halaman dan coba lagi.';
        } else {
            unset($_SESSION[$kunciAkun], $_SESSION[$kunciToken]);
            session_regenerate_id(true);
            header('Location: ?r=' . $tujuan['masuk'], true, 303);
            exit;
        }
    }

    return [
        'akun' => $akun,
        'post' => $post,
        'token' => $token,
        'token_sah' => $tokenSah,
        'pesan' => $pesan,
        'username' => $username,
    ];
}
