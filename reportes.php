<?php

declare(strict_types=1);

require_once __DIR__ . '/inc/init.php';
mx_require_roles(['Administrador']);

$pageTitle = 'Resumen del día';
$navActive = 'reportes';

$localSql = mx_admin_local_sql();

$labels = [];
$vals = [];
$q = mysqli_query(
    $conexion,
    "SELECT canal, COALESCE(SUM(total),0) AS t FROM ventas WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY){$localSql} GROUP BY canal"
);
if ($q) {
    while ($r = mysqli_fetch_assoc($q)) {
        $labels[] = $r['canal'];
        $vals[] = (float) $r['t'];
    }
}

require __DIR__ . '/inc/header.php';
$ctxReporte = mx_admin_vista_cadena()
    ? 'Toda la cadena · últimos 14 días'
    : 'Sede ' . mx_local_label($conexion) . ' · últimos 14 días';
?>

<p class="muted" style="margin:0 0 1rem;"><?php echo htmlspecialchars($ctxReporte, ENT_QUOTES, 'UTF-8'); ?></p>

<div class="grid-2">
    <div class="card">
        <h3>Mix por canal (14 días)</h3>
        <div class="chart-wrap">
            <canvas id="chartCanales" aria-label="Distribución por canal"></canvas>
        </div>
    </div>
    <div class="card">
        <h3>Exportar</h3>
        <p class="muted">En la versión comercial: Excel, PDF programado, envío a contabilidad y conectores BI.</p>
        <div style="display:flex;flex-wrap:wrap;gap:0.5rem;margin-top:0.75rem;">
            <button type="button" class="btn btn-secondary" onclick="alert('Demo: exportación simulada.')">CSV ventas</button>
            <button type="button" class="btn btn-secondary" onclick="alert('Demo: exportación simulada.')">PDF cierre</button>
            <button type="button" class="btn btn-secondary" onclick="alert('Demo: exportación simulada.')">API noche</button>
        </div>
        <p class="muted" style="margin-top:1rem;margin-bottom:0;font-size:0.8rem;">Maxxi Express · tienda rápida · full delivery.</p>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function(){
  var ctx = document.getElementById('chartCanales');
  if (!ctx) return;
  var labels = <?php echo json_encode($labels, JSON_UNESCAPED_UNICODE); ?>;
  var values = <?php echo json_encode($vals); ?>;
  if (!labels.length) { labels = ['mostrador','delivery','app']; values = [1,1,1]; }
  new Chart(ctx, {
    type: 'doughnut',
    data: {
      labels: labels,
      datasets: [{
        data: values,
        backgroundColor: ['#3b82f6','#00d4aa','#c41e4a'],
        borderWidth: 0
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { position: 'bottom', labels: { color: '#8b9cb8', padding: 14 } }
      }
    }
  });
})();
</script>

<?php require __DIR__ . '/inc/footer.php'; ?>
