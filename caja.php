<?php

declare(strict_types=1);

require_once __DIR__ . '/inc/init.php';
mx_require_roles(['Administrador', 'Cajero']);

$pageTitle = 'Caja';
$navActive = 'caja';
$localId = mx_local_id();
$localLabel = mx_local_label($conexion);

$today = mysqli_fetch_assoc(mysqli_query(
    $conexion,
    "SELECT COALESCE(SUM(total),0) AS total, COUNT(*) AS n FROM ventas WHERE DATE(created_at)=CURDATE() AND local_id = {$localId}"
)) ?: ['total' => 0, 'n' => 0];

$byCanal = [];
$q = mysqli_query(
    $conexion,
    "SELECT canal, COALESCE(SUM(total),0) AS t, COUNT(*) AS n FROM ventas WHERE DATE(created_at)=CURDATE() AND local_id = {$localId} GROUP BY canal"
);
$byPago = [];
$qp = mysqli_query(
    $conexion,
    "SELECT medio_pago, COALESCE(SUM(total),0) AS t, COUNT(*) AS n FROM ventas WHERE DATE(created_at)=CURDATE() AND local_id = {$localId} GROUP BY medio_pago"
);
if ($qp) {
    while ($r = mysqli_fetch_assoc($qp)) {
        $byPago[] = $r;
    }
}
if ($q) {
    while ($r = mysqli_fetch_assoc($q)) {
        $byCanal[] = $r;
    }
}

$avgTicket = ((int) ($today['n'] ?? 0)) > 0
    ? (float) $today['total'] / (int) $today['n']
    : 0.0;

$tiendaAbierta = mx_operacion_tienda_disponible();

require __DIR__ . '/inc/header.php';
?>

<?php if (!$tiendaAbierta): ?>
    <div class="login-alert" role="alert" style="margin-bottom:1rem;">
        <?php echo htmlspecialchars(mx_operacion_mensaje_cerrado('tienda'), ENT_QUOTES, 'UTF-8'); ?>
        <span class="muted" style="display:block;margin-top:0.35rem;font-size:0.85rem;">
            Horario tiendas <?php echo htmlspecialchars(mx_operacion_horario_tienda_texto(), ENT_QUOTES, 'UTF-8'); ?> · Miércoles sin atención.
            El POS en <a href="<?php echo htmlspecialchars(mx_asset('ventas.php'), ENT_QUOTES, 'UTF-8'); ?>">ventas</a> no registra cobros fuera de turno.
        </span>
    </div>
<?php else: ?>
    <p class="muted" style="margin:0 0 1rem;font-size:0.85rem;">
        Tiendas abiertas <?php echo htmlspecialchars(mx_operacion_horario_tienda_texto(), ENT_QUOTES, 'UTF-8'); ?> (Lima) · Delivery <?php echo htmlspecialchars(mx_operacion_horario_delivery_texto(), ENT_QUOTES, 'UTF-8'); ?>.
    </p>
<?php endif; ?>

<div class="grid-kpi">
    <div class="kpi-card">
        <div class="kpi-label">Cierre acumulado hoy</div>
        <div class="kpi-value"><?php echo htmlspecialchars(mx_format_soles((float) ($today['total'] ?? 0)), ENT_QUOTES, 'UTF-8'); ?></div>
        <div class="kpi-hint"><?php echo (int) ($today['n'] ?? 0); ?> tickets · <?php echo htmlspecialchars($localLabel, ENT_QUOTES, 'UTF-8'); ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Ticket promedio</div>
        <div class="kpi-value"><?php echo htmlspecialchars(mx_format_soles($avgTicket), ENT_QUOTES, 'UTF-8'); ?></div>
        <div class="kpi-hint">Promedio calculado sobre ventas del día</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Turno</div>
        <div class="kpi-value"><?php echo htmlspecialchars(mx_user(), ENT_QUOTES, 'UTF-8'); ?></div>
        <div class="kpi-hint">Rol: <?php echo htmlspecialchars(mx_rol(), ENT_QUOTES, 'UTF-8'); ?></div>
    </div>
</div>

<div class="card">
    <h3 style="margin-top:0;">Desglose por canal (hoy)</h3>
    <?php if (count($byCanal) === 0): ?>
        <p class="muted">Sin movimientos hoy aún. Registra ventas desde el POS.</p>
    <?php else: ?>
        <div class="tabla-wrap tabla-wrap--hint">
            <table class="tabla">
                <thead>
                    <tr><th>Canal</th><th>Tickets</th><th>Total</th></tr>
                </thead>
                <tbody>
                <?php foreach ($byCanal as $b): ?>
                    <tr>
                        <td><span class="badge"><?php echo htmlspecialchars($b['canal'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                        <td><?php echo (int) $b['n']; ?></td>
                        <td><?php echo htmlspecialchars(mx_format_soles((float) $b['t']), ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <h3 style="margin-top:1.25rem;">Medios de pago (hoy)</h3>
    <?php if (count($byPago) === 0): ?>
        <p class="muted">Sin cobros registrados hoy en esta sede.</p>
    <?php else: ?>
        <div class="tabla-wrap tabla-wrap--hint">
            <table class="tabla">
                <thead>
                    <tr><th>Medio</th><th>Tickets</th><th>Total</th></tr>
                </thead>
                <tbody>
                <?php foreach ($byPago as $p): ?>
                    <tr>
                        <td><span class="badge"><?php echo htmlspecialchars((string) $p['medio_pago'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                        <td><?php echo (int) $p['n']; ?></td>
                        <td><?php echo htmlspecialchars(mx_format_soles((float) $p['t']), ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <p class="muted" style="margin-top:1rem;margin-bottom:0;">Una caja por sede · mostrador, app delivery y QR en el mismo arqueo.</p>
</div>

<?php require __DIR__ . '/inc/footer.php'; ?>
