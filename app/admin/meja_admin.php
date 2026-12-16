<?php

declare(strict_types=1);

$nomorMejaBaru = '';
$pesanMejaAdmin = $_SESSION['pesan_meja_admin'] ?? null;
unset($_SESSION['pesan_meja_admin']);

if ($aksesAdmin['post']) {
    if (!$aksesAdmin['token_sah']) {
        http_response_code(403);
        $aksesAdmin['pesan'] = 'Permintaan tidak valid. Muat ulang halaman dan coba lagi.';
    } else {
        $aksiMeja = $_POST['aksi'] ?? null;
        $inputNomor = $_POST['nomor'] ?? '';
        $nomorMejaBaru = $aksiMeja === 'tambah' && is_string($inputNomor) ? $inputNomor : '';
        $nomor = bacaNomorMeja($inputNomor);

        try {
            if ($aksiMeja !== 'tambah') {
                throw new DomainException('Tindakan meja tidak valid.');
            }
            if ($nomor === false) {
                throw new DomainException('Nomor meja harus berupa angka antara 1 dan 65.535.');
            }
            tambahMejaAdmin($conn, $outletId, $nomor);
            $_SESSION['pesan_meja_admin'] = 'Meja ' . $nomor . ' ditambahkan.';
            header('Location: ?r=admin/meja', true, 303);
            exit;
        } catch (DomainException $kesalahan) {
            http_response_code(422);
            $aksesAdmin['pesan'] = $kesalahan->getMessage();
        }
    }
}

$daftarMejaAdmin = ambilMejaAdmin($conn, $outletId);

?>
<p class="navigasi-kembali"><a class="tautan-kembali" href="?r=admin" aria-label="Kembali ke dasbor admin">Dasbor admin</a></p>
<h2>Meja &amp; QR</h2>

<?php if ($pesanMejaAdmin !== null): ?>
    <p role="status"><?= htmlspecialchars($pesanMejaAdmin, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<section class="checkout-bagian" aria-labelledby="judul-tambah-meja">
    <h3 id="judul-tambah-meja">Tambah meja</h3>
    <form class="form-keranjang" method="post" action="?r=admin/meja">
        <input type="hidden" name="token" value="<?= $aksesAdmin['token'] ?>">
        <div class="isian-keranjang">
            <label for="nomor-meja-admin">Nomor meja</label>
            <input id="nomor-meja-admin" name="nomor" type="number" min="1" max="65535" required aria-describedby="pengingat-meja"
                value="<?= htmlspecialchars($nomorMejaBaru, ENT_QUOTES, 'UTF-8') ?>">
            <small id="pengingat-meja" role="status"></small>
        </div>
        <button type="submit" name="aksi" value="tambah">Tambah meja</button>
    </form>
</section>

<h3>Daftar meja</h3>
<?php if ($daftarMejaAdmin === []): ?>
    <p>Belum ada meja.</p>
<?php else: ?>
    <div class="daftar-keranjang">
        <?php foreach ($daftarMejaAdmin as $nomor): ?>
            <article class="menu-card">
                <h4>Meja <?= $nomor ?></h4>
                <p class="detail-kembali"><a href="?r=admin/qr-meja&amp;table=<?= $nomor ?>" aria-label="Lihat atau cetak QR Meja <?= $nomor ?>">Lihat / cetak QR</a></p>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<script>
    const kolomNomorMeja = document.getElementById('nomor-meja-admin');
    const pengingatMeja = document.getElementById('pengingat-meja');
    const mejaTerdaftar = new Set(<?= json_encode($daftarMejaAdmin) ?>);

    function periksaNomorMeja() {
        const nomor = kolomNomorMeja.valueAsNumber;
        const pesan = mejaTerdaftar.has(nomor) ? `Meja ${nomor} sudah terdaftar. Gunakan nomor lain.` : '';
        pengingatMeja.textContent = pesan;
        kolomNomorMeja.setCustomValidity(pesan);
    }

    kolomNomorMeja.addEventListener('input', periksaNomorMeja);
    periksaNomorMeja();
</script>

<?php

function ambilMejaAdmin(mysqli $conn, int $outletId): array
{
    $stmt = mysqli_prepare($conn, 'SELECT nomor_meja FROM meja WHERE outlet_id = ? ORDER BY nomor_meja');
    mysqli_stmt_bind_param($stmt, 'i', $outletId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $nomor);
    $daftar = [];

    while (mysqli_stmt_fetch($stmt)) {
        $daftar[] = (int) $nomor;
    }

    mysqli_stmt_close($stmt);
    return $daftar;
}

function tambahMejaAdmin(mysqli $conn, int $outletId, int $nomor): void
{
    $stmt = mysqli_prepare($conn, 'INSERT INTO meja (outlet_id, nomor_meja) VALUES (?, ?)');
    mysqli_stmt_bind_param($stmt, 'ii', $outletId, $nomor);

    try {
        mysqli_stmt_execute($stmt);
    } catch (mysqli_sql_exception $kesalahan) {
        if ($kesalahan->getCode() === 1062) {
            throw new DomainException('Nomor meja sudah terdaftar.');
        }
        throw $kesalahan;
    } finally {
        mysqli_stmt_close($stmt);
    }
}
