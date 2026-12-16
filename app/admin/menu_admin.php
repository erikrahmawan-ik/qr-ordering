<?php

declare(strict_types=1);

// Siapkan daftar, filter, dan isian formulir.
$kategoriMenuAdmin = ambilKategoriAdmin($conn, $outletId);
$daftarMenuAdmin = ambilMenuAdmin($conn, $outletId);
$labelFilterMenu = ['tersedia' => 'Tersedia', 'habis' => 'Habis', 'nonaktif' => 'Nonaktif'];
$filterMenu = $_GET['status'] ?? 'tersedia';
if (!is_string($filterMenu) || !isset($labelFilterMenu[$filterMenu])) {
    $filterMenu = 'tersedia';
}

$urlDaftarMenu = '?r=admin/menu' . ($filterMenu === 'tersedia' ? '' : '&status=' . $filterMenu);
$pesanMenuAdmin = $_SESSION['pesan_menu_admin'] ?? null;
unset($_SESSION['pesan_menu_admin']);
$tampilkanFormMenu = false;
$isianMenu = ['id' => '', 'kategori_id' => '', 'nama' => '', 'deskripsi' => '', 'harga' => '', 'aktif' => true, 'habis' => false];

// Proses kiriman sebelum menampilkan halaman.
if ($aksesAdmin['post'] && !$aksesAdmin['token_sah']) {
    http_response_code(403);
    $aksesAdmin['pesan'] = 'Permintaan tidak valid. Muat ulang halaman dan coba lagi.';
} elseif ($aksesAdmin['post']) {
    try {
        $aksi = $_POST['aksi'] ?? null;
        $inputId = $_POST['menu_id'] ?? '';
        $menuId = $inputId === '' ? null : bacaIdAdmin($inputId);
        if ($menuId === false) {
            throw new DomainException('ID menu tidak valid.');
        }

        if ($aksi === 'simpan_menu') {
            $tampilkanFormMenu = true;
            $isianMenu = [
                'id' => $menuId ?? '',
                'kategori_id' => bacaTeksFormAdmin($_POST, 'kategori_id'),
                'nama' => bacaTeksFormAdmin($_POST, 'nama'),
                'deskripsi' => bacaTeksFormAdmin($_POST, 'deskripsi'),
                'harga' => bacaTeksFormAdmin($_POST, 'harga'),
                'aktif' => ($_POST['aktif'] ?? null) === '1',
                'habis' => ($_POST['habis'] ?? null) === '1',
            ];
        } elseif ($menuId !== null && isset($daftarMenuAdmin[$menuId])) {
            $tampilkanFormMenu = true;
            $isianMenu = $daftarMenuAdmin[$menuId];
        }

        $_SESSION['pesan_menu_admin'] = ubahDataMenuAdmin($conn, $outletId, $menuId, $isianMenu, $aksi);
        header('Location: ' . $urlDaftarMenu, true, 303);
        exit;
    } catch (DomainException $kesalahan) {
        http_response_code(422);
        $aksesAdmin['pesan'] = $kesalahan->getMessage();
    }
} elseif (isset($_GET['edit'])) {
    $editId = bacaIdAdmin($_GET['edit']);
    if ($editId === false || !isset($daftarMenuAdmin[$editId])) {
        http_response_code(404);
        $aksesAdmin['pesan'] = 'Menu tidak ditemukan.';
    } else {
        $tampilkanFormMenu = true;
        $isianMenu = $daftarMenuAdmin[$editId];
    }
} else {
    $tampilkanFormMenu = ($_GET['tambah'] ?? null) === '1';
}

$menuTerfilter = array_filter($daftarMenuAdmin, static function (array $menu) use ($filterMenu): bool {
    $status = !$menu['aktif'] ? 'nonaktif' : ($menu['habis'] ? 'habis' : 'tersedia');
    return $status === $filterMenu;
});
$urlDaftarMenuHtml = htmlspecialchars($urlDaftarMenu, ENT_QUOTES, 'UTF-8');

// Tampilan halaman.
?>
<p class="navigasi-kembali"><a class="tautan-kembali" href="?r=admin" aria-label="Kembali ke dasbor admin">Dasbor admin</a></p>
<h2>Kelola menu</h2>

<?php if ($pesanMenuAdmin !== null): ?>
    <p role="status"><?= htmlspecialchars($pesanMenuAdmin, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<?php if ($tampilkanFormMenu && $kategoriMenuAdmin !== []): ?>
    <section class="checkout-bagian" aria-labelledby="judul-form-menu">
        <h3 id="judul-form-menu"><?= $isianMenu['id'] === '' ? 'Tambah menu' : 'Ubah menu' ?></h3>
        <form class="form-keranjang" method="post" action="<?= $urlDaftarMenuHtml ?>">
            <input type="hidden" name="token" value="<?= $aksesAdmin['token'] ?>">
            <input type="hidden" name="menu_id" value="<?= $isianMenu['id'] ?>">
            <div class="isian-keranjang">
                <label for="kategori-menu">Kategori</label>
                <select id="kategori-menu" name="kategori_id" required>
                    <option value="">Pilih kategori</option>
                    <?php foreach ($kategoriMenuAdmin as $kategoriAdmin): ?>
                        <option value="<?= $kategoriAdmin['id'] ?>"<?= (string) $kategoriAdmin['id'] === (string) $isianMenu['kategori_id'] ? ' selected' : '' ?>>
                            <?= htmlspecialchars($kategoriAdmin['nama'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <label for="nama-menu">Nama menu</label>
                <input id="nama-menu" name="nama" maxlength="150" required
                    value="<?= htmlspecialchars($isianMenu['nama'], ENT_QUOTES, 'UTF-8') ?>">
                <label for="deskripsi-menu">Deskripsi</label>
                <textarea id="deskripsi-menu" name="deskripsi" rows="3"><?= htmlspecialchars($isianMenu['deskripsi'], ENT_QUOTES, 'UTF-8') ?></textarea>
                <label for="harga-menu">Harga (Rp)</label>
                <input id="harga-menu" name="harga" inputmode="decimal" maxlength="13" required
                    aria-describedby="petunjuk-harga-menu" value="<?= htmlspecialchars($isianMenu['harga'], ENT_QUOTES, 'UTF-8') ?>">
                <small id="petunjuk-harga-menu">Tulis tanpa pemisah ribuan, misalnya 25000 atau 25000,50.</small>
                <label><input type="checkbox" name="aktif" value="1"<?= $isianMenu['aktif'] ? ' checked' : '' ?>> Tampilkan di katalog</label>
                <label><input type="checkbox" name="habis" value="1"<?= $isianMenu['habis'] ? ' checked' : '' ?>> Tandai habis</label>
            </div>
            <button type="submit" name="aksi" value="simpan_menu">Simpan menu</button>
            <p class="detail-kembali"><a href="<?= $urlDaftarMenuHtml ?>">Batal</a></p>
        </form>
        <?php if ($isianMenu['id'] !== '' && isset($daftarMenuAdmin[$isianMenu['id']])): ?>
            <p><a class="tautan-checkout" href="?r=admin/opsi-menu&amp;menu=<?= $isianMenu['id'] ?><?= $filterMenu === 'tersedia' ? '' : '&amp;status=' . $filterMenu ?>">Kelola Varian dan Add-on</a></p>
            <form class="form-keranjang" method="post" action="<?= $urlDaftarMenuHtml ?>">
                <input type="hidden" name="token" value="<?= $aksesAdmin['token'] ?>">
                <input type="hidden" name="menu_id" value="<?= $isianMenu['id'] ?>">
                <p id="petunjuk-hapus-menu">Menu yang sudah terhubung ke pesanan atau opsi dapat disembunyikan dengan menghapus centang Tampilkan di katalog.</p>
                <button type="submit" name="aksi" value="hapus_menu" aria-describedby="petunjuk-hapus-menu">Hapus menu ini</button>
            </form>
        <?php endif; ?>
    </section>
<?php else: ?>
    <?php if ($kategoriMenuAdmin === []): ?>
        <p><a href="?r=admin/kategori">Buat kategori</a> sebelum menambahkan menu.</p>
    <?php else: ?>
        <p><a class="tautan-checkout" href="<?= $urlDaftarMenuHtml ?>&amp;tambah=1">Tambah Menu</a></p>
    <?php endif; ?>

    <nav class="category-nav filter-menu-admin" aria-label="Filter status menu">
        <ul>
            <?php foreach ($labelFilterMenu as $status => $label): ?>
                <li><a href="?r=admin/menu<?= $status === 'tersedia' ? '' : '&amp;status=' . $status ?>"<?= $status === $filterMenu ? ' aria-current="page"' : '' ?>><?= $label ?></a></li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <?php if ($menuTerfilter === []): ?>
        <p>Belum ada menu dengan status <?= strtolower($labelFilterMenu[$filterMenu]) ?>.</p>
    <?php else: ?>
        <div class="daftar-keranjang">
            <?php foreach ($menuTerfilter as $menuAdmin): ?>
                <article class="menu-card baris-menu-admin">
                    <div>
                        <h3><?= htmlspecialchars($menuAdmin['nama'], ENT_QUOTES, 'UTF-8') ?></h3>
                        <p><?= htmlspecialchars($kategoriMenuAdmin[$menuAdmin['kategori_id']]['nama'] ?? '', ENT_QUOTES, 'UTF-8') ?> &middot; <?= formatHargaMenu($menuAdmin['harga']) ?></p>
                    </div>
                    <a href="<?= $urlDaftarMenuHtml ?>&amp;edit=<?= $menuAdmin['id'] ?>"
                        aria-label="Ubah <?= htmlspecialchars($menuAdmin['nama'], ENT_QUOTES, 'UTF-8') ?>">Ubah</a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php

// Fungsi MySQL untuk membaca dan mengubah menu.
function ubahDataMenuAdmin(mysqli $conn, int $outletId, ?int $menuId, array $isian, mixed $aksi): string
{
    return jalankanPerubahanDenganKunciOutlet($conn, $outletId, function () use ($conn, $outletId, $menuId, $isian, $aksi): string {
        if ($aksi === 'simpan_menu') {
            simpanMenuAdmin($conn, $outletId, $menuId, $isian);
            $pesan = $menuId === null ? 'Menu ditambahkan.' : 'Menu diperbarui.';
        } elseif ($aksi === 'hapus_menu' && $menuId !== null) {
            hapusMenuAdmin($conn, $outletId, $menuId);
            $pesan = 'Menu dihapus.';
        } else {
            throw new DomainException('Tindakan menu tidak valid.');
        }

        return $pesan;
    });
}

function ambilMenuAdmin(mysqli $conn, int $outletId): array
{
    $sql = 'SELECT m.menu_id, m.kategori_id, m.nama_menu, m.deskripsi, m.harga, m.is_aktif, m.is_habis
            FROM menu m
            JOIN kategori k ON k.kategori_id = m.kategori_id
            WHERE k.outlet_id = ?
            ORDER BY k.urutan_tampil, k.kategori_id, m.nama_menu, m.menu_id';
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $outletId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $id, $kategoriId, $nama, $deskripsi, $harga, $aktif, $habis);
    $daftar = [];

    while (mysqli_stmt_fetch($stmt)) {
        $daftar[(int) $id] = [
            'id' => (int) $id,
            'kategori_id' => (int) $kategoriId,
            'nama' => $nama,
            'deskripsi' => $deskripsi,
            'harga' => $harga,
            'aktif' => (bool) $aktif,
            'habis' => (bool) $habis,
        ];
    }

    mysqli_stmt_close($stmt);
    return $daftar;
}

function simpanMenuAdmin(mysqli $conn, int $outletId, ?int $menuId, array $isian): void
{
    $kategoriId = bacaIdAdmin($isian['kategori_id']);
    $nama = trim($isian['nama']);
    $deskripsi = trim($isian['deskripsi']);
    $harga = bacaHargaAdmin($isian['harga']);
    $aktif = (int) $isian['aktif'];
    $habis = (int) $isian['habis'];

    if ($kategoriId === false) {
        throw new DomainException('Pilih kategori yang tersedia.');
    }
    if ($nama === '' || mb_strlen($nama, 'UTF-8') > 150) {
        throw new DomainException('Nama menu wajib diisi, maksimal 150 karakter.');
    }
    if (strlen($deskripsi) > 65535) {
        throw new DomainException('Deskripsi menu terlalu panjang.');
    }

    // Kunci kategori agar tidak terhapus selama perubahan menu.
    $stmt = mysqli_prepare($conn, 'SELECT kategori_id FROM kategori WHERE kategori_id = ? AND outlet_id = ? FOR UPDATE');
    mysqli_stmt_bind_param($stmt, 'ii', $kategoriId, $outletId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    $kategoriAda = mysqli_stmt_num_rows($stmt) === 1;
    mysqli_stmt_close($stmt);
    if (!$kategoriAda) {
        throw new DomainException('Pilih kategori yang tersedia.');
    }

    if ($menuId === null) {
        $sql = 'INSERT INTO menu (kategori_id, nama_menu, deskripsi, harga, is_aktif, is_habis)
                SELECT kategori_id, ?, ?, ?, ?, ? FROM kategori WHERE kategori_id = ? AND outlet_id = ?';
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'sssiiii', $nama, $deskripsi, $harga, $aktif, $habis, $kategoriId, $outletId);
    } else {
        if (!isset(ambilMenuAdmin($conn, $outletId)[$menuId])) {
            throw new DomainException('Menu tidak ditemukan.');
        }

        $sql = 'UPDATE menu m
                JOIN kategori asal ON asal.kategori_id = m.kategori_id AND asal.outlet_id = ?
                JOIN kategori tujuan ON tujuan.kategori_id = ? AND tujuan.outlet_id = asal.outlet_id
                SET m.kategori_id = tujuan.kategori_id, m.nama_menu = ?, m.deskripsi = ?, m.harga = ?,
                    m.is_aktif = ?, m.is_habis = ?
                WHERE m.menu_id = ?';
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'iisssiii', $outletId, $kategoriId, $nama, $deskripsi, $harga, $aktif, $habis, $menuId);
    }

    try {
        mysqli_stmt_execute($stmt);
        // UPDATE tanpa perubahan juga menghasilkan nol baris.
        if ($menuId === null && mysqli_stmt_affected_rows($stmt) === 0) {
            throw new DomainException('Kategori tidak ditemukan.');
        }
    } finally {
        mysqli_stmt_close($stmt);
    }
}

function hapusMenuAdmin(mysqli $conn, int $outletId, int $menuId): void
{
    $stmt = mysqli_prepare($conn, 'DELETE m FROM menu m
        JOIN kategori k ON k.kategori_id = m.kategori_id
        WHERE k.outlet_id = ? AND m.menu_id = ?');
    mysqli_stmt_bind_param($stmt, 'ii', $outletId, $menuId);

    try {
        mysqli_stmt_execute($stmt);
        if (mysqli_stmt_affected_rows($stmt) === 0) {
            throw new DomainException('Menu tidak ditemukan.');
        }
    } catch (mysqli_sql_exception $kesalahan) {
        if ($kesalahan->getCode() === 1451) {
            throw new DomainException('Menu masih terhubung ke pesanan atau opsi. Nonaktifkan menu untuk menyembunyikannya.');
        }
        throw $kesalahan;
    } finally {
        mysqli_stmt_close($stmt);
    }
}
