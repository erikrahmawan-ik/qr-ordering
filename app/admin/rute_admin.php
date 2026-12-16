<?php

declare(strict_types=1);

$penanganAdmin = [
    'admin' => null,
    'admin/masuk' => null,
    'admin/keluar' => null,
    'admin/kategori' => 'kategori_admin.php',
    'admin/menu' => 'menu_admin.php',
    'admin/opsi-menu' => 'opsi_menu_admin.php',
    'admin/meja' => 'meja_admin.php',
    'admin/qr-meja' => 'qr_meja.php',
    'admin/laporan' => 'laporan_admin.php',
];

$ruteAdmin = is_string($rute) && array_key_exists($rute, $penanganAdmin) ? $rute : null;
if ($ruteAdmin === null) {
    return;
}

$aksesAdmin = siapkanAksesStaf($conn, $outletId, 'admin', $ruteAdmin, [
    'masuk' => 'admin/masuk',
    'keluar' => 'admin/keluar',
    'dasbor' => 'admin',
]);
$admin = $aksesAdmin['akun'];

$ruteLoginLogout = $ruteAdmin === 'admin/masuk' || $ruteAdmin === 'admin/keluar';
if (!$ruteLoginLogout && $admin === null) {
    header('Location: ?r=admin/masuk', true, 303);
    exit;
}

require __DIR__ . '/admin.php';

if ($ruteAdmin === 'admin') {
    $pesanStatusOutlet = $_SESSION['pesan_status_outlet'] ?? null;
    unset($_SESSION['pesan_status_outlet']);

    if ($aksesAdmin['post']) {
        $statusTujuan = match ($_POST['aksi'] ?? null) {
            'buka_pesanan' => true,
            'tutup_pesanan' => false,
            default => null,
        };

        if (!$aksesAdmin['token_sah']) {
            http_response_code(403);
            $aksesAdmin['pesan'] = 'Permintaan tidak valid. Muat ulang halaman dan coba lagi.';
        } elseif ($statusTujuan === null) {
            http_response_code(422);
            $aksesAdmin['pesan'] = 'Tindakan penerimaan pesanan tidak dikenal.';
        } else {
            try {
                aturPenerimaanPesanan($conn, $outletId, $admin['staf_id'], $statusTujuan);
                $_SESSION['pesan_status_outlet'] = $statusTujuan
                    ? 'Outlet sekarang menerima pesanan.'
                    : 'Outlet sekarang tutup untuk pesanan baru.';
                header('Location: ?r=admin', true, 303);
                exit;
            } catch (DomainException $kesalahan) {
                http_response_code(403);
                $aksesAdmin['pesan'] = $kesalahan->getMessage();
            }
        }
    }
}

// Siapkan isi halaman agar HTML dikirim setelah pemeriksaan dan pengalihan selesai.
$halamanQrMandiri = false;
ob_start();

$berkasAdmin = $penanganAdmin[$ruteAdmin];
if ($berkasAdmin !== null) {
    require __DIR__ . '/' . $berkasAdmin;
} else {
    ?>
    <?php if ($ruteAdmin === 'admin'): ?>
        <section class="kepala-dasbor" aria-labelledby="judul-admin">
            <div>
                <h2 id="judul-admin">Dasbor admin</h2>
                <p><?= htmlspecialchars($admin['nama'], ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <form class="form-keranjang form-keluar-staf" method="post" action="?r=admin/keluar">
                <input type="hidden" name="token" value="<?= $aksesAdmin['token'] ?>">
                <button type="submit">Keluar</button>
            </form>
        </section>

        <section class="checkout-bagian panel-outlet-admin" aria-labelledby="judul-penerimaan-pesanan">
            <div class="baris-outlet-admin">
                <div>
                    <h3 id="judul-penerimaan-pesanan">Penerimaan pesanan</h3>
                    <p class="status-staf" data-status="<?= $katalog['menerima_pesanan'] ? 'buka' : 'tutup' ?>">
                        <?= $katalog['menerima_pesanan'] ? 'Buka' : 'Tutup' ?>
                    </p>
                </div>
                <form class="form-keranjang" method="post" action="?r=admin">
                    <input type="hidden" name="token" value="<?= $aksesAdmin['token'] ?>">
                    <?php if ($katalog['menerima_pesanan']): ?>
                        <button type="submit" name="aksi" value="tutup_pesanan">Tutup Pesanan</button>
                    <?php else: ?>
                        <button type="submit" name="aksi" value="buka_pesanan">Buka Pesanan</button>
                    <?php endif; ?>
                </form>
            </div>
            <?php if ($pesanStatusOutlet !== null): ?>
                <p role="status" class="pesan-staf"><?= htmlspecialchars($pesanStatusOutlet, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
        </section>

        <nav class="navigasi-dasbor-admin" aria-label="Pengelolaan outlet">
            <div class="bagian-dasbor-admin">
                <h3>Katalog</h3>
                <a href="?r=admin/menu">Kelola menu</a>
                <a href="?r=admin/kategori">Kelola kategori</a>
            </div>
            <div class="bagian-dasbor-admin">
                <h3>Meja &amp; QR</h3>
                <a href="?r=admin/meja">Kelola meja dan QR</a>
            </div>
            <div class="bagian-dasbor-admin">
                <h3>Laporan Penjualan</h3>
                <a href="?r=admin/laporan">Lihat laporan</a>
            </div>
        </nav>
    <?php elseif ($ruteAdmin === 'admin/masuk'): ?>
        <section class="checkout-bagian" aria-labelledby="judul-masuk-admin">
            <h2 id="judul-masuk-admin">Masuk admin</h2>
            <form class="form-keranjang" method="post" action="?r=admin/masuk">
                <input type="hidden" name="token" value="<?= $aksesAdmin['token'] ?>">
                <div class="isian-keranjang">
                    <label for="username-admin">Username</label>
                    <input id="username-admin" name="username" maxlength="50" autocomplete="username" required
                        value="<?= htmlspecialchars($aksesAdmin['username'], ENT_QUOTES, 'UTF-8') ?>">
                    <label for="kata-sandi-admin">Kata sandi</label>
                    <input id="kata-sandi-admin" type="password" name="kata_sandi" autocomplete="current-password" required>
                </div>
                <button type="submit">Masuk</button>
            </form>
        </section>
    <?php else: ?>
        <p><a href="?r=admin">Kembali ke dasbor admin</a></p>
    <?php endif; ?>
    <?php
}

$isiHalamanAdmin = ob_get_clean();
if ($halamanQrMandiri) {
    echo $isiHalamanAdmin;
    exit;
}

function aturPenerimaanPesanan(mysqli $conn, int $outletId, int $stafId, bool $buka): void
{
    $status = (int) $buka;
    $sql = "UPDATE outlet o
            JOIN akun_staf s ON s.outlet_id = o.outlet_id
            SET o.is_menerima_pesanan = ?
            WHERE o.outlet_id = ? AND s.staf_id = ? AND s.peran = 'admin' AND s.is_aktif = TRUE";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'iii', $status, $outletId, $stafId);
    mysqli_stmt_execute($stmt);
    $berubah = mysqli_stmt_affected_rows($stmt) > 0;
    mysqli_stmt_close($stmt);

    if (!$berubah && cariStafAktif($conn, $outletId, 'admin', $stafId) === null) {
        throw new DomainException('Akun admin tidak berwenang mengubah penerimaan pesanan.');
    }
}
