<?php

declare(strict_types=1);

$sandboxAktif = pembayaranSandboxAktif();
$checkout = null;
$pesanCheckout = null;
$identitasCheckout = null;
$tinjauan = $_SESSION['tinjauan_checkout'] ?? null;
$aksiCheckout = $post ? ($_POST['aksi_checkout'] ?? 'tinjau') : null;
$isianCheckout = bacaIsianCheckout($post && $aksiCheckout !== 'pesan' ? $_POST : ($tinjauan['isian'] ?? []));
$kunciKirim = $_POST['kunci_checkout'] ?? '';

if ($post && !$tokenSah) {
    http_response_code(403);
    $pesanCheckout = 'Permintaan tidak valid. Muat ulang halaman dan coba lagi.';
} else {
    try {
        if ($aksiCheckout === 'pesan') {
            if (!is_string($kunciKirim) || $kunciKirim === '') {
                throw new InvalidArgumentException('Tinjau pesanan sebelum mengirimnya.');
            }

            $kode = $_SESSION['bukti_checkout'][$kunciKirim] ?? null;
            if ($kode === null) {
                if ($outletId === null || $tinjauan === null || !hash_equals($tinjauan['kunci'], $kunciKirim)) {
                    throw new InvalidArgumentException('Tinjau pesanan terbaru sebelum mengirimnya.');
                }

                $kode = simpanPesananCheckout(
                    $conn, $outletId, $keranjang, $konteksPesanan, $tinjauan, $config['pajak_persen']
                );
                $_SESSION['bukti_checkout'][$kunciKirim] = $kode;
                unset($_SESSION['keranjang'], $_SESSION['konteks_pesanan'], $_SESSION['tinjauan_checkout']);
            }

            $tujuan = tautanBuktiPesanan($kode);
            $pesanan = ambilBuktiPesanan($conn, $kode, $outletId);
            if ($pesanan !== null && $pesanan['status'] === 'baru'
                && $pesanan['status_bayar'] === 'menunggu_digital') {
                try {
                    siapkanTokenSnapSandbox($pesanan);
                    unset($_SESSION['pesan_snap'][$kode]);
                } catch (RuntimeException $kesalahan) {
                    $_SESSION['pesan_snap'][$kode] = 'Pesanan sudah disimpan. Halaman pembayaran belum bisa dibuka. Coba lagi dari bukti pesanan ini.';
                }
            }

            header('Location: ' . $tujuan, true, 303);
            exit;
        }

        if ($keranjang !== []) {
            if ($outletId === null) {
                throw new InvalidArgumentException('Outlet belum tersedia.');
            }
            $checkout = siapkanRingkasanCheckout($conn, $katalog, $keranjang, $config['pajak_persen']);

            if ($post) {
                if ($aksiCheckout !== 'tinjau') {
                    throw new InvalidArgumentException('Tindakan checkout tidak dikenal.');
                }
                $metodePembayaran = $isianCheckout['metode_pembayaran'];
                validasiMetodePembayaran($metodePembayaran, $checkout['tagihan']['total_sen'], $sandboxAktif);
                if (isset($_POST['email']) && !is_string($_POST['email'])) {
                    throw new InvalidArgumentException('Masukkan alamat email yang valid atau kosongkan kolom email.');
                }

                $identitasCheckout = validasiIdentitasCheckout($conn, $outletId, $konteksPesanan, $isianCheckout);
                if ($metodePembayaran !== 'bayar_di_kasir') {
                    $identitasCheckout['metode_pembayaran'] = $metodePembayaran;
                }
                $sidik = sidikTinjauanCheckout($outletId, $checkout, $identitasCheckout);
                $tinjauan = [
                    'kunci' => ($tinjauan['sidik'] ?? null) === $sidik ? $tinjauan['kunci'] : bin2hex(random_bytes(32)),
                    'isian' => $isianCheckout,
                    'sidik' => $sidik,
                ];
                $_SESSION['tinjauan_checkout'] = $tinjauan;
            }
        }
    } catch (InvalidArgumentException $kesalahan) {
        if ($post) {
            http_response_code(422);
        }
        $pesanCheckout = $kesalahan->getMessage();
    } catch (mysqli_sql_exception $kesalahan) {
        error_log($kesalahan->getMessage());
        http_response_code(500);
        $pesanCheckout = 'Pesanan belum bisa dikirim. Silakan coba kembali.';
    }
}

?>
<p class="navigasi-kembali"><a class="tautan-kembali" href="?r=keranjang" aria-label="Kembali ke keranjang">Keranjang</a></p>
<h2>Checkout</h2>

<?php if ($pesanCheckout !== null): ?>
    <p role="alert"><?= htmlspecialchars($pesanCheckout, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<?php if ($keranjang === []): ?>
    <p>Keranjang masih kosong. Tambahkan menu sebelum checkout.</p>
    <?php
    $buktiTerakhir = $_SESSION['bukti_checkout'] ?? [];
    $kodeTerakhir = end($buktiTerakhir);
    ?>
    <?php if (is_string($kodeTerakhir)): ?>
        <p><a href="<?= htmlspecialchars(tautanBuktiPesanan($kodeTerakhir), ENT_QUOTES, 'UTF-8') ?>">Lihat bukti pesanan terakhir</a></p>
    <?php endif; ?>
<?php elseif ($checkout !== null): ?>
    <section class="checkout-bagian" aria-labelledby="judul-ringkasan-checkout">
        <h3 id="judul-ringkasan-checkout">Ringkasan pesanan</h3>
        <?php if ($checkout['tagihan']['subtotal_sen'] !== $ringkasanKeranjang['total_sen']): ?>
            <p>Harga menu telah diperbarui. Periksa subtotal terbaru.</p>
        <?php endif; ?>
        <ul>
            <?php foreach ($checkout['item'] as $item): ?>
                <li>
                    <?= $item['kuantitas'] ?> &times; <?= htmlspecialchars($item['nama'], ENT_QUOTES, 'UTF-8') ?>
                    <?php if ($item['pilihan'] !== []): ?>
                        (<?= htmlspecialchars(implode(', ', $item['pilihan']), ENT_QUOTES, 'UTF-8') ?>)
                    <?php endif; ?>
                    <?= formatHargaKeranjang($item['harga_satuan_sen'] * $item['kuantitas']) ?>
                </li>
            <?php endforeach; ?>
        </ul>
        <dl class="checkout-tagihan">
            <dt>Subtotal menu</dt>
            <dd><?= formatHargaKeranjang($checkout['tagihan']['subtotal_sen']) ?></dd>
            <dt>Pajak <?= $checkout['tagihan']['pajak_persen'] ?>%</dt>
            <dd><?= formatHargaKeranjang($checkout['tagihan']['pajak_sen']) ?></dd>
            <dt><strong>Total tagihan</strong></dt>
            <dd><strong><?= formatHargaKeranjang($checkout['tagihan']['total_sen']) ?></strong></dd>
        </dl>
    </section>

    <?php if ($identitasCheckout === null): ?>
        <form method="post" action="?r=checkout" class="form-keranjang">
            <input type="hidden" name="token" value="<?= $tokenKeranjang ?>">
            <div class="isian-keranjang">
                <label for="nama-pemesan">Nama pemesan</label>
                <input id="nama-pemesan" name="nama" maxlength="100" autocomplete="name" required
                    value="<?= htmlspecialchars($isianCheckout['nama'], ENT_QUOTES, 'UTF-8') ?>">

                <label for="email-pemesan">Email (opsional)</label>
                <input id="email-pemesan" name="email" type="email" maxlength="254" autocomplete="email"
                    value="<?= htmlspecialchars($isianCheckout['email'], ENT_QUOTES, 'UTF-8') ?>">

                <?php if (($konteksPesanan['jenis_layanan'] ?? null) === 'dine_in'): ?>
                    <p>Dine-in &middot; Meja <?= (int) $konteksPesanan['nomor_meja'] ?></p>
                <?php else: ?>
                    <label for="jenis-layanan">Jenis layanan</label>
                    <select id="jenis-layanan" name="jenis_layanan" required>
                        <option value="">Pilih jenis layanan</option>
                        <option value="dine_in"<?= $isianCheckout['jenis_layanan'] === 'dine_in' ? ' selected' : '' ?>>Dine-in</option>
                        <option value="takeaway"<?= $isianCheckout['jenis_layanan'] === 'takeaway' ? ' selected' : '' ?>>Takeaway</option>
                    </select>
                    <label for="nomor-meja-checkout">Nomor meja (untuk Dine-in)</label>
                    <input id="nomor-meja-checkout" name="nomor_meja" type="number" min="1" max="65535"
                        value="<?= htmlspecialchars($isianCheckout['nomor_meja'], ENT_QUOTES, 'UTF-8') ?>">
                <?php endif; ?>
                <label for="metode-pembayaran">Metode pembayaran</label>
                <select id="metode-pembayaran" name="metode_pembayaran">
                    <option value="bayar_di_kasir">Bayar di kasir</option>
                    <option value="qris"<?= $sandboxAktif ? '' : ' disabled' ?>>QRIS<?= $sandboxAktif ? ' (simulasi)' : ' (belum tersedia)' ?></option>
                    <option value="virtual_account"<?= $sandboxAktif ? '' : ' disabled' ?>>Transfer Bank (VA)<?= $sandboxAktif ? ' (simulasi)' : ' (belum tersedia)' ?></option>
                </select>
            </div>
            <button type="submit" name="aksi_checkout" value="tinjau">Tinjau pesanan</button>
        </form>
    <?php else: ?>
        <section class="checkout-bagian" aria-labelledby="judul-data-checkout">
            <h3 id="judul-data-checkout">Data pemesan</h3>
            <p><?= htmlspecialchars($identitasCheckout['nama'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php if ($identitasCheckout['email'] !== null): ?>
                <p><?= htmlspecialchars($identitasCheckout['email'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <?php if ($identitasCheckout['meja'] !== null): ?>
                <p>Dine-in &middot; Meja <?= $identitasCheckout['meja']['nomor_meja'] ?></p>
            <?php else: ?>
                <p>Takeaway</p>
            <?php endif; ?>
            <p>Metode pembayaran: <?= labelMetodePembayaran($isianCheckout['metode_pembayaran']) ?></p>
            <p><a href="?r=checkout">Ubah data pemesan</a></p>
        </section>

        <?php if ($katalog['menerima_pesanan']): ?>
            <form method="post" action="?r=checkout" class="form-keranjang">
                <input type="hidden" name="token" value="<?= $tokenKeranjang ?>">
                <input type="hidden" name="kunci_checkout" value="<?= $tinjauan['kunci'] ?>">
                <input type="hidden" name="aksi_checkout" value="pesan">
                <button id="pesan-sekarang" type="submit">Pesan Sekarang</button>
            </form>
        <?php endif; ?>
    <?php endif; ?>
<?php endif; ?>
