<?php

declare(strict_types=1);

require_once __DIR__ . '/paths.php';
require_once __DIR__ . '/catalogo_art.php';

/** Ruta web relativa a imagen de catálogo (jpg) — solo si se sube foto real. */
function mx_catalog_image_rel_path(string $imagenKey): string
{
    $k = preg_replace('/[^a-z0-9_-]/i', '', $imagenKey);

    return 'img/catalogo/' . ($k !== '' ? $k : 'sku') . '.jpg';
}

function mx_catalog_image_fs(string $imagenKey): string
{
    return __DIR__ . '/../' . mx_catalog_image_rel_path($imagenKey);
}

/**
 * No usamos fotos genéricas remotas: ilustraciones SVG coherentes por defecto.
 * Solo devuelve URL si hay foto propia subida al servidor.
 */
function mx_catalog_image_url(string $imagenKey, ?string $imagenUrl = null): ?string
{
    $fs = mx_catalog_image_fs($imagenKey);
    if (is_file($fs) && filesize($fs) > 4000) {
        return mx_asset(mx_catalog_image_rel_path($imagenKey));
    }

    return null;
}
