<?php

declare(strict_types=1);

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
