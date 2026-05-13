<?php

declare(strict_types=1);

require_once __DIR__ . '/inc/init.php';
mx_require_roles(['Cliente']);
mx_require_cliente_perfil($conexion);

$pageTitle = 'Historial';
$navActive = 'historial';
$mxClienteLayout = true;

$u = mx_user();
$stmt = mysqli_prepare(
    $conexion,
    "SELECT v.id, v.created_at, v.total, v.local_id, v.estado_pedido, v.cliente_ubicacion,
            COALESCE(l.nombre, '') AS local_nombre
     FROM ventas v
     LEFT JOIN locales l ON l.id = v.local_id
     WHERE v.usuario = ? AND v.canal = 'app' ORDER BY v.id DESC LIMIT 50"
);
mysqli_stmt_bind_param($stmt, 's', $u);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$rows = [];
if ($res) {
    while ($r = mysqli_fetch_assoc($res)) {
        $rows[] = $r;
    }
}
mysqli_stmt_close($stmt);

require __DIR__ . '/inc/header.php';
?>

<div class="page-head" style="margin-bottom:1rem;">
    <h2 style="margin:0;">Historial de pedidos</h2>
    <span class="muted"><?php echo htmlspecialchars($u, ENT_QUOTES, 'UTF-8'); ?></span>
</div>

<?php if ($rows === []): ?>
    <p class="muted">Sin pedidos registrados.</p>
<?php else: ?>
    <div class="tabla-wrap">
        <table class="tabla">
            <thead>
                <tr><th>#</th><th>Fecha</th><th>Total</th><th>Sede</th><th>Estado</th><th>Entrega</th></tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?php echo (int) $r['id']; ?></td>
                    <td><?php echo htmlspecialchars((string) $r['created_at'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars(mx_format_soles((float) $r['total']), ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string) ($r['local_nombre'] !== '' ? $r['local_nombre'] : ('#' . (int) $r['local_id'])), ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><span class="badge"><?php echo htmlspecialchars((string) $r['estado_pedido'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                    <td style="max-width:220px;font-size:0.85rem;"><?php echo htmlspecialchars((string) $r['cliente_ubicacion'], ENT_QUOTES, 'UTF-8'); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/inc/footer.php'; ?>
