<?php

declare(strict_types=1);

$menuOpsiId = bacaIdAdmin($_GET['menu'] ?? null);
$opsiMenuAdmin = $menuOpsiId === false ? null : ambilOpsiMenuAdmin($conn, $outletId, $menuOpsiId);
$notifikasiOpsi = $_SESSION['pesan_opsi_admin'] ?? null;
unset($_SESSION['pesan_opsi_admin']);

if ($opsiMenuAdmin === null) {
    http_response_code(404);
    $aksesAdmin['pesan'] = 'Menu tidak ditemukan.';
    ?>
    <p class="detail-kembali"><a href="?r=admin/menu">Kembali ke daftar menu</a></p>
    <?php
    return;
}

// Tentukan grup atau pilihan yang sedang dibuka.
$statusAsal = $_GET['status'] ?? null;
$parameterStatus = in_array($statusAsal, ['habis', 'nonaktif'], true) ? '&status=' . $statusAsal : '';
$urlOpsiMenu = '?r=admin/opsi-menu&menu=' . $menuOpsiId . $parameterStatus;
$urlUbahMenu = '?r=admin/menu&edit=' . $menuOpsiId . $parameterStatus;
$inputGrup = $_GET['grup'] ?? null;
$inputPilihan = $_GET['pilihan'] ?? null;
$grupOpsiId = $inputGrup === null || $inputGrup === 'baru' ? null : bacaIdAdmin($inputGrup);
$pilihanOpsiId = $inputPilihan === null || $inputPilihan === 'baru' ? null : bacaIdAdmin($inputPilihan);
$grupTerpilih = $opsiMenuAdmin['grup'][$grupOpsiId] ?? null;
$pilihanTerpilih = $grupTerpilih['pilihan'][$pilihanOpsiId] ?? null;
$formOpsiAdmin = null;

$grupTidakAda = ($grupOpsiId !== null || $inputPilihan !== null) && $grupTerpilih === null;
$pilihanTidakAda = $pilihanOpsiId !== null && $pilihanTerpilih === null;
if ($grupTidakAda || $pilihanTidakAda) {
    http_response_code(404);
    $aksesAdmin['pesan'] = 'Grup atau pilihan tidak ditemukan pada menu ini.';
} elseif ($inputGrup !== null) {
    $formOpsiAdmin = $inputPilihan === null ? 'grup' : 'pilihan';
    $urlFormOpsi = $urlOpsiMenu . '&grup=' . ($grupOpsiId ?? 'baru');
    if ($formOpsiAdmin === 'pilihan') {
        $urlFormOpsi .= '&pilihan=' . ($pilihanOpsiId ?? 'baru');
    }

    $isianOpsi = $formOpsiAdmin === 'grup'
        ? ($grupTerpilih ?? ['nama' => '', 'min' => 0, 'maks' => 0])
        : ($pilihanTerpilih ?? ['nama' => '', 'harga' => '0', 'aktif' => true]);
}

// Proses kiriman untuk formulir yang sah.
if ($aksesAdmin['post'] && !$grupTidakAda && !$pilihanTidakAda) {
    if ($formOpsiAdmin === null) {
        http_response_code(422);
        $aksesAdmin['pesan'] = 'Pilih grup atau opsi yang ingin diubah.';
    } elseif (!$aksesAdmin['token_sah']) {
        http_response_code(403);
        $aksesAdmin['pesan'] = 'Permintaan tidak valid. Muat ulang halaman dan coba lagi.';
    } else {
        $isianOpsi = [
            'nama' => bacaTeksFormAdmin($_POST, 'nama'),
            'min' => bacaTeksFormAdmin($_POST, 'min'),
            'maks' => bacaTeksFormAdmin($_POST, 'maks'),
            'harga' => bacaTeksFormAdmin($_POST, 'harga'),
            'aktif' => ($_POST['aktif'] ?? null) === '1',
        ];
        try {
            $_SESSION['pesan_opsi_admin'] = simpanOpsiMenuAdmin(
                $conn, $outletId, $menuOpsiId, $grupOpsiId, $pilihanOpsiId, $formOpsiAdmin === 'pilihan', $isianOpsi
            );
            header('Location: ' . $urlOpsiMenu, true, 303);
            exit;
        } catch (DomainException $kesalahan) {
            http_response_code(422);
            $aksesAdmin['pesan'] = $kesalahan->getMessage();
        }
    }
}

$urlOpsiHtml = htmlspecialchars($urlOpsiMenu, ENT_QUOTES, 'UTF-8');

// Tampilan halaman.
?>
<p class="detail-kembali"><a href="<?= htmlspecialchars($urlUbahMenu, ENT_QUOTES, 'UTF-8') ?>">Kembali ke Ubah Menu</a></p>
<h2>Varian dan add-on</h2>
<p><?= htmlspecialchars($opsiMenuAdmin['nama'], ENT_QUOTES, 'UTF-8') ?></p>
<?php if ($notifikasiOpsi !== null): ?>
    <p role="status"><?= htmlspecialchars($notifikasiOpsi, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<?php if ($formOpsiAdmin !== null): ?>
    <section class="checkout-bagian" aria-labelledby="judul-form-opsi">
        <?php
        $judulFormOpsi = $formOpsiAdmin === 'grup'
            ? ($grupOpsiId === null ? 'Tambah grup' : 'Ubah grup')
            : ($pilihanOpsiId === null ? 'Tambah pilihan' : 'Ubah pilihan');
        ?>
        <h3 id="judul-form-opsi"><?= $judulFormOpsi ?></h3>
        <?php if ($formOpsiAdmin === 'pilihan'): ?>
            <p>Grup <?= htmlspecialchars($grupTerpilih['nama'], ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <form class="form-keranjang" method="post" action="<?= htmlspecialchars($urlFormOpsi, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="token" value="<?= $aksesAdmin['token'] ?>">
            <div class="isian-keranjang">
                <label for="nama-opsi">Nama <?= $formOpsiAdmin === 'grup' ? 'grup' : 'pilihan' ?></label>
                <input id="nama-opsi" name="nama" maxlength="100" required
                    value="<?= htmlspecialchars($isianOpsi['nama'], ENT_QUOTES, 'UTF-8') ?>">
                <?php if ($formOpsiAdmin === 'pilihan'): ?>
                    <label for="harga-opsi">Harga tambahan (Rp)</label>
                    <input id="harga-opsi" name="harga" inputmode="decimal" maxlength="13" required
                        value="<?= htmlspecialchars($isianOpsi['harga'], ENT_QUOTES, 'UTF-8') ?>">
                    <label><input type="checkbox" name="aktif" value="1"<?= $isianOpsi['aktif'] ? ' checked' : '' ?>> Tampilkan pilihan di katalog</label>
                <?php elseif ($grupOpsiId !== null): ?>
                    <label for="min-opsi">Minimum pilihan</label>
                    <input id="min-opsi" type="number" name="min" min="0" max="65535" required
                        value="<?= htmlspecialchars((string) $isianOpsi['min'], ENT_QUOTES, 'UTF-8') ?>">
                    <label for="maks-opsi">Maksimum pilihan</label>
                    <input id="maks-opsi" type="number" name="maks" min="0" max="65535" required
                        value="<?= htmlspecialchars((string) $isianOpsi['maks'], ENT_QUOTES, 'UTF-8') ?>">
                    <small>Gunakan 1–1 untuk satu pilihan wajib, 0–2 untuk maksimal dua tambahan opsional, atau 0–0 untuk menyembunyikan grup.</small>
                <?php else: ?>
                    <small>Grup baru disembunyikan sampai kamu menambahkan pilihan dan mengatur batasnya.</small>
                <?php endif; ?>
            </div>
            <button type="submit">Simpan</button>
            <p class="detail-kembali"><a href="<?= $urlOpsiHtml ?>">Batal</a></p>
        </form>
    </section>
<?php else: ?>
    <p><a class="tautan-checkout" href="<?= $urlOpsiHtml ?>&amp;grup=baru">Tambah grup</a></p>
    <?php if ($opsiMenuAdmin['grup'] === []): ?>
        <p>Menu ini belum punya grup pilihan.</p>
    <?php endif; ?>
    <?php foreach ($opsiMenuAdmin['grup'] as $idGrup => $grup): ?>
        <section class="checkout-bagian" aria-labelledby="judul-grup-admin-<?= $idGrup ?>">
            <h3 id="judul-grup-admin-<?= $idGrup ?>"><?= htmlspecialchars($grup['nama'], ENT_QUOTES, 'UTF-8') ?></h3>
            <p><?= $grup['maks'] === 0 ? 'Disembunyikan' : 'Minimum ' . $grup['min'] . ', maksimum ' . $grup['maks'] ?></p>
            <?php if ($grup['min'] > jumlahPilihanAktifAdmin($grup)): ?>
                <p>Tambahkan pilihan aktif agar pelanggan dapat memesan menu ini.</p>
            <?php endif; ?>
            <p class="detail-kembali">
                <a href="<?= $urlOpsiHtml ?>&amp;grup=<?= $idGrup ?>">Ubah grup</a> &middot;
                <a href="<?= $urlOpsiHtml ?>&amp;grup=<?= $idGrup ?>&amp;pilihan=baru">Tambah pilihan</a>
            </p>
            <?php if ($grup['pilihan'] !== []): ?>
                <ul>
                    <?php foreach ($grup['pilihan'] as $idPilihan => $pilihan): ?>
                        <li class="detail-kembali">
                            <?= htmlspecialchars($pilihan['nama'], ENT_QUOTES, 'UTF-8') ?>
                            &middot; <?= formatHargaMenu($pilihan['harga']) ?>
                            <?= $pilihan['aktif'] ? '' : ' &middot; Nonaktif' ?>
                            &middot; <a href="<?= $urlOpsiHtml ?>&amp;grup=<?= $idGrup ?>&amp;pilihan=<?= $idPilihan ?>"
                                aria-label="Ubah <?= htmlspecialchars($pilihan['nama'], ENT_QUOTES, 'UTF-8') ?>">Ubah</a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
<?php endif; ?>

<?php

// Fungsi MySQL untuk membaca dan menyimpan grup serta pilihannya.
function ambilOpsiMenuAdmin(mysqli $conn, int $outletId, int $menuId): ?array
{
    $sql = 'SELECT m.nama_menu, g.grup_opsi_id, g.nama_grup, g.pilihan_min, g.pilihan_maks,
                   p.pilihan_opsi_id, p.nama_pilihan, p.harga_tambahan, p.is_aktif
            FROM menu m
            JOIN kategori k ON k.kategori_id = m.kategori_id
            LEFT JOIN grup_opsi g ON g.menu_id = m.menu_id
            LEFT JOIN pilihan_opsi p ON p.grup_opsi_id = g.grup_opsi_id
            WHERE k.outlet_id = ? AND m.menu_id = ?
            ORDER BY g.grup_opsi_id, p.pilihan_opsi_id';
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ii', $outletId, $menuId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $namaMenu, $grupId, $namaGrup, $minimum, $maksimum, $pilihanId, $namaPilihan, $harga, $aktif);
    $data = null;

    while (mysqli_stmt_fetch($stmt)) {
        $data ??= ['nama' => $namaMenu, 'grup' => []];
        if ($grupId === null) {
            continue;
        }

        $data['grup'][$grupId] ??= [
            'nama' => $namaGrup, 'min' => (int) $minimum, 'maks' => (int) $maksimum, 'pilihan' => [],
        ];
        if ($pilihanId !== null) {
            $data['grup'][$grupId]['pilihan'][$pilihanId] = [
                'nama' => $namaPilihan, 'harga' => $harga, 'aktif' => (bool) $aktif,
            ];
        }
    }

    mysqli_stmt_close($stmt);
    return $data;
}

function simpanOpsiMenuAdmin(
    mysqli $conn, int $outletId, int $menuId, ?int $grupId, ?int $pilihanId, bool $formPilihan, array $isian
): string {
    return jalankanPerubahanDenganKunciOutlet($conn, $outletId, function () use ($conn, $outletId, $menuId, $grupId, $pilihanId, $formPilihan, $isian): string {
        // Muat ulang setelah kunci diperoleh untuk memeriksa relasi dan pilihan aktif terbaru.
        $data = ambilOpsiMenuAdmin($conn, $outletId, $menuId);
        if ($data === null || ($grupId !== null && !isset($data['grup'][$grupId]))) {
            throw new DomainException('Menu atau grup tidak ditemukan.');
        }

        $nama = trim($isian['nama']);
        if ($nama === '' || mb_strlen($nama, 'UTF-8') > 100) {
            throw new DomainException('Nama wajib diisi, maksimal 100 karakter.');
        }

        if ($formPilihan && $grupId !== null) {
            return simpanPilihanAdmin($conn, $grupId, $pilihanId, $data['grup'][$grupId], $nama, $isian);
        }

        return simpanGrupOpsiAdmin($conn, $menuId, $grupId, $data['grup'][$grupId] ?? null, $nama, $isian);
    });
}

function jumlahPilihanAktifAdmin(array $grup): int
{
    return count(array_filter($grup['pilihan'], static fn (array $pilihan): bool => $pilihan['aktif']));
}

function simpanGrupOpsiAdmin(mysqli $conn, int $menuId, ?int $grupId, ?array $grup, string $nama, array $isian): string
{
    if ($grupId === null) {
        $stmt = mysqli_prepare($conn, 'INSERT INTO grup_opsi (menu_id, nama_grup, pilihan_min, pilihan_maks) VALUES (?, ?, 0, 0)');
        mysqli_stmt_bind_param($stmt, 'is', $menuId, $nama);
    } else {
        $batas = ['options' => ['min_range' => 0, 'max_range' => 65535]];
        $minimum = filter_var($isian['min'], FILTER_VALIDATE_INT, $batas);
        $maksimum = filter_var($isian['maks'], FILTER_VALIDATE_INT, $batas);
        if ($minimum === false || $maksimum === false || $minimum > $maksimum) {
            throw new DomainException('Minimum dan maksimum harus antara 0 dan 65.535. Minimum tidak boleh melebihi maksimum.');
        }
        if ($minimum > jumlahPilihanAktifAdmin($grup)) {
            throw new DomainException('Tambahkan atau aktifkan pilihan sebelum menaikkan batas minimum.');
        }

        $stmt = mysqli_prepare($conn, 'UPDATE grup_opsi SET nama_grup = ?, pilihan_min = ?, pilihan_maks = ? WHERE grup_opsi_id = ? AND menu_id = ?');
        mysqli_stmt_bind_param($stmt, 'siiii', $nama, $minimum, $maksimum, $grupId, $menuId);
    }

    try {
        mysqli_stmt_execute($stmt);
    } finally {
        mysqli_stmt_close($stmt);
    }

    return $grupId === null ? 'Grup ditambahkan. Tambahkan pilihan lalu atur batas agar grup tampil di katalog.' : 'Grup diperbarui.';
}

function simpanPilihanAdmin(mysqli $conn, int $grupId, ?int $pilihanId, array $grup, string $nama, array $isian): string
{
    $harga = bacaHargaAdmin($isian['harga']);
    $aktif = (int) $isian['aktif'];
    if ($pilihanId === null) {
        $stmt = mysqli_prepare($conn, 'INSERT INTO pilihan_opsi (grup_opsi_id, nama_pilihan, harga_tambahan, is_aktif) VALUES (?, ?, ?, ?)');
        mysqli_stmt_bind_param($stmt, 'issi', $grupId, $nama, $harga, $aktif);
    } else {
        $pilihan = $grup['pilihan'][$pilihanId] ?? null;
        if ($pilihan === null) {
            throw new DomainException('Pilihan tidak ditemukan pada grup ini.');
        }
        if (!$aktif && $pilihan['aktif'] && jumlahPilihanAktifAdmin($grup) <= $grup['min']) {
            throw new DomainException('Aktifkan pilihan pengganti atau turunkan batas minimum terlebih dahulu.');
        }

        $stmt = mysqli_prepare($conn, 'UPDATE pilihan_opsi SET nama_pilihan = ?, harga_tambahan = ?, is_aktif = ? WHERE pilihan_opsi_id = ? AND grup_opsi_id = ?');
        mysqli_stmt_bind_param($stmt, 'ssiii', $nama, $harga, $aktif, $pilihanId, $grupId);
    }

    try {
        mysqli_stmt_execute($stmt);
    } finally {
        mysqli_stmt_close($stmt);
    }

    return $pilihanId === null ? 'Pilihan ditambahkan.' : 'Pilihan diperbarui.';
}
