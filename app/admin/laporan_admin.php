<?php

declare(strict_types=1);

$hariIniOutlet = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
$tanggalMulai = $_GET['mulai'] ?? $hariIniOutlet;
$tanggalAkhir = $_GET['akhir'] ?? $hariIniOutlet;
$tanggalMulai = is_string($tanggalMulai) ? $tanggalMulai : '';
$tanggalAkhir = is_string($tanggalAkhir) ? $tanggalAkhir : '';
$ukuranHalamanLaporan = 25;
$halamanLaporan = filter_var($_GET['halaman'] ?? 1, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => intdiv(PHP_INT_MAX, $ukuranHalamanLaporan)],
]);
$ringkasanPenjualan = null;
$detailRiwayat = null;
$catatanBatalLaporan = null;

if ($aksesAdmin['post']) {
    http_response_code(405);
    header('Allow: GET, HEAD');
    $aksesAdmin['pesan'] = 'Buka laporan melalui dasbor admin.';
} elseif (!tanggalLaporanValid($tanggalMulai) || !tanggalLaporanValid($tanggalAkhir) || $tanggalMulai > $tanggalAkhir) {
    http_response_code(422);
    $aksesAdmin['pesan'] = 'Isi rentang tanggal yang valid. Tanggal akhir harus sama dengan atau setelah tanggal mulai.';
} elseif ($halamanLaporan === false) {
    http_response_code(404);
    $aksesAdmin['pesan'] = 'Halaman laporan tidak ditemukan.';
} else {
    $urlLaporan = '?r=admin/laporan&' . http_build_query(['mulai' => $tanggalMulai, 'akhir' => $tanggalAkhir]);
    $urlHalamanLaporan = $urlLaporan . '&halaman=' . $halamanLaporan;
    if (isset($_GET['kode'])) {
        $kodeLaporan = $_GET['kode'];
        $detailRiwayat = is_string($kodeLaporan) && $kodeLaporan !== '' && strlen($kodeLaporan) <= 32
            ? ambilBuktiPesanan($conn, $kodeLaporan, $outletId) : null;

        if ($detailRiwayat === null) {
            http_response_code(404);
            $aksesAdmin['pesan'] = 'Transaksi tidak ditemukan.';
        } elseif ($detailRiwayat['status'] === 'dibatalkan') {
            $catatanBatalLaporan = ambilCatatanPembatalanKasir($conn, $outletId, $detailRiwayat['id']);
        }
    } else {
        $awalLaporan = $tanggalMulai . ' 00:00:00';
        $akhirLaporan = $tanggalAkhir . ' 23:59:59';
        $ringkasanPenjualan = ambilRingkasanPenjualan($conn, $outletId, $awalLaporan, $akhirLaporan);
        $riwayatTransaksi = ambilRiwayatTransaksi(
            $conn, $outletId, $awalLaporan, $akhirLaporan, $ukuranHalamanLaporan + 1,
            ($halamanLaporan - 1) * $ukuranHalamanLaporan
        );
        $adaHalamanBerikut = count($riwayatTransaksi) > $ukuranHalamanLaporan;
        if ($adaHalamanBerikut) {
            array_pop($riwayatTransaksi);
        }
    }
}

?>
<?php if ($detailRiwayat !== null): ?>
    <p class="detail-kembali"><a href="<?= htmlspecialchars($urlHalamanLaporan, ENT_QUOTES, 'UTF-8') ?>">Kembali ke riwayat transaksi</a></p>
    <section class="checkout-bagian" aria-labelledby="judul-detail-transaksi">
        <h2 id="judul-detail-transaksi"><?= htmlspecialchars($detailRiwayat['kode'], ENT_QUOTES, 'UTF-8') ?></h2>
        <p><?= htmlspecialchars($detailRiwayat['nama'], ENT_QUOTES, 'UTF-8') ?></p>
        <p><?= labelLayananLaporan($detailRiwayat) ?> &middot; <?= htmlspecialchars($detailRiwayat['waktu'], ENT_QUOTES, 'UTF-8') ?> WIB</p>
        <p><?= htmlspecialchars(ucfirst($detailRiwayat['status']), ENT_QUOTES, 'UTF-8') ?> &middot;
            <?= labelPembayaranPesanan($detailRiwayat['status_bayar'], $detailRiwayat['status']) ?></p>
        <h3>Item pesanan</h3>
        <ul>
            <?php foreach ($detailRiwayat['item'] as $item): ?>
                <li>
                    <?= $item['kuantitas'] ?> &times; <?= htmlspecialchars($item['nama'], ENT_QUOTES, 'UTF-8') ?>
                    <?php if ($item['pilihan'] !== []): ?>
                        (<?= htmlspecialchars(implode(', ', $item['pilihan']), ENT_QUOTES, 'UTF-8') ?>)
                    <?php endif; ?>
                    <?php if ($item['catatan'] !== null && $item['catatan'] !== ''): ?>
                        <p>Catatan <?= htmlspecialchars($item['catatan'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
        <dl class="checkout-tagihan">
            <dt>Subtotal menu</dt><dd><?= formatHargaKeranjang($detailRiwayat['subtotal_sen']) ?></dd>
            <dt>Pajak</dt><dd><?= formatHargaKeranjang($detailRiwayat['pajak_sen']) ?></dd>
            <dt>Total tagihan</dt><dd><?= formatHargaKeranjang($detailRiwayat['total_sen']) ?></dd>
        </dl>
    </section>
    <?php if ($catatanBatalLaporan !== null): ?>
        <section class="checkout-bagian" aria-labelledby="judul-catatan-batal-laporan">
            <h3 id="judul-catatan-batal-laporan">Catatan pembatalan</h3>
            <p><?= htmlspecialchars($catatanBatalLaporan['alasan'], ENT_QUOTES, 'UTF-8') ?></p>
            <p><?= htmlspecialchars($catatanBatalLaporan['staf'], ENT_QUOTES, 'UTF-8') ?> &middot;
                <?= htmlspecialchars($catatanBatalLaporan['waktu'], ENT_QUOTES, 'UTF-8') ?> WIB</p>
        </section>
    <?php endif; ?>
<?php else: ?>
    <p class="navigasi-kembali"><a class="tautan-kembali" href="?r=admin" aria-label="Kembali ke dasbor admin">Dasbor admin</a></p>
    <h2>Laporan Penjualan</h2>
    <?php if (isset($_GET['kode'])): ?>
        <p class="detail-kembali"><a href="<?= htmlspecialchars($urlHalamanLaporan ?? '?r=admin/laporan', ENT_QUOTES, 'UTF-8') ?>">Kembali ke riwayat transaksi</a></p>
    <?php else: ?>
        <form class="form-keranjang checkout-bagian" method="get">
            <input type="hidden" name="r" value="admin/laporan">
            <div class="isian-keranjang">
                <label for="mulai-laporan">Tanggal mulai</label>
                <input id="mulai-laporan" type="date" name="mulai" required
                    value="<?= htmlspecialchars($tanggalMulai, ENT_QUOTES, 'UTF-8') ?>">
                <label for="akhir-laporan">Tanggal akhir</label>
                <input id="akhir-laporan" type="date" name="akhir" required
                    value="<?= htmlspecialchars($tanggalAkhir, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <button type="submit">Tampilkan laporan</button>
        </form>
    <?php endif; ?>

    <?php if ($ringkasanPenjualan !== null): ?>
        <section class="checkout-bagian" aria-labelledby="judul-ringkasan-penjualan">
            <h3 id="judul-ringkasan-penjualan">Ringkasan penjualan</h3>
            <p>Berdasarkan tanggal pelunasan (WIB). Pesanan batal dikecualikan.</p>
            <dl class="checkout-tagihan">
                <dt>Transaksi lunas</dt><dd><?= $ringkasanPenjualan['jumlah'] ?></dd>
                <dt>Subtotal menu</dt><dd><?= formatHargaKeranjang($ringkasanPenjualan['subtotal_sen']) ?></dd>
                <dt>Pajak</dt><dd><?= formatHargaKeranjang($ringkasanPenjualan['pajak_sen']) ?></dd>
                <dt><strong>Total penjualan</strong></dt><dd><strong><?= formatHargaKeranjang($ringkasanPenjualan['total_sen']) ?></strong></dd>
            </dl>
        </section>

        <h3>Riwayat transaksi</h3>
        <p>Berdasarkan tanggal pesanan dibuat (WIB).</p>
        <?php if ($riwayatTransaksi === []): ?>
            <p>Tidak ada transaksi pada halaman ini.</p>
        <?php else: ?>
            <div class="daftar-keranjang">
                <?php foreach ($riwayatTransaksi as $transaksi): ?>
                    <article class="menu-card">
                        <h3><a href="<?= htmlspecialchars($urlHalamanLaporan, ENT_QUOTES, 'UTF-8') ?>&amp;kode=<?= rawurlencode($transaksi['kode']) ?>">
                            <?= htmlspecialchars($transaksi['kode'], ENT_QUOTES, 'UTF-8') ?>
                        </a></h3>
                        <p><?= labelLayananLaporan($transaksi) ?> &middot; <?= htmlspecialchars($transaksi['dibuat'], ENT_QUOTES, 'UTF-8') ?></p>
                        <p><?= htmlspecialchars(ucfirst($transaksi['status']), ENT_QUOTES, 'UTF-8') ?> &middot;
                            <?= labelPembayaranPesanan($transaksi['status_bayar'], $transaksi['status']) ?></p>
                        <?php if ($transaksi['lunas_pada'] !== null): ?>
                            <p>Pelunasan <?= htmlspecialchars($transaksi['lunas_pada'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                        <p class="menu-price">Tagihan <?= formatHargaKeranjang($transaksi['total_sen']) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php if ($halamanLaporan > 1 || $adaHalamanBerikut): ?>
            <?php $urlLaporanHtml = htmlspecialchars($urlLaporan, ENT_QUOTES, 'UTF-8'); ?>
            <nav class="category-nav" aria-label="Halaman riwayat transaksi">
                <ul>
                    <?php if ($halamanLaporan > 1): ?>
                        <li><a href="<?= $urlLaporanHtml ?>&amp;halaman=<?= $halamanLaporan - 1 ?>">Sebelumnya</a></li>
                    <?php endif; ?>
                    <?php if ($adaHalamanBerikut): ?>
                        <li><a href="<?= $urlLaporanHtml ?>&amp;halaman=<?= $halamanLaporan + 1 ?>">Berikutnya</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
<?php endif; ?>

<?php

function tanggalLaporanValid(string $tanggal): bool
{
    return preg_match('/\A([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})\z/', $tanggal, $bagian) === 1
        && checkdate((int) $bagian[2], (int) $bagian[3], (int) $bagian[1]);
}

function ambilRingkasanPenjualan(mysqli $conn, int $outletId, string $awal, string $akhir): array
{
    // Pembayaran lunas yang kemudian dibatalkan tetap ada di riwayat, tetapi tidak menambah penjualan.
    $sql = "SELECT COUNT(*), COALESCE(SUM(p.subtotal), 0.00),
                   COALESCE(SUM(p.pajak), 0.00), COALESCE(SUM(p.total_tagihan), 0.00)
            FROM pembayaran b
            JOIN pesanan p ON p.pesanan_id = b.pesanan_id
            WHERE p.outlet_id = ? AND b.status_pembayaran = 'lunas'
              AND p.status_pesanan <> 'dibatalkan'
              AND b.lunas_pada BETWEEN ? AND ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'iss', $outletId, $awal, $akhir);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $jumlah, $subtotal, $pajak, $total);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);

    return [
        'jumlah' => (int) $jumlah,
        'subtotal_sen' => hargaDalamSen($subtotal),
        'pajak_sen' => hargaDalamSen($pajak),
        'total_sen' => hargaDalamSen($total),
    ];
}

function ambilRiwayatTransaksi(mysqli $conn, int $outletId, string $awal, string $akhir, int $batas, int $offset): array
{
    $sql = 'SELECT p.kode_pesanan, p.jenis_layanan, m.nomor_meja, p.total_tagihan,
                   p.dibuat_pada, p.status_pesanan, b.status_pembayaran, b.lunas_pada
            FROM pesanan p
            JOIN pembayaran b ON b.pesanan_id = p.pesanan_id
            LEFT JOIN meja m ON m.meja_id = p.meja_id
            WHERE p.outlet_id = ? AND p.dibuat_pada BETWEEN ? AND ?
            ORDER BY p.dibuat_pada DESC, p.pesanan_id DESC
            LIMIT ? OFFSET ?';
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'issii', $outletId, $awal, $akhir, $batas, $offset);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $kode, $layanan, $meja, $total, $dibuat, $status, $bayar, $lunasPada);
    $riwayat = [];

    while (mysqli_stmt_fetch($stmt)) {
        $riwayat[] = [
            'kode' => $kode, 'layanan' => $layanan, 'meja' => $meja,
            'total_sen' => hargaDalamSen($total), 'dibuat' => $dibuat,
            'status' => $status, 'status_bayar' => $bayar, 'lunas_pada' => $lunasPada,
        ];
    }

    mysqli_stmt_close($stmt);
    return $riwayat;
}

function labelLayananLaporan(array $pesanan): string
{
    if ($pesanan['layanan'] === 'takeaway') {
        return 'Takeaway';
    }
    return $pesanan['meja'] === null ? 'Dine-in' : 'Dine-in · Meja ' . (int) $pesanan['meja'];
}
