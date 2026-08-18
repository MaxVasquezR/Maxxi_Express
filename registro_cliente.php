<?php

declare(strict_types=1);

require_once __DIR__ . '/inc/init.php';

$checkout = isset($_GET['checkout']) || (isset($_POST['checkout']) && (string) $_POST['checkout'] === '1');
$tab = isset($_GET['tab']) && $_GET['tab'] === 'equipo' ? 'equipo' : 'delivery';
$errorDelivery = '';
$errorEquipo = isset($_GET['err']) ? 'Credenciales incorrectas o rol no coincide.' : '';

$rolSesion = mx_rol();
if ($rolSesion === 'Cliente') {
    header('Location: ' . mx_asset('app.php' . ($checkout ? '?resume=1' : '')));
    exit;
}
if ($rolSesion === 'Administrador' || $rolSesion === 'Cajero') {
    header('Location: ' . mx_asset('menu.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acceso_delivery'])) {
    $nombre = trim((string) ($_POST['nombre'] ?? ''));
    $celular = (string) ($_POST['celular'] ?? '');
    $res = mx_cliente_acceso($conexion, $nombre, $celular);
    if ($res['ok']) {
        $dest = 'app.php' . ($checkout ? '?resume=1' : '');
        header('Location: ' . mx_asset($dest));
        exit;
    }
    $errorDelivery = (string) ($res['error'] ?? 'No se pudo continuar.');
    $tab = 'delivery';
}

$mxClienteLayout = true;
$mxClienteGuest = true;
$navActive = 'login';
$pageTitle = 'Login';

require __DIR__ . '/inc/header.php';

$loginUrl = mx_asset('registro_cliente.php');
?>

<div class="app-login-panel card">
    <div class="app-login-panel-head">
        <?php echo mx_brand_cheetah_svg('md'); ?>
        <div>
            <h2 class="app-login-title">Login</h2>
            <p class="muted app-login-sub">Desde el menú: elige cliente delivery o equipo interno.</p>
        </div>
    </div>

    <div class="app-login-tabs" role="tablist" aria-label="Tipo de acceso">
        <a class="app-login-tab<?php echo $tab === 'delivery' ? ' is-active' : ''; ?>"
           href="<?php echo htmlspecialchars($loginUrl . ($checkout ? '?checkout=1&' : '?') . 'tab=delivery', ENT_QUOTES, 'UTF-8'); ?>"
           role="tab"
           aria-selected="<?php echo $tab === 'delivery' ? 'true' : 'false'; ?>">Cliente delivery</a>
        <a class="app-login-tab<?php echo $tab === 'equipo' ? ' is-active' : ''; ?>"
           href="<?php echo htmlspecialchars($loginUrl . '?tab=equipo', ENT_QUOTES, 'UTF-8'); ?>"
           role="tab"
           aria-selected="<?php echo $tab === 'equipo' ? 'true' : 'false'; ?>">Equipo · sede</a>
    </div>

    <?php if ($tab === 'delivery'): ?>
        <div class="app-login-pane" role="tabpanel">
            <?php if ($checkout): ?>
                <p class="login-alert login-alert--info">
                    Confirma tu identidad para terminar la compra.
                </p>
            <?php endif; ?>
            <?php if ($errorDelivery !== ''): ?>
                <div class="login-alert" role="alert"><?php echo htmlspecialchars($errorDelivery, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <form method="post" class="form-login app-login-form" action="">
                <input type="hidden" name="checkout" value="<?php echo $checkout ? '1' : '0'; ?>">
                <div class="campo">
                    <span class="icono" aria-hidden="true">◎</span>
                    <input type="text" name="nombre" placeholder="Tu nombre" required minlength="2" autofocus autocomplete="name">
                </div>
                <div class="campo">
                    <span class="icono" aria-hidden="true">▣</span>
                    <input type="tel" name="celular" placeholder="Celular (tu clave)" required inputmode="numeric" minlength="9" autocomplete="tel">
                </div>
                <button type="submit" name="acceso_delivery" value="1" class="btn btn-primary" style="width:100%;">
                    <?php echo $checkout ? 'Continuar compra' : 'Entrar'; ?>
                </button>
            </form>
            <p class="sub" style="margin-top:0.85rem;font-size:0.8rem;">
                Cliente nuevo: nombre + celular (el celular es tu clave).
                Prueba: <code>María Demo</code> / <code>987654321</code>
            </p>
        </div>
    <?php else: ?>
        <div class="app-login-pane" role="tabpanel">
            <?php if ($errorEquipo !== ''): ?>
                <div class="login-alert" role="alert"><?php echo htmlspecialchars($errorEquipo, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <form action="<?php echo htmlspecialchars(mx_asset('validar.php'), ENT_QUOTES, 'UTF-8'); ?>" method="post" class="form-login app-login-form" autocomplete="on">
                <div class="campo">
                    <span class="icono" aria-hidden="true">◎</span>
                    <input type="text" name="usuario" placeholder="Usuario" required autofocus>
                </div>
                <div class="campo">
                    <span class="icono" aria-hidden="true">▣</span>
                    <input type="password" name="password" placeholder="Contraseña" required>
                </div>
                <div class="campo">
                    <span class="icono" aria-hidden="true">⚡</span>
                    <select name="rol" required>
                        <option value="">Rol</option>
                        <option value="Administrador">Administrador</option>
                        <option value="Cajero">Cajero · sede</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;">Entrar al panel</button>
            </form>
            <p class="sub" style="margin-top:0.85rem;font-size:0.8rem;">
                Acceso inicial (cámbielo en Equipo):
                <code>admin</code> / <code>admin123</code> ·
                <code>cajero_smp</code> / <code>caja123</code>
            </p>
        </div>
    <?php endif; ?>

    <p class="muted" style="margin:1rem 0 0;font-size:0.85rem;text-align:center;">
        Delivery <?php echo htmlspecialchars(mx_operacion_horario_delivery_texto(), ENT_QUOTES, 'UTF-8'); ?> · Miércoles sin atención.<br>
        Tiendas <?php echo htmlspecialchars(mx_operacion_horario_tienda_texto(), ENT_QUOTES, 'UTF-8'); ?> (Lima).
    </p>
    <p class="muted" style="margin:0.5rem 0 0;font-size:0.85rem;text-align:center;">
        <a href="<?php echo htmlspecialchars(mx_asset('app.php#menu'), ENT_QUOTES, 'UTF-8'); ?>">← Volver al menú</a>
    </p>
</div>

<?php require __DIR__ . '/inc/footer.php'; ?>
