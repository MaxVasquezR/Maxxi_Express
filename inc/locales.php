<?php

declare(strict_types=1);

function mx_format_soles(float $amount): string
{
    return 'S/ ' . number_format($amount, 2);
}

function mx_locales(mysqli $db): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    $cache = [];
    $res = mysqli_query($db, 'SELECT id, codigo, nombre, distrito FROM locales ORDER BY id ASC');
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $cache[] = $row;
        }
    }

    return $cache;
}

function mx_local_init(mysqli $db): void
{
    if (isset($_GET['mx_vista']) && ($_SESSION['rol'] ?? '') === 'Administrador') {
        $_SESSION['mx_vista'] = $_GET['mx_vista'] === 'cadena' ? 'cadena' : 'sede';
    }

    if (($_SESSION['rol'] ?? '') === 'Cajero' && isset($_SESSION['user_local_id']) && (int) $_SESSION['user_local_id'] > 0) {
        $_SESSION['local_id'] = (int) $_SESSION['user_local_id'];

        return;
    }

    $rolSesion = (string) ($_SESSION['rol'] ?? '');
    if (($rolSesion === '' || $rolSesion === 'Cliente') && isset($_GET['geo_lat'], $_GET['geo_lng'])) {
        $la = (float) $_GET['geo_lat'];
        $lo = (float) $_GET['geo_lng'];
        if ($la >= -90.0 && $la <= 90.0 && $lo >= -180.0 && $lo <= 180.0 && (abs($la) > 1e-7 || abs($lo) > 1e-7)) {
            $_SESSION['local_id'] = mx_nearest_local_id_from_coords($db, $la, $lo);
            $_SESSION['mx_cliente_geo_lat'] = $la;
            $_SESSION['mx_cliente_geo_lng'] = $lo;
            $rev = mx_reverse_geocode_latlng($la, $lo);
            if ($rev !== null && $rev !== '') {
                $_SESSION['mx_cliente_direccion_comprobante'] = $rev;
            }
        }
    }

    if (isset($_GET['mx_local']) && ($_SESSION['rol'] ?? '') === 'Administrador') {
        $id = (int) $_GET['mx_local'];
        foreach (mx_locales($db) as $loc) {
            if ((int) $loc['id'] === $id) {
                $_SESSION['local_id'] = $id;
                break;
            }
        }
    }

    if (!isset($_SESSION['local_id'])) {
        $locales = mx_locales($db);
        $_SESSION['local_id'] = $locales !== [] ? (int) $locales[0]['id'] : 1;
    }
}

function mx_admin_vista_cadena(): bool
{
    return ($_SESSION['rol'] ?? '') === 'Administrador' && ($_SESSION['mx_vista'] ?? 'sede') === 'cadena';
}

function mx_admin_local_sql(string $column = 'local_id'): string
{
    if (mx_admin_vista_cadena()) {
        return '';
    }

    return ' AND ' . $column . ' = ' . mx_local_id();
}

function mx_local_id(): int
{
    return (int) ($_SESSION['local_id'] ?? 1);
}

function mx_local_row(mysqli $db): ?array
{
    $id = mx_local_id();
    foreach (mx_locales($db) as $loc) {
        if ((int) $loc['id'] === $id) {
            return $loc;
        }
    }

    return null;
}

function mx_local_label(mysqli $db): string
{
    $loc = mx_local_row($db);

    return $loc ? (string) $loc['nombre'] : 'Local';
}

/** Centro aproximado por código de sede (Lima norte) para asignar delivery a la sede más cercana. */
function mx_local_geo_by_codigo(): array
{
    return [
        'SMP' => ['lat' => -11.9980, 'lng' => -77.0580],
        'COM' => ['lat' => -11.9465, 'lng' => -77.0485],
        'CAR' => ['lat' => -11.8670, 'lng' => -77.0280],
    ];
}

function mx_haversine_km(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $earth = 6371.0;
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

    return $earth * $c;
}

function mx_fallback_first_local_id(mysqli $db): int
{
    $locales = mx_locales($db);

    return $locales !== [] ? (int) $locales[0]['id'] : 1;
}

function mx_nearest_local_id_from_coords(mysqli $db, float $lat, float $lng): int
{
    if ($lat < -90.0 || $lat > 90.0 || $lng < -180.0 || $lng > 180.0) {
        return mx_fallback_first_local_id($db);
    }

    $geoMap = mx_local_geo_by_codigo();
    $bestId = 0;
    $bestKm = PHP_FLOAT_MAX;
    foreach (mx_locales($db) as $loc) {
        $code = (string) ($loc['codigo'] ?? '');
        if (!isset($geoMap[$code])) {
            continue;
        }
        $g = $geoMap[$code];
        $km = mx_haversine_km($lat, $lng, $g['lat'], $g['lng']);
        if ($km < $bestKm) {
            $bestKm = $km;
            $bestId = (int) $loc['id'];
        }
    }

    return $bestId > 0 ? $bestId : mx_fallback_first_local_id($db);
}

/** Geocodificación liviana (Nominatim). Requiere salida a internet en el servidor. */
function mx_geocode_first_latlng(string $query): ?array
{
    $query = trim($query);
    if ($query === '' || mb_strlen($query, 'UTF-8') < 5) {
        return null;
    }

    $url = 'https://nominatim.openstreetmap.org/search?format=json&limit=1&countrycodes=pe&q=' . rawurlencode($query . ', Peru');
    $opts = [
        'http' => [
            'header' => "User-Agent: MaxxiExpress/1.0 (delivery demo)\r\nAccept: application/json\r\n",
            'timeout' => 4,
        ],
    ];
    $raw = @file_get_contents($url, false, stream_context_create($opts));
    if ($raw === false || $raw === '') {
        return null;
    }

    $data = json_decode($raw, true);
    if (!is_array($data) || $data === []) {
        return null;
    }

    $hit = $data[0];
    if (!isset($hit['lat'], $hit['lon'])) {
        return null;
    }

    return ['lat' => (float) $hit['lat'], 'lng' => (float) $hit['lon']];
}

/** Dirección legible a partir de coordenadas (Nominatim reverse). Requiere internet en el servidor. */
function mx_reverse_geocode_latlng(float $lat, float $lng): ?string
{
    if ($lat < -90.0 || $lat > 90.0 || $lng < -180.0 || $lng > 180.0) {
        return null;
    }

    $url = 'https://nominatim.openstreetmap.org/reverse?format=json&lat=' . rawurlencode((string) $lat) . '&lon=' . rawurlencode((string) $lng);
    $opts = [
        'http' => [
            'header' => "User-Agent: MaxxiExpress/1.0 (delivery demo)\r\nAccept: application/json\r\n",
            'timeout' => 4,
        ],
    ];
    $raw = @file_get_contents($url, false, stream_context_create($opts));
    if ($raw === false || $raw === '') {
        return null;
    }

    $data = json_decode($raw, true);
    if (!is_array($data)) {
        return null;
    }

    $line = (string) ($data['display_name'] ?? '');
    if ($line === '') {
        $addr = $data['address'] ?? null;
        if (is_array($addr)) {
            $parts = array_filter([
                $addr['road'] ?? '',
                $addr['suburb'] ?? $addr['neighbourhood'] ?? '',
                $addr['city'] ?? $addr['town'] ?? $addr['village'] ?? '',
                $addr['state'] ?? '',
            ], static fn ($p) => $p !== '');
            $line = implode(', ', $parts);
        }
    }

    $line = trim($line);
    if ($line === '') {
        return null;
    }

    if (mb_strlen($line, 'UTF-8') > 220) {
        $line = mb_substr($line, 0, 217, 'UTF-8') . '…';
    }

    return $line;
}

function mx_nearest_local_id_from_keywords(mysqli $db, string $text): ?int
{
    $t = mb_strtolower($text, 'UTF-8');
    if ($t === '') {
        return null;
    }

    $hints = [
        'carabayllo' => 'CAR',
        'comas' => 'COM',
        'san martín' => 'SMP',
        'san martin' => 'SMP',
        's.m.p' => 'SMP',
        'porres' => 'SMP',
    ];
    foreach ($hints as $needle => $codigo) {
        if (!str_contains($t, $needle)) {
            continue;
        }
        foreach (mx_locales($db) as $loc) {
            if (($loc['codigo'] ?? '') === $codigo) {
                return (int) $loc['id'];
            }
        }
    }

    return null;
}

/**
 * Sede que atiende el pedido: palabras clave de distrito; si no, geocódigo del texto;
 * si no, GPS guardado; por último sede por defecto.
 */
function mx_resolve_app_delivery_local_id(mysqli $db, ?float $lat, ?float $lng, string $ubicacionText): int
{
    $kw = mx_nearest_local_id_from_keywords($db, $ubicacionText);
    if ($kw !== null) {
        return $kw;
    }

    $fromAddr = mx_geocode_first_latlng($ubicacionText);
    if ($fromAddr !== null) {
        return mx_nearest_local_id_from_coords($db, $fromAddr['lat'], $fromAddr['lng']);
    }

    $hasCoords = $lat !== null && $lng !== null
        && $lat >= -90.0 && $lat <= 90.0 && $lng >= -180.0 && $lng <= 180.0
        && (abs($lat) > 1e-7 || abs($lng) > 1e-7);

    if ($hasCoords) {
        return mx_nearest_local_id_from_coords($db, $lat, $lng);
    }

    return mx_fallback_first_local_id($db);
}

function mx_stock_producto(mysqli $db, int $productoId, ?int $localId = null): int
{
    $localId = $localId ?? mx_local_id();
    $stmt = mysqli_prepare($db, 'SELECT stock FROM stock_local WHERE local_id = ? AND producto_id = ? LIMIT 1');
    if (!$stmt) {
        return 0;
    }
    mysqli_stmt_bind_param($stmt, 'ii', $localId, $productoId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $stock);
    $value = 0;
    if (mysqli_stmt_fetch($stmt)) {
        $value = (int) $stock;
    }
    mysqli_stmt_close($stmt);

    return $value;
}

function mx_eta_minutos(string $canal, string $ubicacion): int
{
    $eta = mx_eta_entrega_segura($canal, $ubicacion, 0);

    return (int) ($eta['minutos'] ?? 0);
}

/**
 * ETA conservador (techo): puede llegar antes, nunca después del límite mostrado.
 *
 * @param list<array{qty?: int}>|null $cartLines
 * @return array{
 *   ok: bool,
 *   minutos?: int,
 *   limite?: DateTimeImmutable,
 *   limite_sql?: string,
 *   texto?: string,
 *   nota?: string,
 *   error?: string
 * }
 */
function mx_eta_entrega_segura(string $canal, string $ubicacion, int $itemCount = 0, ?array $cartLines = null): array
{
    require_once __DIR__ . '/operacion.php';

    $now = mx_operacion_now();
    if (!mx_operacion_delivery_disponible($now)) {
        return ['ok' => false, 'error' => mx_operacion_mensaje_cerrado('delivery')];
    }

    if ($cartLines !== null) {
        $itemCount = 0;
        foreach ($cartLines as $row) {
            $itemCount += max(1, (int) ($row['qty'] ?? 1));
        }
    }

    $base = match ($canal) {
        'app' => 32,
        'delivery' => 35,
        default => 0,
    };
    if ($base === 0) {
        return ['ok' => true, 'minutos' => 0, 'texto' => '', 'nota' => ''];
    }

    $u = mb_strtolower($ubicacion, 'UTF-8');
    $minutos = $base;
    if ($u === '') {
        $minutos += 10;
    } elseif (str_contains($u, 'comas')) {
        $minutos += 6;
    } elseif (str_contains($u, 'carabayllo')) {
        $minutos += 9;
    } elseif (str_contains($u, 'san martin') || str_contains($u, 'san martín')) {
        $minutos += 4;
    } else {
        $minutos += 8;
    }

    $minutos += (int) (floor(max(0, $itemCount - 1) / 3) * 2);

    $hora = (int) $now->format('G');
    if ($hora >= 20) {
        $minutos += 8;
    } elseif ($hora >= 18) {
        $minutos += 4;
    }

    $cierre = $now->setTime(MX_DELIVERY_HORA_FIN, 0, 0);
    $limite = $now->modify('+' . $minutos . ' minutes');
    if ($limite > $cierre) {
        $diff = (int) floor(($cierre->getTimestamp() - $now->getTimestamp()) / 60);
        if ($diff < 25) {
            return [
                'ok' => false,
                'error' => 'Pedido muy tarde para hoy. Intenta antes de las ' . sprintf('%02d:00', MX_DELIVERY_HORA_FIN) . ' o en el próximo horario de delivery.',
            ];
        }
        $limite = $cierre;
        $minutos = $diff;
    }

    $limiteFmt = $limite->format('H:i');
    $texto = 'Entrega antes de ' . $limiteFmt . ' (máx. ' . $minutos . ' min)';
    $nota = 'Puede llegar antes; este es el tiempo máximo comprometido.';

    return [
        'ok' => true,
        'minutos' => $minutos,
        'limite' => $limite,
        'limite_sql' => $limite->format('Y-m-d H:i:s'),
        'texto' => $texto,
        'nota' => $nota,
    ];
}

function mx_prod_icon(string $imagenKey): string
{
    if (str_contains($imagenKey, 'cerveza') || str_contains($imagenKey, 'cusquena') || str_contains($imagenKey, 'pilsen') || str_contains($imagenKey, 'cristal') || str_contains($imagenKey, 'corona') || str_contains($imagenKey, 'heineken') || str_contains($imagenKey, 'sixpack') || str_contains($imagenKey, 'balde')) {
        return '🍺';
    }
    if (str_contains($imagenKey, 'vape')) {
        return '💨';
    }
    if (str_contains($imagenKey, 'marlboro') || str_contains($imagenKey, 'lucky') || str_contains($imagenKey, 'pall')) {
        return '🚬';
    }
    if (str_contains($imagenKey, 'red-bull') || str_contains($imagenKey, 'monster') || str_contains($imagenKey, 'speed')) {
        return '⚡';
    }
    if (str_contains($imagenKey, 'combo')) {
        return '🐆';
    }

    return match ($imagenKey) {
        'whisky', 'whisky-jw-red', 'whisky-old-parr' => '🥃',
        'ron', 'ron-cartavio', 'ron-flor-cana' => '🍾',
        'vodka', 'vodka-absolut' => '🍸',
        'pisco-queirolo', 'pisco-porton' => '🥂',
        'fernet', 'jagermeister', 'gin-tanqueray', 'tequila-cuervo' => '🍶',
        'vino', 'vino-casillero' => '🍷',
        'hielo', 'ginger-ale', 'agua-san-luis' => '🧊',
        'lays', 'doritos', 'mani', 'toblerone', 'snack' => '🍿',
        default => '📦',
    };
}

function mx_generar_ref_qr(string $medio): string
{
    $prefix = match ($medio) {
        'qr_yape' => 'YAPE',
        'qr_plin' => 'PLIN',
        default => 'QR',
    };

    return $prefix . '-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
}
