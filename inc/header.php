<?php

declare(strict_types=1);

require_once __DIR__ . '/brand.php';

/** @var string $pageTitle */
/** @var string $navActive */

$u = htmlspecialchars(mx_user(), ENT_QUOTES, 'UTF-8');
$r = htmlspecialchars(mx_rol(), ENT_QUOTES, 'UTF-8');
$pt = htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8');
$role = mx_rol();
$clienteLayout = !empty($mxClienteLayout);
$clienteGuest = !empty($mxClienteGuest);
global $conexion;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?php echo $pt; ?> · <?php echo htmlspecialchars(mx_brand_suffix(), ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700&family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,500&display=swap" rel="stylesheet">
    <?php mx_print_stylesheet(); ?>
</head>
<body class="app-body<?php echo $clienteLayout ? ' app-cliente' : ''; ?>">
<?php if ($clienteLayout): ?>
<div class="app-client-shell">
    <header class="app-client-topbar">
        <a class="app-client-brand app-client-brand--link" href="<?php echo htmlspecialchars(mx_asset('app.php'), ENT_QUOTES, 'UTF-8'); ?>" aria-label="Inicio · <?php echo htmlspecialchars(mx_brand_suffix(), ENT_QUOTES, 'UTF-8'); ?>">
            <?php echo mx_brand_lockup_with_mascot('sm'); ?>
        </a>
        <div class="app-client-user">
            <nav class="app-client-nav" aria-label="Principal">
                <a class="app-client-nav-link app-client-nav-link--menu<?php echo $navActive === 'app' ? ' is-active' : ''; ?>" href="<?php echo htmlspecialchars(mx_asset('app.php#menu'), ENT_QUOTES, 'UTF-8'); ?>">Menú</a>
                <?php if (!$clienteGuest): ?>
                <a class="app-client-nav-link<?php echo ($navActive ?? '') === 'historial' ? ' is-active' : ''; ?>" href="<?php echo htmlspecialchars(mx_asset('mis_pedidos.php'), ENT_QUOTES, 'UTF-8'); ?>">Historial</a>
                <?php endif; ?>
            </nav>
            <div class="app-client-actions">
                <?php if ($clienteGuest): ?>
                <a class="app-client-login-link<?php echo ($navActive ?? '') === 'login' ? ' is-active' : ''; ?>" href="<?php echo htmlspecialchars(mx_asset('registro_cliente.php'), ENT_QUOTES, 'UTF-8'); ?>">Login</a>
                <?php else: ?>
                <span class="app-client-hola muted"><?php echo htmlspecialchars(mx_user(), ENT_QUOTES, 'UTF-8'); ?></span>
                <a class="app-client-login-link subtle" href="<?php echo htmlspecialchars(mx_asset('salir.php'), ENT_QUOTES, 'UTF-8'); ?>">Salir</a>
                <?php endif; ?>
                <span class="pill-soft app-client-sede" title="Sede asignada"><?php echo htmlspecialchars(mx_local_label($conexion), ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
        </div>
    </header>
    <main class="content app-client-content">
<?php else: ?>
<input type="checkbox" id="nav-toggle" class="nav-toggle" aria-hidden="true">
<div class="app-shell">
    <label for="nav-toggle" class="nav-backdrop" aria-hidden="true"></label>
    <aside class="sidebar" id="sidebar">
        <a class="sidebar-brand-link" href="<?php echo htmlspecialchars(mx_asset('menu.php'), ENT_QUOTES, 'UTF-8'); ?>" aria-label="Ir a inicio">
            <div class="sidebar-brand">
                <div class="brand-mark brand-mark--cheetah" aria-hidden="true">
                    <?php echo mx_brand_cheetah_svg('sm'); ?>
                </div>
                <div class="brand-text">
                    <span class="brand-name"><?php echo mx_brand_lockup(); ?></span>
                    <span class="brand-tag"><?php echo htmlspecialchars(mx_brand_tagline(), ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            </div>
        </a>
        <div class="sidebar-user">
            <div class="avatar"><?php echo strtoupper(substr($u, 0, 1)); ?></div>
            <div class="sidebar-user-meta">
                <strong><?php echo $u; ?></strong>
                <span class="role-pill"><?php echo $r; ?></span>
            </div>
        </div>
        <nav class="sidebar-nav" aria-label="Principal">
            <a class="nav-link<?php echo mx_nav_active('menu', $navActive); ?>" href="<?php echo htmlspecialchars(mx_asset('menu.php'), ENT_QUOTES, 'UTF-8'); ?>">Inicio</a>
            <?php if ($role === 'Administrador'): ?>
                <a class="nav-link<?php echo mx_nav_active('dashboard', $navActive); ?>" href="<?php echo htmlspecialchars(mx_asset('dashboard.php'), ENT_QUOTES, 'UTF-8'); ?>">Panel en vivo</a>
                <a class="nav-link<?php echo mx_nav_active('usuarios', $navActive); ?>" href="<?php echo htmlspecialchars(mx_asset('usuarios.php'), ENT_QUOTES, 'UTF-8'); ?>">Equipo</a>
                <a class="nav-link<?php echo mx_nav_active('productos', $navActive); ?>" href="<?php echo htmlspecialchars(mx_asset('productos.php'), ENT_QUOTES, 'UTF-8'); ?>">Catálogo</a>
                <a class="nav-link<?php echo mx_nav_active('ventas', $navActive); ?>" href="<?php echo htmlspecialchars(mx_asset('ventas.php'), ENT_QUOTES, 'UTF-8'); ?>">POS</a>
                <a class="nav-link<?php echo mx_nav_active('caja', $navActive); ?>" href="<?php echo htmlspecialchars(mx_asset('caja.php'), ENT_QUOTES, 'UTF-8'); ?>">Caja</a>
                <a class="nav-link<?php echo mx_nav_active('clientes', $navActive); ?>" href="<?php echo htmlspecialchars(mx_asset('clientes.php'), ENT_QUOTES, 'UTF-8'); ?>">Clientes</a>
                <a class="nav-link<?php echo mx_nav_active('reportes', $navActive); ?>" href="<?php echo htmlspecialchars(mx_asset('reportes.php'), ENT_QUOTES, 'UTF-8'); ?>">Resumen del día</a>
            <?php elseif ($role === 'Cajero'): ?>
                <a class="nav-link<?php echo mx_nav_active('ventas', $navActive); ?>" href="<?php echo htmlspecialchars(mx_asset('ventas.php'), ENT_QUOTES, 'UTF-8'); ?>">Cobrar</a>
                <a class="nav-link<?php echo mx_nav_active('caja', $navActive); ?>" href="<?php echo htmlspecialchars(mx_asset('caja.php'), ENT_QUOTES, 'UTF-8'); ?>">Caja</a>
            <?php endif; ?>
        </nav>
        <div class="sidebar-footer">
            <a class="nav-link subtle" href="<?php echo htmlspecialchars(mx_asset('salir.php'), ENT_QUOTES, 'UTF-8'); ?>">Cerrar sesión</a>
        </div>
    </aside>
    <div class="app-main">
        <header class="topbar">
            <label for="nav-toggle" class="nav-burger" aria-label="Abrir menú">
                <span></span><span></span><span></span>
            </label>
            <div class="topbar-title">
                <h1><?php echo $pt; ?></h1>
                <p class="topbar-crumb"><a class="topbar-crumb-link" href="<?php echo htmlspecialchars(mx_asset('menu.php'), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars(mx_brand_suffix(), ENT_QUOTES, 'UTF-8'); ?></a> · listo en segundos</p>
            </div>
            <div class="topbar-actions">
                <?php if ($role === 'Administrador'): ?>
                    <form method="get" class="locale-switch">
                        <label for="mx_vista" class="sr-only">Vista</label>
                        <select id="mx_vista" name="mx_vista" onchange="this.form.submit()">
                            <option value="sede"<?php echo !mx_admin_vista_cadena() ? ' selected' : ''; ?>>Esta sede</option>
                            <option value="cadena"<?php echo mx_admin_vista_cadena() ? ' selected' : ''; ?>>Toda la cadena</option>
                        </select>
                        <label for="mx_local" class="sr-only">Sede</label>
                        <select id="mx_local" name="mx_local" onchange="this.form.submit()"<?php echo mx_admin_vista_cadena() ? ' disabled' : ''; ?>>
                            <?php foreach (mx_locales($conexion) as $loc): ?>
                                <option value="<?php echo (int) $loc['id']; ?>"<?php echo (int) $loc['id'] === mx_local_id() ? ' selected' : ''; ?>>
                                    <?php echo htmlspecialchars((string) $loc['nombre'], ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                <?php else: ?>
                    <span class="pill-soft"><?php echo htmlspecialchars(mx_local_label($conexion), ENT_QUOTES, 'UTF-8'); ?></span>
                <?php endif; ?>
                <span class="live-dot" title="Operación en vivo"></span>
                <span class="pill-soft">En vivo</span>
            </div>
        </header>
        <main class="content">
<?php endif; ?>
