<?php

declare(strict_types=1);

$ruteKasir = in_array($rute, ['masuk', 'kasir/pesanan', 'kasir/antrean', 'kasir/detail', 'kasir/struk', 'keluar'], true) ? $rute : null;

if ($ruteKasir === null) {
    return;
}

require __DIR__ . '/kasir.php';
require __DIR__ . '/pembayaran.php';

$aksesKasir = siapkanAksesStaf($conn, $outletId, 'kasir', $ruteKasir, [
    'masuk' => 'masuk',
    'keluar' => 'keluar',
    'dasbor' => 'kasir/pesanan',
]);
$kasir = $aksesKasir['akun'];
$postKasir = $aksesKasir['post'];
$tokenKasir = $aksesKasir['token'];
$tokenSahKasir = $aksesKasir['token_sah'];
$pesanKasir = $aksesKasir['pesan'];
$usernameKasir = $aksesKasir['username'];

if (in_array($ruteKasir, ['kasir/pesanan', 'kasir/detail', 'kasir/struk'], true) && $kasir === null) {
    header('Location: ?r=masuk', true, 303);
    exit;
}

if ($ruteKasir === 'kasir/antrean') {
    header('Content-Type: application/json; charset=UTF-8');

    if ($kasir === null) {
        http_response_code(401);
        echo json_encode(['pesan' => 'Sesi kasir berakhir.']);
        exit;
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
        http_response_code(405);
        header('Allow: GET');
        echo json_encode(['pesan' => 'Metode permintaan tidak sesuai.']);
        exit;
    }

    session_write_close();
    echo json_encode(buatSnapshotAntrean(ambilDaftarPesananKasir($conn, $outletId)), JSON_THROW_ON_ERROR);
    exit;
}

if ($ruteKasir === 'kasir/pesanan') {
    $snapshotAntrean = buatSnapshotAntrean(ambilDaftarPesananKasir($conn, $outletId));
}

ob_start();
if (in_array($ruteKasir, ['kasir/detail', 'kasir/struk'], true)) {
    require __DIR__ . '/detail_pesanan.php';
} else {
    ?>
    <?php if ($ruteKasir === 'kasir/pesanan'): ?>
        <section class="kepala-dasbor" aria-labelledby="judul-kasir">
            <div>
                <h2 id="judul-kasir">Dasbor kasir</h2>
                <p><?= htmlspecialchars($kasir['nama'], ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <form class="form-keranjang form-keluar-staf" method="post" action="?r=keluar">
                <input type="hidden" name="token" value="<?= $tokenKasir ?>">
                <button type="submit">Keluar</button>
            </form>
        </section>

        <section aria-labelledby="judul-antrean-kasir">
            <div class="kepala-antrean-kasir">
                <h3 id="judul-antrean-kasir">Antrean pesanan</h3>
                <div class="pemberitahuan-kasir">
                    <button type="button" id="suara-pesanan">Aktifkan suara</button>
                </div>
            </div>
            <p>Pesanan siap diproses tampil dari yang paling dulu lunas.</p>
            <div class="pesan-antrean-kasir">
                <p class="search-status" id="status-suara-kasir" role="status"></p>
                <p class="search-status" id="notifikasi-kasir" role="status"></p>
                <a id="masuk-ulang-kasir" href="?r=masuk" hidden>Masuk kembali</a>
            </div>
            <div id="antrean-kasir" data-versi="<?= $snapshotAntrean['versi'] ?>">
                <?= $snapshotAntrean['html'] ?>
            </div>
        </section>
    <?php elseif ($ruteKasir === 'masuk'): ?>
        <section class="checkout-bagian" aria-labelledby="judul-masuk">
            <h2 id="judul-masuk">Masuk kasir</h2>
            <form class="form-keranjang" method="post" action="?r=masuk">
                <input type="hidden" name="token" value="<?= $tokenKasir ?>">
                <div class="isian-keranjang">
                    <label for="username-kasir">Username</label>
                    <input id="username-kasir" name="username" maxlength="50" autocomplete="username" required
                        value="<?= htmlspecialchars($usernameKasir, ENT_QUOTES, 'UTF-8') ?>">
                    <label for="kata-sandi-kasir">Kata sandi</label>
                    <input id="kata-sandi-kasir" type="password" name="kata_sandi" autocomplete="current-password" required>
                </div>
                <button type="submit">Masuk</button>
            </form>
        </section>
    <?php else: ?>
        <p><a href="?r=kasir/pesanan">Kembali ke dasbor kasir</a></p>
    <?php endif; ?>
    <?php
}
$isiHalamanKasir = ob_get_clean();

function buatSnapshotAntrean(array $daftarPesananKasir): array
{
    ob_start();
    ?>
    <?php if ($daftarPesananKasir === []): ?>
        <p class="checkout-bagian">Belum ada pesanan masuk.</p>
    <?php else: ?>
        <div class="grid-antrean-kasir">
            <?php foreach ($daftarPesananKasir as $pesanan): ?>
                <?php
                $kodeAntrean = htmlspecialchars($pesanan['kode'], ENT_QUOTES, 'UTF-8');
                $statusAntrean = htmlspecialchars($pesanan['status'], ENT_QUOTES, 'UTF-8');
                $statusBayarAntrean = $pesanan['status_bayar'] === 'lunas' ? 'lunas'
                    : ($pesanan['status'] === 'dibatalkan' ? 'dibatalkan' : 'menunggu');
                ?>
                <article class="menu-card kartu-pesanan-kasir" data-kode-pesanan="<?= $kodeAntrean ?>">
                    <div class="kepala-kartu-kasir">
                        <h4><?= $pesanan['meja'] === null ? 'Takeaway' : 'Meja ' . (int) $pesanan['meja'] ?></h4>
                        <span class="status-staf" data-status="<?= $statusAntrean ?>"><?= ucfirst($statusAntrean) ?></span>
                    </div>
                    <p class="nama-pemesan-kasir"><?= htmlspecialchars($pesanan['nama'], ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="referensi-pesanan-kasir">
                        <span><?= $kodeAntrean ?></span>
                        <time><?= htmlspecialchars($pesanan['waktu'], ENT_QUOTES, 'UTF-8') ?></time>
                    </p>
                    <?php if ($pesanan['siap_diproses']): ?>
                        <p>Lunas pada <time><?= htmlspecialchars($pesanan['lunas_pada'], ENT_QUOTES, 'UTF-8') ?></time></p>
                    <?php endif; ?>
                    <span class="status-staf status-bayar-kasir" data-status="<?= $statusBayarAntrean ?>">
                        <?= labelPembayaranPesanan($pesanan['status_bayar'], $pesanan['status']) ?>
                    </span>
                    <div class="kaki-kartu-kasir">
                        <strong class="menu-price"><?= formatHargaKeranjang($pesanan['total_sen']) ?></strong>
                        <a class="tautan-staf" href="?r=kasir/detail&amp;kode=<?= rawurlencode($pesanan['kode']) ?>"
                            aria-label="Lihat detail pesanan <?= $kodeAntrean ?>">Lihat detail</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?php
    $html = ob_get_clean();

    return [
        'html' => $html,
        'versi' => hash('sha256', $html),
    ];
}
