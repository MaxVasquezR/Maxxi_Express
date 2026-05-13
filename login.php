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
            <h1 class="brand-lockup"><?php echo mx_brand_lockup(); ?></h1>
            <p class="login-hero-copy muted">Minimuestra: panel interno, POS y pedidos delivery. Credenciales demo en el formulario.</p>
        </div>
    </section>
    <section class="login-panel">
        <div class="login-card">
            <h2>Entrar</h2>
            <p class="sub">Usuario, contraseña y rol.</p>
            <?php if (isset($_GET['err'])): ?>
                <div class="login-alert" role="alert">
                    Credenciales incorrectas o base no disponible. Intente de nuevo.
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
                <button type="submit" class="btn-login">Entrar</button>
            </form>
            <p class="sub" style="margin-top:1rem;font-size:0.85rem;">
                ¿Cliente nuevo? <a href="<?php echo htmlspecialchars(mx_asset('registro_cliente.php'), ENT_QUOTES, 'UTF-8'); ?>">Registro</a>
            </p>
            <p class="sub" style="margin-top:1.25rem;font-size:0.8rem;line-height:1.5;">
                <strong style="color:var(--mx-text);">Demo:</strong>
                <code style="color:var(--mx-accent);">admin</code> / <code style="color:var(--mx-accent);">admin123</code> ·
                cajeros <code style="color:var(--mx-accent);">cajero_smp</code> etc. / <code style="color:var(--mx-accent);">caja123</code> ·
                cliente <code style="color:var(--mx-accent);">cliente1</code> / <code style="color:var(--mx-accent);">app123</code>
            </p>
            <a href="#" class="link-olvido" onclick="return false;">Recuperar cuenta · próxima versión</a>
        </div>
    </section>
</div>
</body>
</html>
