<?php

declare(strict_types=1);

require_once __DIR__ . '/paths.php';

/** Ruta web relativa a imagen de catálogo (jpg). */
function mx_catalog_image_rel_path(string $imagenKey): string
{
    $k = preg_replace('/[^a-z0-9_-]/i', '', $imagenKey);

    return 'img/catalogo/' . ($k !== '' ? $k : 'sku') . '.jpg';
}

function mx_catalog_image_fs(string $imagenKey): string
{
    return __DIR__ . '/../' . mx_catalog_image_rel_path($imagenKey);
}

/** URL pública si existe archivo en disco; si no, null (se usa placeholder CSS). */
function mx_catalog_image_url(string $imagenKey): ?string
{
    $fs = mx_catalog_image_fs($imagenKey);

    return is_file($fs) ? mx_asset(mx_catalog_image_rel_path($imagenKey)) : null;
}
