<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

/**
 * Descarga fotos de catálogo a img/catalogo/{imagen_key}.jpg
 * Uso: php scripts/download_catalog_images.php
 */

$root = dirname(__DIR__);
require_once $root . '/inc/catalogo_seed.php';

$dir = $root . '/img/catalogo';
if (!is_dir($dir)) {
    mkdir($dir, 0755, true);
}

$sources = mx_catalog_image_sources();
$ok = 0;
$fail = 0;

foreach ($sources as $key => $url) {
    $dest = $dir . '/' . $key . '.jpg';
    if (is_file($dest) && filesize($dest) > 8000) {
        echo "OK (cache) {$key}\n";
        $ok++;
        continue;
    }

    $ctx = stream_context_create([
        'http' => [
            'timeout' => 25,
            'header' => "User-Agent: MaxxiExpress-Catalog/1.0\r\n",
        ],
        'ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
        ],
    ]);

    $bin = @file_get_contents($url, false, $ctx);
    if ($bin === false || strlen($bin) < 2000) {
        echo "FAIL {$key}\n";
        $fail++;
        continue;
    }

    file_put_contents($dest, $bin);
    echo "OK {$key}\n";
    $ok++;
}

echo "\nDescargadas: {$ok} · Fallos: {$fail}\n";
