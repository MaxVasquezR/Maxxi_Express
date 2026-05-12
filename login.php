<?php
require_once __DIR__ . '/inc/paths.php';
require_once __DIR__ . '/inc/brand.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Entrar · <?php echo htmlspecialchars(mx_brand_suffix(), ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700&family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700&display=swap" rel="stylesheet">
    <?php mx_print_stylesheet(); ?>
</head>
<body class="login-page">
<div class="login-wrap">
    <section class="login-hero" aria-label="Marca">
        <div class="login-hero-inner">
            <div class="login-badge">Full delivery <span>24/7</span></div>
            <h1 class="brand-lockup"><?php echo mx_brand_lockup(); ?></h1>
            <p class="brand-promise">Listo en segundos</p>
            <p class="login-hero-copy">Atención rápida en mostrador, pedidos express y licores de alto giro. Operación pensada para moverse a la velocidad del barrio.</p>
            <div class="login-demo-guide" role="note">
                <p class="login-demo-title">Demo comercial · minimuestra</p>
                <ol>
                    <li><strong>Administrador</strong> — panel en vivo, reportes, catálogo y equipo.</li>
                    <li><strong>Cajero</strong> — cobro en mostrador y caja del turno.</li>
                    <li><strong>Cliente</strong> — pedido delivery desde la app.</li>
                </ol>
            </div>
            <div class="login-stats" role="presentation">
                <div class="login-stat"><strong>&lt;60 s</strong><span>Pedido express en camino</span></div>
                <div class="login-stat"><strong>1 toque</strong><span>Cobro y caja en el mismo flujo</span></div>
                <div class="login-stat"><strong>24/7</strong><span>Mostrador y delivery siempre activos</span></div>
            </div>
            <p class="chita-note" aria-label="Mascota de la cadena en camino"><strong>Chita</strong> · la chita de la cadena · mascota oficial en camino</p>
        </div>
    </section>
    <section class="login-panel">
        <div class="login-card">
            <h2>Entrar</h2>
            <p class="sub">Usuario, contraseña y rol. Sin pasos de más.</p>
            <?php if (isset($_GET['err'])): ?>
                <div class="login-alert" role="alert">
                    No pudimos validar el acceso o la base no responde. Revisa usuario, contraseña y rol. Si la demo acaba de iniciar, espera unos segundos y vuelve a intentar.
                </div>
            <?php endif; ?>
            <form action="<?php echo htmlspecialchars(mx_asset('validar.php'), ENT_QUOTES, 'UTF-8'); ?>" method="post" class="form-login" autocomplete="on">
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
                        <option value="Cajero">Cajero</option>
                        <option value="Cliente">Cliente · delivery</option>
                    </select>
                </div>
                <button type="submit" class="btn-login">Entrar ya</button>
            </form>
            <p class="sub" style="margin-top:1.25rem;font-size:0.8rem;line-height:1.5;">
                <strong style="color:var(--mx-text);">Accesos demo:</strong><br>
                Admin → <code style="color:var(--mx-accent);">admin</code> / <code style="color:var(--mx-accent);">admin123</code><br>
                Cajero SMP → <code style="color:var(--mx-accent);">cajero_smp</code> · Comas → <code style="color:var(--mx-accent);">cajero_comas</code> · Carabayllo → <code style="color:var(--mx-accent);">cajero_carabayllo</code> / <code style="color:var(--mx-accent);">caja123</code><br>
                Cliente app → <code style="color:var(--mx-accent);">cliente1</code> / <code style="color:var(--mx-accent);">app123</code>
            </p>
            <a href="#" class="link-olvido" onclick="return false;">Recuperar cuenta · próxima versión</a>
        </div>
    </section>
</div>
</body>
</html>
