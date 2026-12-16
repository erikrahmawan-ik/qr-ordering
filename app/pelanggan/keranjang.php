<?php

declare(strict_types=1);

function buatItemKeranjang(int $menuId, array $menu, array $grupOpsi, array $input): array
{
    if ($menu['habis']) {
        throw new InvalidArgumentException('Menu ini sudah habis.');
    }

    $kuantitas = filter_var($input['kuantitas'] ?? null, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 65535],
    ]);
    if ($kuantitas === false) {
        throw new InvalidArgumentException('Jumlah menu harus berupa angka antara 1 dan 65.535.');
    }

    $catatan = $input['catatan'] ?? '';
    if (!is_string($catatan) || strlen($catatan) > 65535) {
        throw new InvalidArgumentException('Catatan menu tidak valid atau terlalu panjang.');
    }

    $opsi = $input['opsi'] ?? [];
    if (!is_array($opsi) || array_diff_key($opsi, $grupOpsi)) {
        throw new InvalidArgumentException('Ada pilihan yang tidak tersedia untuk menu ini.');
    }

    // Harga dihitung dari MySQL dalam satuan sen agar tidak memakai aritmetika float.
    $hargaDasarSen = hargaDalamSen($menu['harga']);
    $hargaSatuanSen = $hargaDasarSen;
    $rincianPilihan = [];
    $pilihanItem = [];

    foreach ($grupOpsi as $grupId => $grup) {
        $pilihan = $opsi[$grupId] ?? [];
        if (!is_array($pilihan)) {
            $pilihan = $pilihan === '' ? [] : [$pilihan];
        }

        $jumlahPilihan = count($pilihan);
        if ($jumlahPilihan < $grup['minimum'] || $jumlahPilihan > $grup['maksimum']) {
            throw new InvalidArgumentException('Periksa jumlah pilihan pada grup ' . $grup['nama'] . '.');
        }

        foreach ($pilihan as $pilihanId) {
            if (!is_string($pilihanId) || !isset($grup['pilihan'][$pilihanId]) || isset($pilihanItem[$pilihanId])) {
                throw new InvalidArgumentException('Ada pilihan yang tidak tersedia atau dipilih lebih dari sekali.');
            }

            $opsiMenu = $grup['pilihan'][$pilihanId];
            $pilihanItem[$pilihanId] = $opsiMenu['nama'];
            $hargaTambahanSen = hargaDalamSen($opsiMenu['harga']);
            $hargaSatuanSen += $hargaTambahanSen;
            $rincianPilihan[$pilihanId] = [
                'grup' => $grup['nama'],
                'harga_sen' => $hargaTambahanSen,
            ];
        }
    }

    ksort($pilihanItem);
    ksort($rincianPilihan);

    return [
        'menu_id' => $menuId,
        'nama' => $menu['nama'],
        'pilihan' => $pilihanItem,
        'rincian_pilihan' => $rincianPilihan,
        'harga_dasar_sen' => $hargaDasarSen,
        'kuantitas' => $kuantitas,
        'catatan' => trim($catatan),
        'harga_satuan_sen' => $hargaSatuanSen,
    ];
}

function tambahItemKeranjang(array $keranjang, array $item): array
{
    // Urutan pemilihan opsi tidak mengubah identitas satu baris.
    $kunci = hash('sha256', serialize([$item['menu_id'], array_keys($item['pilihan']), $item['catatan']]));
    $item['kuantitas'] += $keranjang[$kunci]['kuantitas'] ?? 0;

    if ($item['kuantitas'] > 65535) {
        throw new InvalidArgumentException('Jumlah menu yang sama melebihi batas keranjang.');
    }

    $keranjang[$kunci] = $item;
    return $keranjang;
}


function ringkasKeranjang(array $keranjang): array
{
    $ringkasan = ['jumlah' => 0, 'total_sen' => 0];

    foreach ($keranjang as $item) {
        $ringkasan['jumlah'] += $item['kuantitas'];
        $ringkasan['total_sen'] += $item['harga_satuan_sen'] * $item['kuantitas'];
    }

    return $ringkasan;
}

function ubahItemKeranjang(
    array $keranjang,
    string $kunci,
    string $aksi,
    mysqli $conn,
    array $katalog
): array {
    if (!isset($keranjang[$kunci])) {
        throw new InvalidArgumentException('Item tidak ditemukan di keranjang.');
    }

    $item = $keranjang[$kunci];
    switch ($aksi) {
        case 'hapus':
            unset($keranjang[$kunci]);
            return $keranjang;

        case 'kurangi':
            if ($item['kuantitas'] <= 1) {
                throw new InvalidArgumentException('Jumlah minimum satu. Gunakan tombol Hapus untuk mengeluarkan item.');
            }
            $keranjang[$kunci]['kuantitas']--;
            return $keranjang;

        case 'tambah':
            $keranjang[$kunci] = periksaUlangItemKeranjang($conn, $katalog, $item, $item['kuantitas'] + 1);
            return $keranjang;

        default:
            throw new InvalidArgumentException('Tindakan keranjang tidak dikenal.');
    }
}


function periksaUlangItemKeranjang(mysqli $conn, array $katalog, array $item, int $kuantitas): array
{
    $menu = cariMenuKatalog($katalog, $item['menu_id']);
    if ($menu === null || $menu['habis']) {
        throw new InvalidArgumentException('Menu ' . $item['nama'] . ' sudah tidak tersedia. Perbarui keranjang terlebih dahulu.');
    }

    $grupOpsi = ambilOpsiMenu($conn, $item['menu_id']);
    $opsi = [];
    $jumlahPilihanAktif = 0;
    foreach ($grupOpsi as $grupId => $grup) {
        $pilihanAktif = array_intersect_key($grup['pilihan'], $item['pilihan']);
        $opsi[$grupId] = array_map('strval', array_keys($pilihanAktif));
        $jumlahPilihanAktif += count($pilihanAktif);
    }

    if ($jumlahPilihanAktif !== count($item['pilihan'])) {
        throw new InvalidArgumentException('Ada varian atau add-on untuk ' . $item['nama'] . ' yang sudah tidak tersedia.');
    }

    return buatItemKeranjang($item['menu_id'], $menu, $grupOpsi, [
        'kuantitas' => $kuantitas,
        'catatan' => $item['catatan'],
        'opsi' => $opsi,
    ]);
}
