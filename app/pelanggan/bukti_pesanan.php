<?php

declare(strict_types=1);

$kodeBukti = $_GET['kode'] ?? '';
$buktiPesanan = is_string($kodeBukti) && in_array($kodeBukti, $_SESSION['bukti_checkout'] ?? [], true)
    ? ambilBuktiPesanan($conn, $kodeBukti)
    : null;

$pesanSnap = $buktiPesanan === null ? null : ($_SESSION['pesan_snap'][$kodeBukti] ?? null);
if ($buktiPesanan !== null) {
    unset($_SESSION['pesan_snap'][$kodeBukti]);
}
$aksiSnap = $_POST['aksi'] ?? null;
$bisaBukaSnap = $buktiPesanan !== null
    && $buktiPesanan['status_bayar'] === 'menunggu_digital'
    && $buktiPesanan['status'] === 'baru';
$tokenSnapEmbed = $bisaBukaSnap ? ($_SESSION['token_snap'][$kodeBukti] ?? null) : null;
$clientKeySnapEmbed = $tokenSnapEmbed !== null ? clientKeySandbox() : null;
if ($buktiPesanan === null) {
    http_response_code(404);
} elseif ($post) {
    if (!$tokenSah) {
        http_response_code(403);
        $pesanSnap = 'Permintaan tidak valid. Muat ulang halaman dan coba lagi.';
    } elseif (!$bisaBukaSnap || !in_array($aksiSnap, ['bayar_digital', 'cek_bayar_digital'], true)) {
        http_response_code(422);
        $pesanSnap = 'Pesanan ini tidak dapat dibayar melalui Snap.';
    } else {
        try {
            $serverKey = serverKeySandbox();
            validasiMetodePembayaran($buktiPesanan['metode_bayar'], $buktiPesanan['total_sen'], $serverKey !== null);
            if ($aksiSnap === 'cek_bayar_digital') {
                cekStatusMidtransSandbox($conn, $buktiPesanan, $serverKey);
                header('Location: ' . tautanBuktiPesanan($kodeBukti), true, 303);
                exit;
            }

            siapkanTokenSnapSandbox($buktiPesanan);
            header('Location: ' . tautanBuktiPesanan($kodeBukti), true, 303);
            exit;
        } catch (mysqli_sql_exception $kesalahan) {
            error_log('Pembaruan pembayaran Midtrans gagal, kode MySQL ' . $kesalahan->getCode());
            http_response_code(500);
            $pesanSnap = 'Status pembayaran belum bisa disimpan. Silakan coba lagi.';
        } catch (InvalidArgumentException | RuntimeException $kesalahan) {
            http_response_code(422);
            $pesanSnap = $kesalahan->getMessage();
        }
    }
}

?>
<p class="navigasi-kembali"><a class="tautan-kembali" href="./" aria-label="Kembali ke katalog">Katalog</a></p>

<?php if ($buktiPesanan === null): ?>
    <h2>Bukti pesanan tidak ditemukan.</h2>
<?php else: ?>
    <section class="checkout-bagian" aria-labelledby="judul-bukti">
        <h2 id="judul-bukti">Bukti pesanan</h2>
        <p>Order ID <strong><?= htmlspecialchars($buktiPesanan['kode'], ENT_QUOTES, 'UTF-8') ?></strong></p>
        <p><?= htmlspecialchars($buktiPesanan['nama'], ENT_QUOTES, 'UTF-8') ?></p>
        <?php if ($buktiPesanan['meja'] !== null): ?>
            <p>Dine-in &middot; Meja <?= (int) $buktiPesanan['meja'] ?></p>
        <?php else: ?>
            <p>Takeaway</p>
        <?php endif; ?>
        <p>Status pesanan: <?= htmlspecialchars(ucfirst($buktiPesanan['status']), ENT_QUOTES, 'UTF-8') ?></p>
        <p>Metode pembayaran: <?= labelMetodePembayaran($buktiPesanan['metode_bayar']) ?></p>
        <p>Status pembayaran: <?= labelPembayaranPesanan($buktiPesanan['status_bayar'], $buktiPesanan['status']) ?></p>
        <?php if ($buktiPesanan['status_bayar'] === 'menunggu_kasir' && $buktiPesanan['status'] !== 'dibatalkan'): ?>
            <p>Tunjukkan Order ID ini kepada kasir untuk membayar.</p>
        <?php elseif ($bisaBukaSnap): ?>
            <?php if ($pesanSnap !== null): ?>
                <p role="alert"><?= htmlspecialchars($pesanSnap, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <form class="form-keranjang" method="post" action="?r=bukti-pesanan&amp;kode=<?= rawurlencode($kodeBukti) ?>">
                <input type="hidden" name="token" value="<?= $tokenKeranjang ?>">
                <button id="coba-lagi-snap" type="submit" name="aksi" value="bayar_digital"<?= $clientKeySnapEmbed !== null ? ' hidden' : '' ?>>Coba lagi</button>
                <button type="submit" name="aksi" value="cek_bayar_digital">Cek status pembayaran</button>
            </form>
        <?php endif; ?>
    </section>

    <?php if ($clientKeySnapEmbed !== null): ?>
        <section class="pembayaran-snap" aria-labelledby="judul-pembayaran-snap">
            <h3 id="judul-pembayaran-snap">Pembayaran Sandbox</h3>
            <p id="pesan-snap-embed" role="status"></p>
            <div id="snap-di-halaman" data-token="<?= htmlspecialchars($tokenSnapEmbed, ENT_QUOTES, 'UTF-8') ?>" hidden></div>
            <noscript>Aktifkan JavaScript untuk menampilkan pembayaran.</noscript>
        </section>
    <?php endif; ?>

    <section class="checkout-bagian" aria-labelledby="judul-rincian-bukti">
        <h3 id="judul-rincian-bukti">Rincian pesanan</h3>
        <ul>
            <?php foreach ($buktiPesanan['item'] as $item): ?>
                <li>
                    <?= $item['kuantitas'] ?> &times; <?= htmlspecialchars($item['nama'], ENT_QUOTES, 'UTF-8') ?>
                    <?php if ($item['pilihan'] !== []): ?>
                        (<?= htmlspecialchars(implode(', ', $item['pilihan']), ENT_QUOTES, 'UTF-8') ?>)
                    <?php endif; ?>
                    <?= formatHargaKeranjang($item['harga_satuan_sen'] * $item['kuantitas']) ?>
                    <?php if ($item['catatan'] !== null): ?>
                        <p>Catatan: <?= htmlspecialchars($item['catatan'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
        <dl class="checkout-tagihan">
            <dt>Subtotal menu</dt>
            <dd><?= formatHargaKeranjang($buktiPesanan['subtotal_sen']) ?></dd>
            <dt>Pajak <?= $buktiPesanan['pajak_persen'] ?>%</dt>
            <dd><?= formatHargaKeranjang($buktiPesanan['pajak_sen']) ?></dd>
            <dt><strong>Total tagihan</strong></dt>
            <dd><strong><?= formatHargaKeranjang($buktiPesanan['total_sen']) ?></strong></dd>
        </dl>
    </section>
<?php endif; ?>
