<?php

declare(strict_types=1);

require_once __DIR__ . '/locales.php';
require_once __DIR__ . '/operacion.php';

/**
 * Valida carrito contra precios y stock en servidor.
 *
 * @param array<int, array<string, mixed>> $cartRows filas del JSON cliente con id, qty
 * @return array{ok:bool, lines?: list<array{id:int, qty:int, price:float, name:string, sub:float}>, total?:float, error?:string}
 */
function mx_app_validar_carrito(mysqli $db, array $cartRows, int $localId): array
{
    $lines = [];
    $total = 0.0;
    foreach ($cartRows as $row) {
        $pid = (int) ($row['id'] ?? 0);
        $qty = max(1, (int) ($row['qty'] ?? 1));
        if ($pid <= 0) {
            continue;
        }
        $stmt = mysqli_prepare($db, 'SELECT nombre, precio FROM productos WHERE id = ? LIMIT 1');
        if (!$stmt) {
            return ['ok' => false, 'error' => 'Error de catálogo.'];
        }
        mysqli_stmt_bind_param($stmt, 'i', $pid);
        mysqli_stmt_execute($stmt);
        $pr = mysqli_stmt_get_result($stmt);
        $p = $pr ? mysqli_fetch_assoc($pr) : null;
        mysqli_stmt_close($stmt);
        if (!$p) {
            return ['ok' => false, 'error' => 'Producto no disponible.'];
        }
        $price = (float) $p['precio'];
        $name = (string) $p['nombre'];
        if (mx_stock_producto($db, $pid, $localId) < $qty) {
            return ['ok' => false, 'error' => 'Stock insuficiente: ' . $name];
        }
        $sub = round($qty * $price, 2);
        $total += $sub;
        $lines[] = ['id' => $pid, 'qty' => $qty, 'price' => $price, 'name' => $name, 'sub' => $sub];
    }
    if ($lines === []) {
        return ['ok' => false, 'error' => 'Carrito vacío.'];
    }

    return ['ok' => true, 'lines' => $lines, 'total' => round($total, 2)];
}

/**
 * @param list<array{id:int, qty:int, price:float, name:string, sub:float}> $lines
 * @return array{ok:bool, venta_id?:int, total?:float, error?:string, eta?:int, eta_texto?:string, eta_nota?:string, qr_ref?:string}
 */
function mx_app_crear_venta(
    mysqli $db,
    string $usuario,
    int $localId,
    string $clienteUbicacion,
    string $clienteRef,
    string $medioPago,
    array $lines,
    string $canal = 'app'
): array {
    $op = mx_operacion_validar_delivery();
    if (!$op['ok']) {
        return ['ok' => false, 'error' => (string) ($op['error'] ?? 'Delivery no disponible.')];
    }

    $itemCount = 0;
    foreach ($lines as $ln) {
        $itemCount += (int) $ln['qty'];
    }
    $eta = mx_eta_entrega_segura($canal === 'app' ? 'app' : 'delivery', $clienteUbicacion, $itemCount);
    if (!$eta['ok']) {
        return ['ok' => false, 'error' => (string) ($eta['error'] ?? 'No se pudo calcular entrega.')];
    }

    $etaMin = (int) $eta['minutos'];
    $etaLimiteSql = (string) ($eta['limite_sql'] ?? '');
    $etaTexto = (string) ($eta['texto'] ?? '');
    $etaNota = (string) ($eta['nota'] ?? '');

    $qrRef = str_starts_with($medioPago, 'qr_') ? mx_generar_ref_qr($medioPago) : ($medioPago === 'mercadopago' ? 'MP-' . strtoupper(bin2hex(random_bytes(4))) : '');
    $estadoPago = 'pagado';
    $estadoPedido = 'nuevo';
    $totalRounded = 0.0;
    foreach ($lines as $ln) {
        $totalRounded += (float) $ln['sub'];
    }
    $totalRounded = round($totalRounded, 2);

    mysqli_begin_transaction($db);
    $stmt = mysqli_prepare(
        $db,
        'INSERT INTO ventas (total, usuario, canal, local_id, medio_pago, qr_referencia, eta_minutos, eta_limite_at, cliente_ref, cliente_ubicacion, estado_pago, estado_pedido)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
    );
    if (!$stmt) {
        mysqli_rollback($db);

        return ['ok' => false, 'error' => 'No se registró la venta.'];
    }
    mysqli_stmt_bind_param(
        $stmt,
        'dssississsss',
        $totalRounded,
        $usuario,
        $canal,
        $localId,
        $medioPago,
        $qrRef,
        $etaMin,
        $etaLimiteSql,
        $clienteRef,
        $clienteUbicacion,
        $estadoPago,
        $estadoPedido
    );
    $okIns = mysqli_stmt_execute($stmt);
    $ventaId = $okIns ? (int) mysqli_insert_id($db) : 0;
    mysqli_stmt_close($stmt);
    if ($ventaId <= 0) {
        mysqli_rollback($db);

        return ['ok' => false, 'error' => 'No se registró la venta.'];
    }
    $fail = false;
    foreach ($lines as $ln) {
        $stmtLine = mysqli_prepare(
            $db,
            'INSERT INTO ventas_linea (venta_id, producto_id, nombre, cantidad, precio_unit, subtotal) VALUES (?,?,?,?,?,?)'
        );
        if (!$stmtLine) {
            $fail = true;
            break;
        }
        $pid = $ln['id'];
        $qty = $ln['qty'];
        $nm = $ln['name'];
        $pu = round($ln['price'], 2);
        $sb = round($ln['sub'], 2);
        mysqli_stmt_bind_param($stmtLine, 'iisidd', $ventaId, $pid, $nm, $qty, $pu, $sb);
        if (!mysqli_stmt_execute($stmtLine)) {
            $fail = true;
            mysqli_stmt_close($stmtLine);
            break;
        }
        mysqli_stmt_close($stmtLine);
        $stmtStock = mysqli_prepare(
            $db,
            'UPDATE stock_local SET stock = stock - ? WHERE local_id = ? AND producto_id = ? AND stock >= ?'
        );
        if (!$stmtStock) {
            $fail = true;
            break;
        }
        mysqli_stmt_bind_param($stmtStock, 'iiii', $qty, $localId, $pid, $qty);
        mysqli_stmt_execute($stmtStock);
        if (mysqli_stmt_affected_rows($stmtStock) < 1) {
            $fail = true;
            mysqli_stmt_close($stmtStock);
            break;
        }
        mysqli_stmt_close($stmtStock);
    }
    if ($fail) {
        mysqli_rollback($db);

        return ['ok' => false, 'error' => 'Inventario no actualizado.'];
    }
    mysqli_commit($db);

    return [
        'ok' => true,
        'venta_id' => $ventaId,
        'total' => $totalRounded,
        'eta' => $etaMin,
        'eta_texto' => $etaTexto,
        'eta_nota' => $etaNota,
        'qr_ref' => $qrRef,
    ];
}
