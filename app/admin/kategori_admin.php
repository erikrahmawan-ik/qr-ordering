<?php

declare(strict_types=1);

$daftarKategoriAdmin = ambilKategoriAdmin($conn, $outletId);
$pesanKategoriAdmin = $_SESSION['pesan_kategori_admin'] ?? null;
unset($_SESSION['pesan_kategori_admin']);
$isianKategori = ['id' => '', 'nama' => '', 'urutan' => '0'];

if ($aksesAdmin['post']) {
    if (!$aksesAdmin['token_sah']) {
        http_response_code(403);
        $aksesAdmin['pesan'] = 'Permintaan tidak valid. Muat ulang halaman dan coba lagi.';
    } else {
        try {
            $aksi = $_POST['aksi'] ?? null;
            $inputId = $_POST['kategori_id'] ?? '';
            $kategoriId = $inputId === '' ? null : bacaIdAdmin($inputId);
            if ($kategoriId === false) {
                throw new DomainException('ID kategori tidak valid.');
            }

            if ($aksi === 'simpan_kategori') {
                $nama = $_POST['nama'] ?? '';
                $urutan = $_POST['urutan'] ?? '';
                $isianKategori = [
                    'id' => $kategoriId ?? '',
                    'nama' => is_string($nama) ? $nama : '',
                    'urutan' => is_string($urutan) ? $urutan : '',
                ];
                simpanKategoriAdmin($conn, $outletId, $kategoriId, $isianKategori['nama'], $isianKategori['urutan']);
                $_SESSION['pesan_kategori_admin'] = $kategoriId === null ? 'Kategori ditambahkan.' : 'Kategori diperbarui.';
            } elseif ($aksi === 'hapus_kategori' && $kategoriId !== null) {
                hapusKategoriAdmin($conn, $outletId, $kategoriId);
                $_SESSION['pesan_kategori_admin'] = 'Kategori dihapus.';
            } else {
                throw new DomainException('Tindakan kategori tidak valid.');
            }

            header('Location: ?r=admin/kategori', true, 303);
            exit;
        } catch (DomainException $kesalahan) {
            http_response_code(422);
            $aksesAdmin['pesan'] = $kesalahan->getMessage();
        }
    }
} elseif (isset($_GET['edit'])) {
    $editId = bacaIdAdmin($_GET['edit']);
    if ($editId === false || !isset($daftarKategoriAdmin[$editId])) {
        http_response_code(404);
        $aksesAdmin['pesan'] = 'Kategori tidak ditemukan.';
    } else {
        $isianKategori = $daftarKategoriAdmin[$editId];
    }
}

?>
<p class="navigasi-kembali"><a class="tautan-kembali" href="?r=admin" aria-label="Kembali ke dasbor admin">Dasbor admin</a></p>
<h2>Kelola kategori</h2>

<?php if ($pesanKategoriAdmin !== null): ?>
    <p role="status"><?= htmlspecialchars($pesanKategoriAdmin, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<section class="checkout-bagian" aria-labelledby="judul-form-kategori">
    <h3 id="judul-form-kategori"><?= $isianKategori['id'] === '' ? 'Tambah kategori' : 'Ubah kategori' ?></h3>
    <form class="form-keranjang" method="post" action="?r=admin/kategori">
        <input type="hidden" name="token" value="<?= $aksesAdmin['token'] ?>">
        <input type="hidden" name="kategori_id" value="<?= $isianKategori['id'] ?>">
        <div class="isian-keranjang">
            <label for="nama-kategori">Nama kategori</label>
            <input id="nama-kategori" name="nama" maxlength="100" required
                value="<?= htmlspecialchars($isianKategori['nama'], ENT_QUOTES, 'UTF-8') ?>">
            <label for="urutan-kategori">Urutan tampil</label>
            <input id="urutan-kategori" name="urutan" type="number" min="0" max="65535" required
                value="<?= htmlspecialchars((string) $isianKategori['urutan'], ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <button type="submit" name="aksi" value="simpan_kategori">Simpan kategori</button>
        <?php if ($isianKategori['id'] !== ''): ?>
            <a href="?r=admin/kategori">Batal mengubah</a>
        <?php endif; ?>
    </form>
</section>

<h3>Daftar kategori</h3>
<?php if ($daftarKategoriAdmin === []): ?>
    <p>Belum ada kategori.</p>
<?php else: ?>
    <div class="daftar-keranjang">
        <?php foreach ($daftarKategoriAdmin as $kategoriAdmin): ?>
            <article class="menu-card">
                <h4><?= htmlspecialchars($kategoriAdmin['nama'], ENT_QUOTES, 'UTF-8') ?></h4>
                <p>Urutan <?= $kategoriAdmin['urutan'] ?> &middot; <?= $kategoriAdmin['jumlah_menu'] ?> menu</p>
                <a href="?r=admin/kategori&amp;edit=<?= $kategoriAdmin['id'] ?>">Ubah</a>
                <?php if ($kategoriAdmin['jumlah_menu'] === 0): ?>
                    <form class="kontrol-item" method="post" action="?r=admin/kategori">
                        <input type="hidden" name="token" value="<?= $aksesAdmin['token'] ?>">
                        <input type="hidden" name="kategori_id" value="<?= $kategoriAdmin['id'] ?>">
                        <button type="submit" name="aksi" value="hapus_kategori">Hapus kategori</button>
                    </form>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php

function simpanKategoriAdmin(mysqli $conn, int $outletId, ?int $kategoriId, string $nama, string $urutan): void
{
    $nama = trim($nama);
    if ($nama === '' || mb_strlen($nama, 'UTF-8') > 100) {
        throw new DomainException('Nama kategori wajib diisi, maksimal 100 karakter.');
    }

    $nomorUrut = filter_var($urutan, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 0, 'max_range' => 65535],
    ]);
    if ($nomorUrut === false) {
        throw new DomainException('Urutan tampil harus berupa angka antara 0 dan 65.535.');
    }

    if ($kategoriId === null) {
        $stmt = mysqli_prepare($conn, 'INSERT INTO kategori (outlet_id, nama_kategori, urutan_tampil) VALUES (?, ?, ?)');
        mysqli_stmt_bind_param($stmt, 'isi', $outletId, $nama, $nomorUrut);
    } else {
        $stmt = mysqli_prepare($conn, 'UPDATE kategori SET nama_kategori = ?, urutan_tampil = ? WHERE outlet_id = ? AND kategori_id = ?');
        mysqli_stmt_bind_param($stmt, 'siii', $nama, $nomorUrut, $outletId, $kategoriId);
    }

    try {
        mysqli_stmt_execute($stmt);
        $berubah = mysqli_stmt_affected_rows($stmt) > 0;
    } catch (mysqli_sql_exception $kesalahan) {
        if ($kesalahan->getCode() === 1062) {
            throw new DomainException("Kategori $nama sudah tersedia.");
        }
        throw $kesalahan;
    } finally {
        mysqli_stmt_close($stmt);
    }

    if ($kategoriId !== null && !$berubah && !isset(ambilKategoriAdmin($conn, $outletId)[$kategoriId])) {
        throw new DomainException('Kategori tidak ditemukan.');
    }
}

function hapusKategoriAdmin(mysqli $conn, int $outletId, int $kategoriId): void
{
    $stmt = mysqli_prepare($conn, 'DELETE FROM kategori WHERE outlet_id = ? AND kategori_id = ?');
    mysqli_stmt_bind_param($stmt, 'ii', $outletId, $kategoriId);

    try {
        mysqli_stmt_execute($stmt);
        if (mysqli_stmt_affected_rows($stmt) === 0) {
            throw new DomainException('Kategori tidak ditemukan.');
        }
    } catch (mysqli_sql_exception $kesalahan) {
        if ($kesalahan->getCode() === 1451) {
            throw new DomainException('Kategori masih digunakan. Pindahkan menunya sebelum menghapus kategori.');
        }
        throw $kesalahan;
    } finally {
        mysqli_stmt_close($stmt);
    }
}
