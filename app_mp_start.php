<?php

declare(strict_types=1);

require_once __DIR__ . '/inc/init.php';
mx_require_roles(['Cliente']);
require_once __DIR__ . '/inc/app_order.php';
require_once __DIR__ . '/inc/mercadopago.php';

$token = mx_mp_access_token();
if ($token === null) {
    header('Location: ' . mx_asset('app.php') . '?mp=0');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['mp_checkout'])) {
    header('Location: ' . mx_asset('app.php'));
    exit;
}

$opDelivery = mx_operacion_validar_delivery();
if (!$opDelivery['ok']) {
    header('Location: ' . mx_asset('app.php') . '?err=' . rawurlencode((string) ($opDelivery['error'] ?? 'Delivery cerrado.')));
    exit;
}

$rawLat = trim((string) ($_POST['delivery_lat'] ?? ''));
$rawLng = trim((string) ($_POST['delivery_lng'] ?? ''));
$lat = $rawLat === '' ? null : (float) $rawLat;
$lng = $rawLng === '' ? null : (float) $rawLng;
if ($lat === null && $lng === null && isset($_SESSION['mx_cliente_geo_lat'], $_SESSION['mx_cliente_geo_lng'])) {
    $lat = (float) $_SESSION['mx_cliente_geo_lat'];
    $lng = (float) $_SESSION['mx_cliente_geo_lng'];
}
$clienteUbicacion = trim((string) ($_POST['cliente_ubicacion'] ?? ''));
$localId = mx_resolve_app_delivery_local_id($conexion, $lat, $lng, $clienteUbicacion);
$_SESSION['local_id'] = $localId;

$cart = json_decode((string) ($_POST['cart_json'] ?? '[]'), true);
if (!is_array($cart) || $cart === [] || $clienteUbicacion === '') {
    header('Location: ' . mx_asset('app.php') . '?err=mpdatos');
    exit;
}

$val = mx_app_validar_carrito($conexion, $cart, $localId);
if (!$val['ok']) {
    header('Location: ' . mx_asset('app.php') . '?err=' . rawurlencode((string) ($val['error'] ?? 'carrito')));
    exit;
}

$lines = $val['lines'];
$total = (float) $val['total'];
$row = mx_cliente_fila($conexion, mx_user());
$email = trim((string) ($row['email'] ?? ''));

$items = [];
foreach ($lines as $ln) {
    $items[] = [
        'title' => $ln['name'],
        'quantity' => $ln['qty'],
        'unit_price' => $ln['price'],
    ];
}

$ref = bin2hex(random_bytes(16));
$base = mx_absolute_asset('app_mp_return.php');
$backOk = $base . '?ref=' . rawurlencode($ref);
$backFail = $backOk . '&st=failure';
$backPen = $backOk . '&st=pending';

$mp = mx_mp_create_preference($token, $ref, $items, $email, $backOk, $backFail, $backPen);
if (!$mp['ok']) {
    header('Location: ' . mx_asset('app.php') . '?err=' . rawurlencode((string) ($mp['error'] ?? 'mp')));
    exit;
}

$payload = [
    'local_id' => $localId,
    'cliente_ubicacion' => $clienteUbicacion,
    'cliente_ref' => mx_user(),
    'lines' => $lines,
    'total' => $total,
];
$json = json_encode($payload, JSON_UNESCAPED_UNICODE);
if ($json === false) {
    header('Location: ' . mx_asset('app.php') . '?err=json');
    exit;
}
$prefId = $mp['preference_id'];
$ins = mysqli_prepare(
    $conexion,
    'INSERT INTO mx_checkout_pending (id, usuario, payload_json, total, preference_id) VALUES (?,?,?,?,?)'
);
$user = mx_user();
$tot = (float) $total;
mysqli_stmt_bind_param($ins, 'sssds', $ref, $user, $json, $tot, $prefId);
mysqli_stmt_execute($ins);
mysqli_stmt_close($ins);

header('Location: ' . $mp['init_point']);
exit;
