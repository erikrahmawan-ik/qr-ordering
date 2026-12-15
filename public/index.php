<?php

declare(strict_types=1);

$jalurAplikasi = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
session_name('qr_ordering_session');
session_start(['cookie_path' => $jalurAplikasi]);

$pesanMeja = null;

if (($_GET['source'] ?? null) === 'qr-code-table') {
    $pesanMeja = 'Meja tidak ditemukan atau tidak aktif. Silakan pindai ulang kode QR di meja Anda.';
    $nomorMeja = filter_var($_GET['table'] ?? null, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 65535],
    ]);

    if ($nomorMeja !== false) {
        $conn = require dirname(__DIR__) . '/config/database.php';

        // Instalasi ini melayani satu outlet. Nomor meja hanya unik di dalam outlet.
        $sql = 'SELECT meja_id, nomor_meja
                FROM meja
                WHERE outlet_id = (SELECT MIN(outlet_id) FROM outlet HAVING COUNT(*) = 1)
                  AND nomor_meja = ? AND is_aktif = TRUE';
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'i', $nomorMeja);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $mejaId, $nomorMejaAktif);

        if (mysqli_stmt_fetch($stmt)) {
            $_SESSION['konteks_pesanan'] = [
                'jenis_layanan' => 'dine_in',
                'meja_id' => (int) $mejaId,
                'nomor_meja' => (int) $nomorMejaAktif,
            ];
            $pesanMeja = null;
        }
    }
}

$konteksPesanan = $_SESSION['konteks_pesanan'] ?? [];

$config = require dirname(__DIR__) . '/config/app.php';
$appName = htmlspecialchars($config['app_name'], ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $appName ?></title>
    <link rel="stylesheet" href="assets/css/katalog.css">
</head>
<body>
    <header class="outlet-header">
        <h1><?= $appName ?></h1>
        <?php if (($konteksPesanan['jenis_layanan'] ?? null) === 'dine_in'): ?>
            <p>Dine-in &middot; Meja <?= (int) $konteksPesanan['nomor_meja'] ?></p>
        <?php endif; ?>
        <?php if ($pesanMeja !== null): ?>
            <p><?= $pesanMeja ?></p>
        <?php endif; ?>
        <p class="outlet-status">
            <strong>Tutup</strong>
            <span>Outlet sedang tidak menerima pesanan.</span>
        </p>
    </header>

    <nav class="category-nav" aria-label="Kategori menu">
        <ul>
            <li><a href="#kopi">Kopi</a></li>
            <li><a href="#non-kopi">Non-Kopi</a></li>
        </ul>
    </nav>

    <main class="catalog">
        <!-- Data contoh sampai katalog dibaca dari database. -->
        <section id="kopi" class="catalog-category" aria-labelledby="judul-kopi">
            <h2 id="judul-kopi">Kopi</h2>
            <article class="menu-card">
                <h3>Kopi Susu Gula Aren</h3>
                <p>Espresso, susu, dan gula aren.</p>
                <p class="menu-price">Rp20.000</p>
            </article>
        </section>

        <section id="non-kopi" class="catalog-category" aria-labelledby="judul-non-kopi">
            <h2 id="judul-non-kopi">Non-Kopi</h2>
            <article class="menu-card">
                <h3>Matcha Latte</h3>
                <p>Matcha dengan susu.</p>
                <p class="menu-price">Rp24.000</p>
                <p class="menu-status">Habis</p>
            </article>
        </section>
    </main>
</body>
</html>
