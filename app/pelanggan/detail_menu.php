<?php

declare(strict_types=1);

$menuId = filter_var($_GET['menu'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 4294967295],
]);
$detailMenu = $menuId === false ? null : cariMenuKatalog($katalog, $menuId);

if ($detailMenu === null) {
    http_response_code(404);
} else {
    $grupOpsi = ambilOpsiMenu($conn, $menuId);
    if ($post) {
        if (!$tokenSah) {
            http_response_code(403);
            $pesanKeranjang = 'Permintaan tidak valid. Muat ulang halaman dan coba lagi.';
        } else {
            try {
                $item = buatItemKeranjang($menuId, $detailMenu, $grupOpsi, $_POST);
                $_SESSION['keranjang'] = tambahItemKeranjang($keranjang, $item);
                $_SESSION['pesan_tambah_keranjang'] = $detailMenu['nama'] . ' ditambahkan ke keranjang.';
                header('Location: ./', true, 303);
                exit;
            } catch (InvalidArgumentException $kesalahan) {
                http_response_code(422);
                $pesanKeranjang = $kesalahan->getMessage();
            }
        }
    }
}

?>
<p class="navigasi-kembali"><a class="tautan-kembali" href="./" aria-label="Kembali ke katalog">Katalog</a></p>

<?php if ($detailMenu === null): ?>
    <h2>Menu tidak ditemukan.</h2>
<?php else: ?>
    <?php $adaFotoMenu = $detailMenu['foto'] !== null && $detailMenu['foto'] !== ''; ?>
    <article class="menu-card detail-menu<?= $adaFotoMenu ? ' dengan-foto' : '' ?>">
        <?php if ($adaFotoMenu): ?>
            <img class="foto-detail-menu" src="./<?= htmlspecialchars($detailMenu['foto'], ENT_QUOTES, 'UTF-8') ?>"
                alt="" width="768" height="768" decoding="async">
        <?php endif; ?>
        <div class="isi-detail-menu">
            <h2><?= htmlspecialchars($detailMenu['nama'], ENT_QUOTES, 'UTF-8') ?></h2>
            <p><?= htmlspecialchars($detailMenu['deskripsi'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php if ($detailMenu['habis']): ?>
                <p class="menu-status">Habis</p>
            <?php endif; ?>

            <form class="form-keranjang" method="post" action="?r=detail-menu&amp;menu=<?= $menuId ?>">
                <input type="hidden" name="token" value="<?= $tokenKeranjang ?>">
                <?php if ($pesanKeranjang !== null): ?>
                    <p class="menu-status" role="alert"><?= htmlspecialchars($pesanKeranjang, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
                <?php $dapatDitambahkan = !$detailMenu['habis']; ?>

                <?php if ($grupOpsi !== []): ?>
                    <div id="opsi-menu" class="opsi-menu" data-harga-dasar="<?= $detailMenu['harga'] ?>">
                        <?php foreach ($grupOpsi as $grupId => $grup): ?>
                            <?php if ($grup['pilihan'] === [] && $grup['minimum'] === 0) { continue; } ?>
                            <?php
                            $opsiKurang = count($grup['pilihan']) < $grup['minimum'];
                            $dapatDitambahkan = $dapatDitambahkan && !$opsiKurang;
                            ?>
                            <fieldset data-maksimum="<?= $grup['maksimum'] ?>"<?= $detailMenu['habis'] || $opsiKurang ? ' disabled' : '' ?>>
                                <legend id="grup-opsi-<?= $grupId ?>"><?= htmlspecialchars($grup['nama'], ENT_QUOTES, 'UTF-8') ?></legend>
                                <?php if ($opsiKurang): ?>
                                    <p>Pilihan wajib sedang tidak tersedia.</p>
                                <?php elseif ($grup['maksimum'] === 1 && strcasecmp(trim($grup['nama']), 'Suhu') === 0): ?>
                                    <?php if ($grup['minimum'] === 0): ?>
                                        <p>Opsional.</p>
                                    <?php endif; ?>
                                    <div class="pilihan-suhu">
                                        <?php if ($grup['minimum'] === 0): ?>
                                            <label><input type="radio" name="opsi[<?= $grupId ?>]" value="" checked> Tanpa pilihan</label>
                                        <?php endif; ?>
                                        <?php foreach ($grup['pilihan'] as $pilihanId => $pilihan): ?>
                                            <label>
                                                <input type="radio" name="opsi[<?= $grupId ?>]" value="<?= $pilihanId ?>"
                                                    data-harga="<?= $pilihan['harga'] ?>"<?= $grup['minimum'] > 0 ? ' required' : '' ?>>
                                                <span><?= htmlspecialchars($pilihan['nama'], ENT_QUOTES, 'UTF-8') ?><?= (float) $pilihan['harga'] > 0 ? ' (+' . formatHargaMenu($pilihan['harga']) . ')' : '' ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                <?php elseif ($grup['maksimum'] === 1): ?>
                                    <select name="opsi[<?= $grupId ?>]" aria-labelledby="grup-opsi-<?= $grupId ?>"<?= $grup['minimum'] > 0 ? ' required' : '' ?>>
                                        <option value=""><?= $grup['minimum'] > 0 ? 'Pilih satu opsi (wajib)' : 'Tanpa tambahan' ?></option>
                                        <?php foreach ($grup['pilihan'] as $pilihanId => $pilihan): ?>
                                            <option value="<?= $pilihanId ?>" data-harga="<?= $pilihan['harga'] ?>">
                                                <?= htmlspecialchars($pilihan['nama'], ENT_QUOTES, 'UTF-8') ?>
                                                <?= (float) $pilihan['harga'] > 0 ? ' (+' . formatHargaMenu($pilihan['harga']) . ')' : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php else: ?>
                                    <p><?= $grup['minimum'] > 0 ? 'Pilih ' . $grup['minimum'] . ' sampai ' . $grup['maksimum'] . ' opsi.' : 'Opsional, maksimal ' . $grup['maksimum'] . ' opsi.' ?></p>
                                    <?php foreach ($grup['pilihan'] as $pilihanId => $pilihan): ?>
                                        <label class="opsi-centang">
                                            <input type="checkbox" name="opsi[<?= $grupId ?>][]" value="<?= $pilihanId ?>" data-harga="<?= $pilihan['harga'] ?>">
                                            <span>
                                                <?= htmlspecialchars($pilihan['nama'], ENT_QUOTES, 'UTF-8') ?>
                                                <?= (float) $pilihan['harga'] > 0 ? ' (+' . formatHargaMenu($pilihan['harga']) . ')' : '' ?>
                                            </span>
                                        </label>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </fieldset>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <p class="menu-price">Harga per item <output id="harga-detail-menu"><?= formatHargaMenu($detailMenu['harga']) ?></output></p>
                <?php if ($dapatDitambahkan): ?>
                    <div class="isian-keranjang">
                        <label for="kuantitas-menu">Jumlah</label>
                        <input id="kuantitas-menu" name="kuantitas" type="number" value="1" min="1" max="65535" required>
                        <label for="catatan-menu">Catatan (opsional)</label>
                        <textarea id="catatan-menu" name="catatan" rows="2"></textarea>
                    </div>
                    <button type="submit">Tambah ke Keranjang</button>
                <?php endif; ?>
            </form>
        </div>
    </article>
<?php endif; ?>
