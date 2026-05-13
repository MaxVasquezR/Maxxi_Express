<?php

declare(strict_types=1);

require_once __DIR__ . '/inc/init.php';
mx_require_roles(['Administrador']);

$pageTitle = 'Panel en vivo';
$navActive = 'dashboard';
$localId = mx_local_id();
$localLabel = mx_local_label($conexion);
$vistaCadena = mx_admin_vista_cadena();
$localSql = mx_admin_local_sql();

$localesKpi = [];
$locRes = mysqli_query(
    $conexion,
    "SELECT l.id, l.nombre,
            COALESCE(SUM(CASE WHEN DATE(v.created_at)=CURDATE() THEN v.total ELSE 0 END),0) AS hoy,
            COALESCE(SUM(CASE WHEN DATE(v.created_at)=CURDATE() THEN 1 ELSE 0 END),0) AS tickets
     FROM locales l
     LEFT JOIN ventas v ON v.local_id = l.id
     GROUP BY l.id, l.nombre
     ORDER BY l.id ASC"
);
if ($locRes) {
    while ($row = mysqli_fetch_assoc($locRes)) {
        $localesKpi[] = $row;
    }
}

$today = mysqli_fetch_assoc(mysqli_query(
    $conexion,
    "SELECT COALESCE(SUM(total),0) AS total, COUNT(*) AS n FROM ventas WHERE DATE(created_at) = CURDATE(){$localSql}"
)) ?: ['total' => 0, 'n' => 0];

$yesterday = mysqli_fetch_assoc(mysqli_query(
    $conexion,
    "SELECT COALESCE(SUM(total),0) AS total FROM ventas WHERE DATE(created_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY){$localSql}"
)) ?: ['total' => 0];

$week = mysqli_fetch_assoc(mysqli_query(
    $conexion,
    "SELECT COALESCE(SUM(total),0) AS total, COUNT(*) AS n FROM ventas WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY){$localSql}"
)) ?: ['total' => 0, 'n' => 0];

$delivery = mysqli_fetch_assoc(mysqli_query(
    $conexion,
    "SELECT COUNT(*) AS n FROM ventas WHERE canal IN ('delivery','app') AND created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY){$localSql}"
)) ?: ['n' => 0];

$totalWeekCount = (int) ($week['n'] ?? 0);
$deliveryN = (int) ($delivery['n'] ?? 0);
$deliveryPct = $totalWeekCount > 0 ? round(100 * $deliveryN / $totalWeekCount) : 0;

$stockLow = mysqli_fetch_assoc(mysqli_query(
    $conexion,
    'SELECT COUNT(*) AS n FROM stock_local WHERE stock < 25' . ($vistaCadena ? '' : " AND local_id = {$localId}")
)) ?: ['n' => 0];

$labels = [];
$values = [];
$q = mysqli_query(
    $conexion,
    "SELECT DATE(created_at) AS d, COALESCE(SUM(total),0) AS t FROM ventas
     WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY){$localSql} GROUP BY DATE(created_at) ORDER BY d ASC"
);
if ($q) {
    while ($row = mysqli_fetch_assoc($q)) {
        $labels[] = $row['d'];
        $values[] = (float) $row['t'];
    }
}
if (count($labels) === 0) {
    for ($i = 6; $i >= 0; $i--) {
        $labels[] = date('Y-m-d', strtotime("-{$i} day"));
        $values[] = 0.0;
    }
}

$insights = [];
$todayTotal = (float) ($today['total'] ?? 0);
$yTotal = (float) ($yesterday['total'] ?? 0);
if ($todayTotal >= $yTotal * 1.08 && $yTotal > 0) {
    $insights[] = ['ai' => true, 't' => 'Momentum', 'h' => 'Ritmo por encima del día previo', 'b' => 'Hoy supera ayer en ticket acumulado: buen momento para empujar combos delivery y licor premium antes del cierre.'];
} elseif ($todayTotal < $yTotal * 0.85 && $yTotal > 0) {
    $insights[] = ['ai' => true, 't' => 'Alerta suave', 'h' => 'Ticket debajo del patrón reciente', 'b' => 'Activa promos flash en bebidas y refuerza visibilidad de licores estrella en mostrador.'];
} else {
    $insights[] = ['ai' => true, 't' => 'Estabilidad', 'h' => 'Venta en línea con la tendencia', 'b' => 'Mantén surtido de hielo y mixers; el delivery suele picar en esta franja.'];
}

if ($deliveryPct >= 40) {
    $insights[] = ['ai' => true, 't' => 'Canal digital', 'h' => 'Delivery/App con peso relevante', 'b' => 'Prioriza empaquetado rápido y SKUs “listos para rider”; reduce fricción en picos.'];
} else {
    $insights[] = ['ai' => true, 't' => 'Oportunidad', 'h' => 'Espacio para crecer en digital', 'b' => 'Prueba bundles licor + snack con envío express en horarios nocturnos.'];
}

if ((int) ($stockLow['n'] ?? 0) > 0) {
    $insights[] = ['ai' => true, 't' => 'Inventario', 'h' => (int) $stockLow['n'] . ' SKU con stock bajo', 'b' => 'Reabastece licores de alta rotación para evitar quiebres en fin de semana.'];
}

require __DIR__ . '/inc/header.php';
?>

<?php if ($vistaCadena): ?>
    <p class="muted" style="margin:0 0 0.75rem;">Vista cadena · comparativa de las tres sedes (SMP, Comas, Carabayllo).</p>
    <div class="grid-kpi locale-grid">
        <?php foreach ($localesKpi as $lk): ?>
            <div class="kpi-card">
                <div class="kpi-label"><?php echo htmlspecialchars((string) $lk['nombre'], ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="kpi-value"><?php echo htmlspecialchars(mx_format_soles((float) $lk['hoy']), ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="kpi-hint"><?php echo (int) $lk['tickets']; ?> tickets hoy</div>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <p class="muted" style="margin:0 0 0.75rem;">Vista <strong><?php echo htmlspecialchars($localLabel, ENT_QUOTES, 'UTF-8'); ?></strong> · indicadores solo de esta sede. Usa el selector arriba para ver <strong>toda la cadena</strong>.</p>
<?php endif; ?>

<div class="grid-kpi">
    <div class="kpi-card">
        <div class="kpi-label">Venta hoy</div>
        <div class="kpi-value"><?php echo htmlspecialchars(mx_format_soles($todayTotal), ENT_QUOTES, 'UTF-8'); ?></div>
        <div class="kpi-hint"><?php echo (int) ($today['n'] ?? 0); ?> tickets · <?php echo $vistaCadena ? 'Toda la cadena' : htmlspecialchars($localLabel, ENT_QUOTES, 'UTF-8'); ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Últimos 7 días</div>
        <div class="kpi-value"><?php echo htmlspecialchars(mx_format_soles((float) ($week['total'] ?? 0)), ENT_QUOTES, 'UTF-8'); ?></div>
        <div class="kpi-hint"><?php echo $totalWeekCount; ?> operaciones registradas</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Delivery (7d)</div>
        <div class="kpi-value"><?php echo (int) $deliveryPct; ?>%</div>
        <div class="kpi-hint">Delivery + app sobre total de tickets</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Stock crítico</div>
        <div class="kpi-value"><?php echo (int) ($stockLow['n'] ?? 0); ?></div>
        <div class="kpi-hint">Productos bajo umbral rápido (&lt;25 u.)</div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <h3>Venta diaria (últimos 7 días)</h3>
        <div class="chart-wrap">
            <canvas id="chartVentas" aria-label="Gráfico de ventas"></canvas>
        </div>
    </div>
    <div class="card">
        <h3>Señales del turno</h3>
        <div class="insight-list">
            <?php foreach ($insights as $i): ?>
                <div class="insight<?php echo !empty($i['ai']) ? ' ai' : ''; ?>">
                    <div class="tag"><?php echo htmlspecialchars($i['t'], ENT_QUOTES, 'UTF-8'); ?></div>
                    <strong><?php echo htmlspecialchars($i['h'], ENT_QUOTES, 'UTF-8'); ?></strong>
                    <p><?php echo htmlspecialchars($i['b'], ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            <?php endforeach; ?>
            <p class="muted" style="margin-top:0.5rem;">Señales según las ventas y el stock<?php echo $vistaCadena ? ' de la cadena' : ' de esta sede'; ?>.</p>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function(){
  var ctx = document.getElementById('chartVentas');
  if (!ctx) return;
  var labels = <?php echo json_encode($labels, JSON_UNESCAPED_UNICODE); ?>;
  var values = <?php echo json_encode($values); ?>;
  new Chart(ctx, {
    type: 'line',
    data: {
      labels: labels,
      datasets: [{
        label: 'Total (S/)',
        data: values,
        borderColor: '#00d4aa',
        backgroundColor: 'rgba(0,212,170,0.12)',
        fill: true,
        tension: 0.35,
        pointRadius: 4,
        pointBackgroundColor: '#c41e4a'
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { labels: { color: '#8b9cb8' } } },
      scales: {
        x: { ticks: { color: '#8b9cb8' }, grid: { color: 'rgba(255,255,255,0.06)' } },
        y: { ticks: { color: '#8b9cb8' }, grid: { color: 'rgba(255,255,255,0.06)' } }
      }
    }
  });
})();
</script>

<?php require __DIR__ . '/inc/footer.php'; ?>
