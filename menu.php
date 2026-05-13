<?php

declare(strict_types=1);

require_once __DIR__ . '/inc/init.php';
mx_require_login();

$pageTitle = 'Inicio';
$navActive = 'menu';
$rol = mx_rol();

require __DIR__ . '/inc/header.php';
?>

<div class="welcome-hero">
    <h2>Hola, <?php echo htmlspecialchars(mx_user(), ENT_QUOTES, 'UTF-8'); ?> — ¿qué hacemos ahora?</h2>
    <p>Tres sedes (SMP, Comas, Carabayllo), delivery y app por sede. El cajero solo ve su local; el administrador ve toda la cadena cuando lo necesita.</p>
</div>

<?php if ($rol === 'Administrador'): ?>
    <div class="speed-actions">
        <a class="btn btn-primary" href="<?php echo htmlspecialchars(mx_asset('ventas.php'), ENT_QUOTES, 'UTF-8'); ?>">Cobrar</a>
        <a class="btn btn-primary" href="<?php echo htmlspecialchars(mx_asset('dashboard.php'), ENT_QUOTES, 'UTF-8'); ?>">Panel en vivo</a>
        <a class="btn btn-secondary" href="<?php echo htmlspecialchars(mx_asset('caja.php'), ENT_QUOTES, 'UTF-8'); ?>">Caja</a>
        <a class="btn btn-secondary" href="<?php echo htmlspecialchars(mx_asset('productos.php'), ENT_QUOTES, 'UTF-8'); ?>">Catálogo</a>
    </div>
<?php elseif ($rol === 'Cajero'): ?>
    <div class="speed-actions">
        <a class="btn btn-primary" href="<?php echo htmlspecialchars(mx_asset('ventas.php'), ENT_QUOTES, 'UTF-8'); ?>">Cobrar ya</a>
        <a class="btn btn-secondary" href="<?php echo htmlspecialchars(mx_asset('caja.php'), ENT_QUOTES, 'UTF-8'); ?>">Ver caja</a>
    </div>
<?php endif; ?>

<div class="grid-tiles">
    <?php if ($rol === 'Administrador'): ?>
        <a class="tile" href="<?php echo htmlspecialchars(mx_asset('dashboard.php'), ENT_QUOTES, 'UTF-8'); ?>"><h3>Panel en vivo</h3><p>Ventas, delivery y señales del turno al instante.</p><span class="go">Abrir →</span></a>
        <a class="tile" href="<?php echo htmlspecialchars(mx_asset('ventas.php'), ENT_QUOTES, 'UTF-8'); ?>"><h3>POS</h3><p>Cobro en un toque: mostrador, delivery y app.</p><span class="go">Cobrar →</span></a>
        <a class="tile" href="<?php echo htmlspecialchars(mx_asset('caja.php'), ENT_QUOTES, 'UTF-8'); ?>"><h3>Caja</h3><p>Totales del día y cierre de turno sin rodeos.</p><span class="go">Ver →</span></a>
        <a class="tile" href="<?php echo htmlspecialchars(mx_asset('productos.php'), ENT_QUOTES, 'UTF-8'); ?>"><h3>Catálogo</h3><p>Licores, bebidas, snacks y combos express.</p><span class="go">Ver stock →</span></a>
        <a class="tile" href="<?php echo htmlspecialchars(mx_asset('clientes.php'), ENT_QUOTES, 'UTF-8'); ?>"><h3>Clientes</h3><p>Contacto y segmentos para repetir pedidos.</p><span class="go">Ver →</span></a>
        <a class="tile" href="<?php echo htmlspecialchars(mx_asset('reportes.php'), ENT_QUOTES, 'UTF-8'); ?>"><h3>Resumen del día</h3><p>Lo esencial para decidir rápido al cierre.</p><span class="go">Ver →</span></a>
        <a class="tile" href="<?php echo htmlspecialchars(mx_asset('usuarios.php'), ENT_QUOTES, 'UTF-8'); ?>"><h3>Equipo</h3><p>Roles de mostrador, caja y piso.</p><span class="go">Gestionar →</span></a>
    <?php elseif ($rol === 'Cajero'): ?>
        <a class="tile" href="<?php echo htmlspecialchars(mx_asset('ventas.php'), ENT_QUOTES, 'UTF-8'); ?>"><h3>Cobrar</h3><p>Mostrador y pedidos express sin fricción.</p><span class="go">Ir →</span></a>
        <a class="tile" href="<?php echo htmlspecialchars(mx_asset('caja.php'), ENT_QUOTES, 'UTF-8'); ?>"><h3>Caja</h3><p>Total del turno y últimos movimientos.</p><span class="go">Ver →</span></a>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/inc/footer.php'; ?>
