<?php

declare(strict_types=1);

require_once __DIR__ . '/inc/paths.php';
require_once __DIR__ . '/inc/env.php';
mx_load_env(__DIR__ . '/.env');
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/inc/bootstrap.php';
mx_bootstrap($conexion);

$error = '';
$ok = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['registro'])) {
    $usuario = trim((string) ($_POST['usuario'] ?? ''));
    $pass = (string) ($_POST['password'] ?? '');
    $email = trim((string) ($_POST['email'] ?? ''));
    $tel = preg_replace('/\D+/', '', (string) ($_POST['telefono'] ?? ''));
    $dni = preg_replace('/\D+/', '', (string) ($_POST['dni'] ?? ''));
    $wa = isset($_POST['whatsapp_promos']) ? 1 : 0;

    if ($usuario === '' || strlen($usuario) < 3) {
        $error = 'Usuario: mínimo 3 caracteres.';
    } elseif ($pass === '' || strlen($pass) < 8) {
        $error = 'Contraseña: mínimo 8 caracteres.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Correo no válido.';
    } elseif (strlen($tel) < 9) {
        $error = 'Celular: mínimo 9 dígitos.';
    } elseif (strlen($dni) < 8) {
        $error = 'DNI: mínimo 8 dígitos.';
    } else {
        $chk = mysqli_prepare($conexion, 'SELECT id FROM usuarios WHERE usuario = ? LIMIT 1');
        mysqli_stmt_bind_param($chk, 's', $usuario);
        mysqli_stmt_execute($chk);
        $ex = mysqli_stmt_get_result($chk);
        $exists = $ex && mysqli_num_rows($ex) > 0;
        mysqli_stmt_close($chk);
        if ($exists) {
            $error = 'Usuario ya registrado.';
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare(
                $conexion,
                'INSERT INTO usuarios (usuario, password, rol, email, telefono, dni, whatsapp_promos) VALUES (?,?,?,?,?,?,?)'
            );
            $rol = 'Cliente';
            mysqli_stmt_bind_param(
                $stmt,
                'ssssssi',
                $usuario,
                $hash,
                $rol,
                $email,
                $tel,
                $dni,
                $wa
            );
            if ($stmt && mysqli_stmt_execute($stmt)) {
                $ok = true;
            } else {
                $error = 'No se pudo registrar.';
            }
            if ($stmt) {
                mysqli_stmt_close($stmt);
            }
        }
    }
}

require_once __DIR__ . '/inc/brand.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Registro cliente · <?php echo htmlspecialchars(mx_brand_suffix(), ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700&family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700&display=swap" rel="stylesheet">
    <?php mx_print_stylesheet(); ?>
</head>
<body class="login-page">
<div class="login-wrap" style="grid-template-columns:1fr;max-width:480px;margin:0 auto;">
    <section class="login-panel" style="width:100%;">
        <div class="login-card">
            <h2>Registro · delivery</h2>
            <?php if ($ok): ?>
                <p class="muted">Cuenta creada. <a href="<?php echo htmlspecialchars(mx_asset('login.php'), ENT_QUOTES, 'UTF-8'); ?>?reg=1">Iniciar sesión</a></p>
            <?php else: ?>
                <?php if ($error !== ''): ?>
                    <div class="login-alert" role="alert"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>
                <form method="post" class="form-login">
                    <div class="campo"><input type="text" name="usuario" placeholder="Usuario" required minlength="3" autocomplete="username"></div>
                    <div class="campo"><input type="password" name="password" placeholder="Contraseña" required minlength="8" autocomplete="new-password"></div>
                    <div class="campo"><input type="email" name="email" placeholder="Correo" required autocomplete="email"></div>
                    <div class="campo"><input type="tel" name="telefono" placeholder="Celular" required inputmode="numeric" autocomplete="tel"></div>
                    <div class="campo"><input type="text" name="dni" placeholder="DNI" required inputmode="numeric" pattern="[0-9]{8,12}" autocomplete="off"></div>
                    <label class="pay-confirm" style="margin:0.5rem 0;">
                        <input type="checkbox" name="whatsapp_promos" value="1"> Comunicaciones comerciales por WhatsApp
                    </label>
                    <button type="submit" name="registro" value="1" class="btn-login">Registrar</button>
                </form>
                <p class="sub" style="margin-top:1rem;"><a href="<?php echo htmlspecialchars(mx_asset('login.php'), ENT_QUOTES, 'UTF-8'); ?>">Acceso</a></p>
            <?php endif; ?>
        </div>
    </section>
</div>
</body>
</html>
