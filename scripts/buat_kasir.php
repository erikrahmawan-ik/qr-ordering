<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

array_splice($argv, 1, 0, ['kasir']);
require __DIR__ . '/buat_staf.php';
