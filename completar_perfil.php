<?php

declare(strict_types=1);

require_once __DIR__ . '/inc/init.php';
mx_require_roles(['Cliente']);

$error = '';
$row = mx_cliente_fila($conexion, mx_user());
if ($row === null) {
    header('Location: ' . mx_asset('salir.php'));
    exit;
}
if (mx_cliente_perfil_completo($row) && !isset($_GET['editar'])) {
    header('Location: ' . mx_asset('app.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar'])) {
    $email = trim((string) ($_POST['email'] ?? ''));
    $tel = preg_replace('/\D+/', '', (string) ($_POST['telefono'] ?? ''));
    $dni = preg_replace('/\D+/', '', (string) ($_POST['dni'] ?? ''));
    $wa = isset($_POST['whatsapp_promos']) ? 1 : 0;
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Correo no válido.';
    } elseif (strlen($tel) < 9) {
        $error = 'Celular: mínimo 9 dígitos.';
    } elseif (strlen($dni) < 8) {
        $error = 'DNI: mínimo 8 dígitos.';
    } else {
        $u = mx_user();
        $stmt = mysqli_prepare(
            $conexion,
            'UPDATE usuarios SET email = ?, telefono = ?, dni = ?, whatsapp_promos = ? WHERE usuario = ? AND rol = \'Cliente\''
        );
        mysqli_stmt_bind_param($stmt, 'sssis', $email, $tel, $dni, $wa, $u);
        if ($stmt && mysqli_stmt_execute($stmt)) {
            header('Location: ' . mx_asset('app.php'));
            exit;
        }
        $error = 'No se guardó.';
        if ($stmt) {
            mysqli_stmt_close($stmt);
        }
    }
}

$pageTitle = 'Datos de cuenta';
$navActive = 'perfil';
$mxClienteLayout = true;
require __DIR__ . '/inc/header.php';
?>

<div class="card" style="max-width:520px;margin:0 auto;">
    <h2 style="margin-top:0;">Datos obligatorios · delivery</h2>
    <?php if ($error !== ''): ?>
        <div class="login-alert" role="alert"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>
    <form method="post" class="pos-form" style="display:grid;gap:0.65rem;">
        <input type="email" name="email" required placeholder="Correo" value="<?php echo htmlspecialchars((string) ($row['email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" autocomplete="email">
        <input type="tel" name="telefono" required placeholder="Celular" value="<?php echo htmlspecialchars((string) ($row['telefono'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" inputmode="numeric" autocomplete="tel">
        <input type="text" name="dni" required placeholder="DNI" value="<?php echo htmlspecialchars((string) ($row['dni'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" inputmode="numeric" pattern="[0-9]{8,12}" autocomplete="off">
        <label class="pay-confirm"><input type="checkbox" name="whatsapp_promos" value="1"<?php echo !empty($row['whatsapp_promos']) ? ' checked' : ''; ?>> Comunicaciones por WhatsApp</label>
        <button type="submit" name="guardar" value="1" class="btn btn-primary">Guardar</button>
    </form>
</div>

<?php require __DIR__ . '/inc/footer.php'; ?>
