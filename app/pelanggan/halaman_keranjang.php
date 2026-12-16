<?php

declare(strict_types=1);

if ($post) {
    if (!$tokenSah) {
        http_response_code(403);
        $pesanKeranjang = 'Permintaan tidak valid. Muat ulang halaman dan coba lagi.';
    } else {
        try {
            $aksi = $_POST['aksi'] ?? '';
            $kunci = $_POST['item'] ?? '';
            if (!is_string($aksi) || !is_string($kunci)) {
                throw new InvalidArgumentException('Tindakan keranjang tidak valid.');
            }

            $keranjang = $aksi === 'kosongkan'
                ? []
                : ubahItemKeranjang($keranjang, $kunci, $aksi, $conn, $katalog);

            if ($keranjang === []) {
                unset($_SESSION['keranjang'], $_SESSION['konteks_pesanan']);
            } else {
                $_SESSION['keranjang'] = $keranjang;
            }

            header('Location: ?r=keranjang', true, 303);
            exit;
        } catch (InvalidArgumentException $kesalahan) {
            http_response_code(422);
            $pesanKeranjang = $kesalahan->getMessage();
        }
    }
}

?>
<p class="navigasi-kembali"><a class="tautan-kembali" href="./" aria-label="Kembali ke katalog">Katalog</a></p>
<h2 id="judul-keranjang">Keranjang</h2>
<?php if ($pesanKeranjang !== null): ?>
    <p id="pesan-keranjang" role="alert"><?= htmlspecialchars($pesanKeranjang, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<?php if ($keranjang === []): ?>
    <p>Keranjang masih kosong.</p>
<?php else: ?>
    <div class="daftar-keranjang">
        <?php foreach ($keranjang as $kunci => $item): ?>
            <?php
            $namaMenu = htmlspecialchars($item['nama'], ENT_QUOTES, 'UTF-8');
            $subtotalSen = $item['harga_satuan_sen'] * $item['kuantitas'];
            ?>
            <article class="menu-card">
                <h3><?= $namaMenu ?></h3>
                <?php if ($item['pilihan'] !== []): ?>
                    <p><?= htmlspecialchars(implode(', ', $item['pilihan']), ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
                <?php if ($item['catatan'] !== ''): ?>
                    <p>Catatan: <?= htmlspecialchars($item['catatan'], ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
                <p><?= formatHargaKeranjang($item['harga_satuan_sen']) ?> per item</p>
                <p class="menu-price"><?= formatHargaKeranjang($subtotalSen) ?></p>

                <form class="kontrol-item" method="post" action="?r=keranjang">
                    <input type="hidden" name="token" value="<?= $tokenKeranjang ?>">
                    <input type="hidden" name="item" value="<?= $kunci ?>">
                    <button type="submit" name="aksi" value="kurangi" aria-label="Kurangi <?= $namaMenu ?>"<?= $item['kuantitas'] === 1 ? ' disabled' : '' ?>>&minus;</button>
                    <span><?= $item['kuantitas'] ?></span>
                    <button type="submit" name="aksi" value="tambah" aria-label="Tambah <?= $namaMenu ?>"<?= $item['kuantitas'] >= 65535 ? ' disabled' : '' ?>>+</button>
                    <button class="hapus-item" type="submit" name="aksi" value="hapus" aria-label="Hapus <?= $namaMenu ?>">Hapus</button>
                </form>
                <small class="pesan-kontrol-keranjang" role="status"></small>
            </article>
        <?php endforeach; ?>
    </div>
    <p><strong id="total-keranjang">Total keranjang <?= formatHargaKeranjang($ringkasanKeranjang['total_sen']) ?></strong></p>
    <p><a class="tautan-checkout" href="?r=checkout">Lanjut ke checkout</a></p>
    <details class="konfirmasi-keranjang">
        <summary class="aksi-kosongkan-keranjang">Kosongkan keranjang</summary>
        <div class="isi-konfirmasi-keranjang">
            <h3>Hapus semua item dari keranjang?</h3>
            <form method="post" action="?r=keranjang">
                <input type="hidden" name="token" value="<?= $tokenKeranjang ?>">
                <a class="aksi-kosongkan-keranjang" href="?r=keranjang" data-batal-kosongkan>Batal</a>
                <button class="aksi-kosongkan-keranjang" name="aksi" value="kosongkan" type="submit">Ya, kosongkan</button>
            </form>
        </div>
    </details>
<?php endif; ?>
