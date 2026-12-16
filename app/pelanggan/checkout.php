<?php

declare(strict_types=1);

function hitungTagihanCheckout(int $subtotalSen, int $pajakPersen): array
{
    // Bulatkan pajak dari subtotal ke sen terdekat tanpa aritmetika float.
    $pajakSen = intdiv($subtotalSen, 100) * $pajakPersen
        + intdiv(($subtotalSen % 100) * $pajakPersen + 50, 100);

    return [
        'subtotal_sen' => $subtotalSen,
        'pajak_persen' => $pajakPersen,
        'pajak_sen' => $pajakSen,
        'total_sen' => $subtotalSen + $pajakSen,
    ];
}

function siapkanRingkasanCheckout(mysqli $conn, array $katalog, array $keranjang, int $pajakPersen): array
{
    $itemCheckout = [];

    foreach ($keranjang as $kunci => $item) {
        $itemCheckout[$kunci] = periksaUlangItemKeranjang($conn, $katalog, $item, $item['kuantitas']);
    }

    return [
        'item' => $itemCheckout,
        'tagihan' => hitungTagihanCheckout(ringkasKeranjang($itemCheckout)['total_sen'], $pajakPersen),
    ];
}

function bacaIsianCheckout(array $input): array
{
    $isian = [];
    foreach (['nama', 'email', 'jenis_layanan', 'nomor_meja'] as $kolom) {
        $nilai = $input[$kolom] ?? '';
        $isian[$kolom] = is_string($nilai) ? trim($nilai) : '';
    }
    $metode = $input['metode_pembayaran'] ?? 'bayar_di_kasir';
    $isian['metode_pembayaran'] = is_string($metode) ? $metode : '';
    return $isian;
}

function validasiMetodePembayaran(string $metode, int $totalSen, bool $sandboxAktif): void
{
    if ($metode === 'bayar_di_kasir') {
        return;
    }
    if (!$sandboxAktif || !in_array($metode, ['qris', 'virtual_account'], true)) {
        throw new InvalidArgumentException('Metode pembayaran belum tersedia. Pilih bayar di kasir.');
    }
    if ($totalSen < 100 || $totalSen % 100 !== 0) {
        throw new InvalidArgumentException('Pembayaran digital membutuhkan total rupiah bulat. Pilih bayar di kasir.');
    }
}

function validasiIdentitasCheckout(mysqli $conn, int $outletId, array $konteksPesanan, array $isian): array
{
    if ($isian['nama'] === '' || mb_strlen($isian['nama'], 'UTF-8') > 100) {
        throw new InvalidArgumentException('Nama pemesan wajib diisi, maksimal 100 karakter.');
    }

    $email = $isian['email'] === '' ? null : $isian['email'];
    if ($email !== null && (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
        throw new InvalidArgumentException('Masukkan alamat email yang valid atau kosongkan kolom email.');
    }

    $dariQr = ($konteksPesanan['jenis_layanan'] ?? null) === 'dine_in';
    $layanan = $dariQr ? 'dine_in' : $isian['jenis_layanan'];
    if (!in_array($layanan, ['dine_in', 'takeaway'], true)) {
        throw new InvalidArgumentException('Pilih jenis layanan Dine-in atau Takeaway.');
    }

    $meja = null;
    if ($layanan === 'dine_in') {
        $nomor = filter_var($dariQr ? $konteksPesanan['nomor_meja'] : $isian['nomor_meja'], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 65535],
        ]);
        $meja = $nomor === false ? null : cariMeja($conn, $outletId, $nomor);
        if ($meja === null || ($dariQr && $meja['meja_id'] !== $konteksPesanan['meja_id'])) {
            throw new InvalidArgumentException('Nomor meja Dine-in harus terdaftar.');
        }
    }

    return [
        'nama' => $isian['nama'],
        'email' => $email,
        'jenis_layanan' => $layanan,
        'meja' => $meja,
    ];
}

// Simpan pesanan dan rinciannya setelah tinjauan checkout disetujui.
function sidikTinjauanCheckout(int $outletId, array $checkout, array $identitas): string
{
    return hash('sha256', serialize([$outletId, $checkout, $identitas]));
}

function nominalUntukDatabase(int $sen): string
{
    return sprintf('%d.%02d', intdiv($sen, 100), $sen % 100);
}

function cariKodeCheckout(mysqli $conn, string $kunci): ?string
{
    $stmt = mysqli_prepare($conn, 'SELECT kode_pesanan FROM pesanan WHERE kunci_checkout = ?');
    mysqli_stmt_bind_param($stmt, 's', $kunci);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $kode);
    $hasil = mysqli_stmt_fetch($stmt) ? $kode : null;
    mysqli_stmt_close($stmt);
    return $hasil;
}

function simpanPesananCheckout(
    mysqli $conn,
    int $outletId,
    array $keranjang,
    array $konteksPesanan,
    array $tinjauan,
    int $pajakPersen
): string {
    $kunci = $tinjauan['kunci'];
    $pesananSebelumnya = cariKodeCheckout($conn, $kunci);
    if ($pesananSebelumnya !== null) {
        return $pesananSebelumnya;
    }

    mysqli_begin_transaction($conn);

    try {
        // Status buka dikunci sampai rangkaian penyimpanan pesanan selesai.
        $stmt = mysqli_prepare($conn, 'SELECT is_menerima_pesanan FROM outlet WHERE outlet_id = ? FOR UPDATE');
        mysqli_stmt_bind_param($stmt, 'i', $outletId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $menerimaPesanan);
        $outletBuka = mysqli_stmt_fetch($stmt) && (bool) $menerimaPesanan;
        mysqli_stmt_close($stmt);
        if (!$outletBuka) {
            throw new InvalidArgumentException('Outlet sedang tidak menerima pesanan.');
        }

        if ($keranjang === []) {
            throw new InvalidArgumentException('Keranjang masih kosong.');
        }

        $katalog = ambilKatalog($conn);
        if ($katalog['outlet_id'] !== $outletId) {
            throw new InvalidArgumentException('Outlet belum tersedia.');
        }

        $checkout = siapkanRingkasanCheckout($conn, $katalog, $keranjang, $pajakPersen);
        $identitas = validasiIdentitasCheckout($conn, $outletId, $konteksPesanan, $tinjauan['isian']);
        $metode = $tinjauan['isian']['metode_pembayaran'] ?? 'bayar_di_kasir';
        validasiMetodePembayaran($metode, $checkout['tagihan']['total_sen'], pembayaranSandboxAktif());
        if ($metode !== 'bayar_di_kasir') {
            $identitas['metode_pembayaran'] = $metode;
        }
        if (!hash_equals($tinjauan['sidik'], sidikTinjauanCheckout($outletId, $checkout, $identitas))) {
            throw new InvalidArgumentException('Isi keranjang, meja, atau tagihan berubah. Tinjau pesanan kembali.');
        }

        $tagihan = $checkout['tagihan'];
        if ($tagihan['total_sen'] > 999999999999) {
            throw new InvalidArgumentException('Total pesanan melebihi batas dan perlu dikurangi.');
        }

        $kode = 'VION-' . strtoupper(bin2hex(random_bytes(8)));
        $mejaId = $identitas['meja']['meja_id'] ?? null;
        $layanan = $identitas['jenis_layanan'];
        $nama = $identitas['nama'];
        $email = $identitas['email'];
        $subtotal = nominalUntukDatabase($tagihan['subtotal_sen']);
        $pajak = nominalUntukDatabase($tagihan['pajak_sen']);
        $total = nominalUntukDatabase($tagihan['total_sen']);

        $stmt = mysqli_prepare($conn, 'INSERT INTO pesanan (
            kode_pesanan, kunci_checkout, outlet_id, meja_id, jenis_layanan, nama_pemesan,
            email_pemesan, subtotal, pajak_persen, pajak, total_tagihan
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        mysqli_stmt_bind_param(
            $stmt, 'ssiissssiss', $kode, $kunci, $outletId, $mejaId, $layanan, $nama,
            $email, $subtotal, $pajakPersen, $pajak, $total
        );
        mysqli_stmt_execute($stmt);
        $pesananId = mysqli_stmt_insert_id($stmt);
        mysqli_stmt_close($stmt);

        simpanItemPesanan($conn, $pesananId, $checkout['item']);

        $statusBayar = $metode === 'bayar_di_kasir' ? 'menunggu_kasir' : 'menunggu_digital';
        $stmt = mysqli_prepare($conn, 'INSERT INTO pembayaran (pesanan_id, metode_pembayaran, status_pembayaran) VALUES (?, ?, ?)');
        mysqli_stmt_bind_param($stmt, 'iss', $pesananId, $metode, $statusBayar);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        mysqli_commit($conn);
        return $kode;
    } catch (Throwable $kesalahan) {
        mysqli_rollback($conn);
        // Kunci unik menangani pengiriman ulang meski permintaan tiba hampir bersamaan.
        if ($kesalahan instanceof mysqli_sql_exception && $kesalahan->getCode() === 1062) {
            $pesananSebelumnya = cariKodeCheckout($conn, $kunci);
            if ($pesananSebelumnya !== null) {
                return $pesananSebelumnya;
            }
        }
        throw $kesalahan;
    }
}

function simpanItemPesanan(mysqli $conn, int $pesananId, array $daftarItem): void
{
    $stmtItem = mysqli_prepare($conn, 'INSERT INTO item_pesanan (
        pesanan_id, menu_id, nama_menu_saat_pesan, harga_dasar_saat_pesan, kuantitas, catatan
    ) VALUES (?, ?, ?, ?, ?, ?)');
    $stmtOpsi = mysqli_prepare($conn, 'INSERT INTO pilihan_item_pesanan (
        item_pesanan_id, pilihan_opsi_id, nama_grup_saat_pesan,
        nama_pilihan_saat_pesan, harga_tambahan_saat_pesan
    ) VALUES (?, ?, ?, ?, ?)');

    foreach ($daftarItem as $item) {
        $menuId = $item['menu_id'];
        $nama = $item['nama'];
        $harga = nominalUntukDatabase($item['harga_dasar_sen']);
        $kuantitas = $item['kuantitas'];
        $catatan = $item['catatan'] === '' ? null : $item['catatan'];
        mysqli_stmt_bind_param($stmtItem, 'iissis', $pesananId, $menuId, $nama, $harga, $kuantitas, $catatan);
        mysqli_stmt_execute($stmtItem);
        $itemId = mysqli_stmt_insert_id($stmtItem);

        foreach ($item['rincian_pilihan'] as $opsiId => $rincian) {
            $grup = $rincian['grup'];
            $namaOpsi = $item['pilihan'][$opsiId];
            $hargaTambahan = nominalUntukDatabase($rincian['harga_sen']);
            mysqli_stmt_bind_param($stmtOpsi, 'iisss', $itemId, $opsiId, $grup, $namaOpsi, $hargaTambahan);
            mysqli_stmt_execute($stmtOpsi);
        }
    }

    mysqli_stmt_close($stmtItem);
    mysqli_stmt_close($stmtOpsi);
}
