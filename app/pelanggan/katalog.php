<?php

declare(strict_types=1);

function ambilKatalog(mysqli $conn): array
{
    // LEFT JOIN mempertahankan status outlet meski katalog masih kosong.
    $sql = 'SELECT o.outlet_id, o.is_menerima_pesanan,
                   k.kategori_id, k.nama_kategori,
                   m.menu_id, m.nama_menu, m.deskripsi, m.harga, m.jalur_foto, m.is_habis
            FROM outlet o
            LEFT JOIN kategori k ON k.outlet_id = o.outlet_id
            LEFT JOIN menu m ON m.kategori_id = k.kategori_id AND m.is_aktif = TRUE
            WHERE o.outlet_id = (SELECT MIN(outlet_id) FROM outlet HAVING COUNT(*) = 1)
            ORDER BY k.urutan_tampil, k.kategori_id, m.menu_id';
    $hasil = mysqli_query($conn, $sql);
    $baris = mysqli_fetch_assoc($hasil);
    $katalog = [
        'outlet_id' => isset($baris['outlet_id']) ? (int) $baris['outlet_id'] : null,
        'menerima_pesanan' => (bool) ($baris['is_menerima_pesanan'] ?? false),
        'kategori' => [],
    ];

    while ($baris !== null) {
        if ($baris['menu_id'] !== null) {
            $kategoriId = (int) $baris['kategori_id'];
            if (!isset($katalog['kategori'][$kategoriId])) {
                $katalog['kategori'][$kategoriId] = [
                    'nama' => $baris['nama_kategori'],
                    'menu' => [],
                ];
            }

            $katalog['kategori'][$kategoriId]['menu'][(int) $baris['menu_id']] = [
                'nama' => $baris['nama_menu'],
                'deskripsi' => $baris['deskripsi'],
                'harga' => $baris['harga'],
                'foto' => $baris['jalur_foto'],
                'habis' => (bool) $baris['is_habis'],
            ];
        }

        $baris = mysqli_fetch_assoc($hasil);
    }

    return $katalog;
}


function ambilOpsiMenu(mysqli $conn, int $menuId): array
{
    $sql = 'SELECT g.grup_opsi_id, g.nama_grup, g.pilihan_min, g.pilihan_maks,
                   p.pilihan_opsi_id, p.nama_pilihan, p.harga_tambahan
            FROM grup_opsi g
            LEFT JOIN pilihan_opsi p ON p.grup_opsi_id = g.grup_opsi_id AND p.is_aktif = TRUE
            WHERE g.menu_id = ? AND g.pilihan_maks > 0
            ORDER BY g.grup_opsi_id, p.pilihan_opsi_id';
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $menuId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $grupId, $namaGrup, $minimum, $maksimum, $pilihanId, $namaPilihan, $hargaTambahan);

    $grup = [];
    while (mysqli_stmt_fetch($stmt)) {
        if (!isset($grup[$grupId])) {
            $grup[$grupId] = [
                'nama' => $namaGrup,
                'minimum' => (int) $minimum,
                'maksimum' => (int) $maksimum,
                'pilihan' => [],
            ];
        }

        if ($pilihanId !== null) {
            $grup[$grupId]['pilihan'][$pilihanId] = [
                'nama' => $namaPilihan,
                'harga' => $hargaTambahan,
            ];
        }
    }
    mysqli_stmt_close($stmt);

    return $grup;
}

function cariMenuKatalog(array $katalog, int $menuId): ?array
{
    foreach ($katalog['kategori'] as $kategori) {
        if (isset($kategori['menu'][$menuId])) {
            return $kategori['menu'][$menuId];
        }
    }

    return null;
}

function tampilkanKatalog(array $katalog): void
{
    ?>
    <?php if ($katalog['kategori'] !== []): ?>
        <div class="menu-search">
            <label for="cari-menu">Cari menu</label>
            <input id="cari-menu" type="search" autocomplete="off" placeholder="Nama minuman atau makanan">
        </div>

        <nav class="category-nav" aria-label="Kategori menu">
            <ul>
                <?php foreach ($katalog['kategori'] as $kategoriId => $kategori): ?>
                    <li><a href="#kategori-<?= $kategoriId ?>"><?= htmlspecialchars($kategori['nama'], ENT_QUOTES, 'UTF-8') ?></a></li>
                <?php endforeach; ?>
            </ul>
        </nav>

        <p id="status-pencarian" class="search-status" role="status"></p>
    <?php endif; ?>
    <?php if ($katalog['kategori'] === []): ?>
        <p>Belum ada menu di katalog.</p>
    <?php endif; ?>

    <?php foreach ($katalog['kategori'] as $kategoriId => $kategori): ?>
        <section id="kategori-<?= $kategoriId ?>" class="catalog-category" aria-labelledby="judul-kategori-<?= $kategoriId ?>">
            <h2 id="judul-kategori-<?= $kategoriId ?>"><?= htmlspecialchars($kategori['nama'], ENT_QUOTES, 'UTF-8') ?></h2>

            <div class="grid-katalog">
                <?php foreach ($kategori['menu'] as $menuId => $menu): ?>
                    <article class="menu-card kartu-katalog">
                        <?php if ($menu['foto'] !== null && $menu['foto'] !== ''): ?>
                            <img class="foto-katalog" src="./<?= htmlspecialchars($menu['foto'], ENT_QUOTES, 'UTF-8') ?>"
                                alt="" width="768" height="768" loading="lazy" decoding="async">
                        <?php endif; ?>
                        <div class="isi-kartu-katalog">
                            <h3><a href="?r=detail-menu&amp;menu=<?= $menuId ?>"><?= htmlspecialchars($menu['nama'], ENT_QUOTES, 'UTF-8') ?></a></h3>
                            <p><?= htmlspecialchars($menu['deskripsi'], ENT_QUOTES, 'UTF-8') ?></p>
                            <?php if ($menu['habis']): ?>
                                <p class="menu-status">Habis</p>
                            <?php endif; ?>
                            <p class="menu-price"><?= formatHargaMenu($menu['harga']) ?></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>
    <?php
}
