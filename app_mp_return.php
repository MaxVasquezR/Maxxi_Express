<?php

declare(strict_types=1);

require_once __DIR__ . '/inc/init.php';
mx_require_roles(['Cliente']);
mx_require_cliente_perfil($conexion);
require_once __DIR__ . '/inc/app_order.php';
require_once __DIR__ . '/inc/mercadopago.php';

$ref = trim((string) ($_GET['ref'] ?? ''));
$token = mx_mp_access_token();
$error = '';
$ok = false;
$ventaId = 0;
$totalOk = 0.0;
$etaMin = 0;
$qrRef = '';
$appDireccionExito = '';

if ($ref === '' || strlen($ref) !== 32 || !ctype_xdigit($ref)) {
    $error = 'Sesión de pago no válida.';
} elseif ($token === null) {
    $error = 'Pasarela no configurada.';
} else {
    $paymentId = trim((string) ($_GET['payment_id'] ?? $_GET['collection_id'] ?? ''));
    if ($paymentId === '') {
        $error = 'Pago no recibido.';
    } else {
        $pay = mx_mp_get_payment($token, $paymentId);
        $ext = is_array($pay) ? (string) ($pay['external_reference'] ?? '') : '';
        $st = is_array($pay) ? (string) ($pay['status'] ?? '') : '';
        if ($ext !== $ref || $st !== 'approved') {
            $error = 'Pago no confirmado.';
        } else {
            $escRef = mysqli_real_escape_string($conexion, $ref);
            $q = mysqli_query($conexion, "SELECT usuario, payload_json FROM mx_checkout_pending WHERE id = '{$escRef}' LIMIT 1");
            $row = $q ? mysqli_fetch_assoc($q) : null;
            if (!$row || ($row['usuario'] ?? '') !== mx_user()) {
                $error = 'Pedido no encontrado.';
            } else {
                $payload = json_decode((string) $row['payload_json'], true);
                $localId = (int) ($payload['local_id'] ?? 1);
                $ubic = (string) ($payload['cliente_ubicacion'] ?? '');
                $cref = (string) ($payload['cliente_ref'] ?? mx_user());
                $lines = is_array($payload['lines'] ?? null) ? $payload['lines'] : [];
                if ($lines === []) {
                    $error = 'Carrito vacío.';
                } else {
                    $res = mx_app_crear_venta($conexion, mx_user(), $localId, $ubic, $cref, 'mercadopago', $lines, 'app');
                    if ($res['ok']) {
                        $ok = true;
                        $ventaId = (int) $res['venta_id'];
                        $totalOk = (float) $res['total'];
                        $etaMin = (int) ($res['eta'] ?? 0);
                        $qrRef = (string) ($res['qr_ref'] ?? '');
                        $appDireccionExito = $ubic;
                        mysqli_query($conexion, "DELETE FROM mx_checkout_pending WHERE id = '{$escRef}'");
                        unset($_SESSION['mx_cliente_direccion_comprobante'], $_SESSION['mx_cliente_geo_lat'], $_SESSION['mx_cliente_geo_lng']);
                    } else {
                        $error = (string) ($res['error'] ?? 'Error al registrar.');
                    }
                }
            }
        }
    }
}

$pageTitle = 'Pago';
$navActive = 'app';
$mxClienteLayout = true;
require __DIR__ . '/inc/header.php';
?>

<?php if ($ok): ?>
    <div class="card pos-receipt app-order-locked" style="margin-bottom:1rem;border-color:rgba(0,231,184,0.35);">
        <strong>Pedido registrado</strong>
        <p class="muted" style="margin:0.35rem 0 0;">
            #<?php echo $ventaId; ?> · <?php echo htmlspecialchars(mx_format_soles($totalOk), ENT_QUOTES, 'UTF-8'); ?>
            · ETA <?php echo (int) $etaMin; ?> min
        </p>
        <?php if ($appDireccionExito !== ''): ?>
            <p style="margin:0.65rem 0 0;"><span class="muted">Entrega</span><br><strong><?php echo htmlspecialchars($appDireccionExito, ENT_QUOTES, 'UTF-8'); ?></strong></p>
        <?php endif; ?>
        <div class="receipt-follow-actions receipt-follow-actions--app" style="margin-top:1rem;">
            <a class="btn btn-primary" href="<?php echo htmlspecialchars(mx_asset('app.php'), ENT_QUOTES, 'UTF-8'); ?>">Otro pedido</a>
            <a class="btn btn-secondary" href="<?php echo htmlspecialchars(mx_asset('mis_pedidos.php'), ENT_QUOTES, 'UTF-8'); ?>">Historial</a>
        </div>
    </div>
<?php else: ?>
    <div class="card" style="border-color:rgba(196,30,74,0.45);">
        <strong>Pago</strong>
        <p class="muted" style="margin:0.35rem 0 0;"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
        <p style="margin-top:0.75rem;"><a class="btn btn-secondary" href="<?php echo htmlspecialchars(mx_asset('app.php'), ENT_QUOTES, 'UTF-8'); ?>">Volver</a></p>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/inc/footer.php'; ?>
