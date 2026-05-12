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

    if (isset($_GET['mx_local']) && in_array($_SESSION['rol'] ?? '', ['Administrador', 'Cliente'], true)) {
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
    $base = match ($canal) {
        'app' => 22,
        'delivery' => 28,
        default => 0,
    };
    if ($base === 0) {
        return 0;
    }

    $u = mb_strtolower($ubicacion, 'UTF-8');
    if ($u === '') {
        return $base + 8;
    }
    if (str_contains($u, 'comas')) {
        return $base + 4;
    }
    if (str_contains($u, 'carabayllo')) {
        return $base + 7;
    }
    if (str_contains($u, 'san martin') || str_contains($u, 'san martín')) {
        return $base + 2;
    }

    return $base + 6;
}

function mx_prod_icon(string $imagenKey): string
{
    return match ($imagenKey) {
        'whisky' => '🥃',
        'ron' => '🍾',
        'vodka' => '🍸',
        'cerveza' => '🍺',
        'hielo' => '🧊',
        'snack' => '🍿',
        'vino' => '🍷',
        'combo-viernes' => '⚡',
        'combo-noche' => '🌙',
        'combo-rider' => '🛵',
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
