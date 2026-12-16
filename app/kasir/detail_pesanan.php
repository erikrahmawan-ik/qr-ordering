<?php

declare(strict_types=1);

$kode = $_GET['kode'] ?? '';
$pesananKasir = is_string($kode) && $kode !== '' && strlen($kode) <= 32
    ? ambilBuktiPesanan($conn, $kode, $outletId)
    : null;
$infoKasir = null;
$catatanPembatalan = null;

if ($pesananKasir === null) {
    http_response_code(404);
} elseif ($ruteKasir === 'kasir/struk') {
    if (!bolehCetakStruk($pesananKasir)) {
        http_response_code(409);
        $pesanKasir = 'Struk tersedia untuk pesanan lunas yang masih berlaku.';
    }
} else {
    if ($pesananKasir['status'] === 'dibatalkan') {
        $catatanPembatalan = ambilCatatanPembatalanKasir($conn, $outletId, $pesananKasir['id']);
    }
    $infoPesanan = $_SESSION['info_pesanan_kasir'] ?? null;
    if (($infoPesanan['kode'] ?? null) === $pesananKasir['kode']) {
        $infoKasir = $infoPesanan['pesan'];
        unset($_SESSION['info_pesanan_kasir']);
    }

    if ($postKasir) {
        if (!$tokenSahKasir) {
            http_response_code(403);
            $pesanKasir = 'Permintaan tidak valid. Muat ulang halaman dan coba lagi.';
        } else {
            try {
                $aksi = $_POST['aksi'] ?? null;
                $alasan = $_POST['alasan'] ?? '';
                $pesananId = $pesananKasir['id'];
                $stafId = $kasir['staf_id'];
                $pesan = match ($aksi) {
                    'konfirmasi_bayar' => konfirmasiPembayaranKasir($conn, $pesananId, $stafId)
                        ? 'Pembayaran sudah dikonfirmasi.'
                        : 'Pembayaran sudah tercatat lunas.',
                    'diproses', 'selesai' => ubahStatusPesananKasir($conn, $pesananId, $stafId, $aksi)
                        ? 'Pesanan sekarang ' . ucfirst($aksi) . '.'
                        : 'Pesanan sudah berstatus ' . ucfirst($aksi) . '.',
                    'batalkan' => batalkanPesananKasir($conn, $pesananId, $stafId, is_string($alasan) ? $alasan : '')
                        ? 'Pesanan dibatalkan.'
                        : 'Pesanan sudah dibatalkan.',
                    default => throw new DomainException('Tindakan pesanan tidak dikenal.'),
                };

                $_SESSION['info_pesanan_kasir'] = ['kode' => $pesananKasir['kode'], 'pesan' => $pesan];
                header('Location: ?r=kasir/detail&kode=' . rawurlencode($pesananKasir['kode']), true, 303);
                exit;
            } catch (DomainException $kesalahan) {
                http_response_code(422);
                $pesanKasir = $kesalahan->getMessage();
            }
        }
    }
}

if ($ruteKasir === 'kasir/struk') {
    return;
}

?>
<p class="navigasi-kembali"><a class="tautan-kembali" href="?r=kasir/pesanan" aria-label="Kembali ke antrean pesanan">Antrean pesanan</a></p>
<?php if ($pesananKasir === null): ?>
    <h2>Pesanan tidak ditemukan.</h2>
<?php else: ?>
    <?php if ($infoKasir !== null): ?>
        <p role="status"><?= htmlspecialchars($infoKasir, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
    <section class="checkout-bagian" aria-labelledby="judul-detail-kasir">
        <h2 id="judul-detail-kasir"><?= htmlspecialchars($pesananKasir['kode'], ENT_QUOTES, 'UTF-8') ?></h2>
        <p><?= htmlspecialchars($pesananKasir['nama'], ENT_QUOTES, 'UTF-8') ?></p>
        <p><?= $pesananKasir['meja'] === null ? 'Takeaway' : 'Dine-in &middot; Meja ' . (int) $pesananKasir['meja'] ?></p>
        <p>Status pesanan: <?= htmlspecialchars(ucfirst($pesananKasir['status']), ENT_QUOTES, 'UTF-8') ?></p>
        <p>Status pembayaran: <?= labelPembayaranPesanan($pesananKasir['status_bayar'], $pesananKasir['status']) ?></p>

        <ul>
            <?php foreach ($pesananKasir['item'] as $item): ?>
                <li>
                    <?= $item['kuantitas'] ?> &times; <?= htmlspecialchars($item['nama'], ENT_QUOTES, 'UTF-8') ?>
                    <?php if ($item['pilihan'] !== []): ?>
                        (<?= htmlspecialchars(implode(', ', $item['pilihan']), ENT_QUOTES, 'UTF-8') ?>)
                    <?php endif; ?>
                    <?php if ($item['catatan'] !== null): ?>
                        <p>Catatan: <?= htmlspecialchars($item['catatan'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>

        <dl class="checkout-tagihan">
            <dt>Subtotal menu</dt>
            <dd><?= formatHargaKeranjang($pesananKasir['subtotal_sen']) ?></dd>
            <dt>Pajak <?= $pesananKasir['pajak_persen'] ?>%</dt>
            <dd><?= formatHargaKeranjang($pesananKasir['pajak_sen']) ?></dd>
            <dt><strong>Total tagihan</strong></dt>
            <dd><strong><?= formatHargaKeranjang($pesananKasir['total_sen']) ?></strong></dd>
        </dl>
    </section>


    <?php
    $tindakan = match ([$pesananKasir['status'], $pesananKasir['status_bayar']]) {
        ['baru', 'menunggu_kasir'] => ['konfirmasi_bayar', 'Konfirmasi pembayaran'],
        ['baru', 'lunas'] => ['diproses', 'Proses pesanan'],
        ['diproses', 'lunas'] => ['selesai', 'Selesaikan pesanan'],
        default => null,
    };
    ?>

    <?php $bisaCetak = bolehCetakStruk($pesananKasir); ?>
    <?php if ($tindakan !== null || $bisaCetak): ?>
        <div class="aksi-pesanan-kasir">
            <?php if ($tindakan !== null): ?>
                <form class="form-keranjang" method="post" action="?r=kasir/detail&amp;kode=<?= rawurlencode($pesananKasir['kode']) ?>">
                    <input type="hidden" name="token" value="<?= $tokenKasir ?>">
                    <button type="submit" name="aksi" value="<?= $tindakan[0] ?>"><?= $tindakan[1] ?></button>
                </form>
            <?php endif; ?>
            <?php if ($bisaCetak): ?>
                <a class="tautan-staf" href="?r=kasir/struk&amp;kode=<?= rawurlencode($pesananKasir['kode']) ?>">Cetak struk</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    <?php if ($pesananKasir['status_bayar'] === 'menunggu_digital'): ?>
        <p>Tunggu hasil pembayaran digital sebelum memproses atau membatalkan pesanan.</p>
    <?php elseif (in_array($pesananKasir['status'], ['baru', 'diproses'], true)): ?>
        <section class="checkout-bagian" aria-labelledby="judul-batal-kasir">
            <h3 id="judul-batal-kasir">Batalkan pesanan</h3>
            <?php if ($pesananKasir['status_bayar'] === 'lunas'): ?>
                <p>Riwayat pembayaran Lunas tetap tercatat setelah pembatalan.</p>
            <?php endif; ?>
            <form class="form-keranjang" method="post" action="?r=kasir/detail&amp;kode=<?= rawurlencode($pesananKasir['kode']) ?>">
                <input type="hidden" name="token" value="<?= $tokenKasir ?>">
                <div class="isian-keranjang">
                    <label for="alasan-pembatalan">Alasan pembatalan</label>
                    <textarea id="alasan-pembatalan" name="alasan" rows="2" required></textarea>
                </div>
                <button type="submit" name="aksi" value="batalkan">Batalkan pesanan</button>
            </form>
        </section>
    <?php elseif ($catatanPembatalan !== null): ?>
        <section class="checkout-bagian" aria-labelledby="judul-catatan-batal">
            <h3 id="judul-catatan-batal">Catatan pembatalan</h3>
            <p><?= htmlspecialchars($catatanPembatalan['alasan'], ENT_QUOTES, 'UTF-8') ?></p>
            <p><?= htmlspecialchars($catatanPembatalan['staf'], ENT_QUOTES, 'UTF-8') ?> &middot; <?= htmlspecialchars($catatanPembatalan['waktu'], ENT_QUOTES, 'UTF-8') ?></p>
        </section>
    <?php endif; ?>
<?php endif; ?>
