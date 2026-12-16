<?php

declare(strict_types=1);

use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

$nomorQr = bacaNomorMeja($_GET['table'] ?? null);
$urlQr = null;
$svgQr = null;

if ($aksesAdmin['post']) {
    http_response_code(405);
    header('Allow: GET, HEAD');
    $aksesAdmin['pesan'] = 'Gunakan tautan QR dari halaman Meja & QR.';
} elseif ($nomorQr === false || cariMeja($conn, $outletId, $nomorQr) === null) {
    http_response_code(404);
    $aksesAdmin['pesan'] = 'Nomor meja tidak terdaftar.';
} else {
    $lokasiKonfigurasiQr = $akarProyek . '/config/app.local.php';
    $konfigurasiQr = is_file($lokasiKonfigurasiQr) ? require $lokasiKonfigurasiQr : [];
    $alamatQr = $konfigurasiQr['alamat_publik'] ?? null;

    if (!is_string($alamatQr) || !is_file($akarProyek . '/vendor/autoload.php')) {
        http_response_code(503);
        $aksesAdmin['pesan'] = 'Lengkapi alamat publik dan dependensi Composer untuk membuat QR.';
    } else {
        require_once $akarProyek . '/vendor/autoload.php';
        try {
            $urlQr = buatUrlMeja($alamatQr, $nomorQr);
            $svgQr = buatQrMeja($urlQr);
        } catch (InvalidArgumentException $kesalahan) {
            http_response_code(503);
            $aksesAdmin['pesan'] = $kesalahan->getMessage();
        }
    }
}

if ($svgQr === null) {
    ?>
    <p class="navigasi-kembali"><a class="tautan-kembali" href="?r=admin/meja" aria-label="Kembali ke Meja dan QR">Meja &amp; QR</a></p>
    <?php
    return;
}

$halamanQrMandiri = true;
$config = require $akarProyek . '/config/app.php';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>QR Meja <?= $nomorQr ?></title>
    <link rel="stylesheet" href="./assets/css/admin.css">
    <script src="./assets/js/struk.js" defer></script>
</head>
<body class="halaman-qr-meja">
    <main>
        <div class="aksi-qr-meja">
            <a href="?r=admin/meja">Kembali ke Meja &amp; QR</a>
            <button id="cetak-qr-meja" type="button">Cetak QR</button>
            <a href="<?= htmlspecialchars($urlQr, ENT_QUOTES, 'UTF-8') ?>">Buka tautan pelanggan</a>
        </div>
        <article class="kartu-qr-meja">
            <p><?= htmlspecialchars($config['app_name'], ENT_QUOTES, 'UTF-8') ?></p>
            <h1>Meja <?= $nomorQr ?></h1>
            <img src="data:image/svg+xml;base64,<?= base64_encode($svgQr) ?>"
                alt="Kode QR untuk memesan dari Meja <?= $nomorQr ?>" width="240" height="240">
            <p>Pindai QR untuk membuka menu dan memesan.</p>
        </article>
    </main>
</body>
</html>

<?php

function buatUrlMeja(string $alamatPublik, int $nomorMeja): string
{
    if ($nomorMeja < 1 || $nomorMeja > 65535) {
        throw new InvalidArgumentException('Nomor meja di luar rentang yang valid.');
    }

    $alamatPublik = trim($alamatPublik);
    $bagianAlamat = parse_url($alamatPublik);

    if (
        filter_var($alamatPublik, FILTER_VALIDATE_URL) === false
        || !in_array($bagianAlamat['scheme'] ?? '', ['http', 'https'], true)
        || isset($bagianAlamat['query'])
        || isset($bagianAlamat['fragment'])
        || isset($bagianAlamat['user'])
    ) {
        throw new InvalidArgumentException('Alamat publik harus berupa URL HTTP atau HTTPS tanpa parameter, fragmen, atau kredensial.');
    }

    $parameter = http_build_query([
        'source' => 'qr-code-table',
        'table' => $nomorMeja,
    ], '', '&', PHP_QUERY_RFC3986);

    return rtrim($alamatPublik, '/') . '/?' . $parameter;
}

function buatQrMeja(string $url): string
{
    $opsi = new QROptions([
        'outputType' => QROutputInterface::MARKUP_SVG,
        'outputBase64' => false,
    ]);

    return (new QRCode($opsi))->render($url);
}
