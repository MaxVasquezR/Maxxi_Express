<?php

declare(strict_types=1);

require_once __DIR__ . '/inc/init.php';
mx_require_roles(['Administrador']);

$pageTitle = 'Equipo';
$navActive = 'usuarios';
$flash = '';
$flashErr = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cambiar_clave'])) {
    $uid = (int) ($_POST['user_id'] ?? 0);
    $nueva = (string) ($_POST['nueva_clave'] ?? '');
    if ($uid < 1 || strlen($nueva) < 6) {
        $flashErr = 'Elija un usuario y una clave de al menos 6 caracteres.';
    } else {
        $hash = password_hash($nueva, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($conexion, 'UPDATE usuarios SET password = ? WHERE id = ? LIMIT 1');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'si', $hash, $uid);
            if (mysqli_stmt_execute($stmt)) {
                $flash = 'Contraseña actualizada.';
            } else {
                $flashErr = 'No se pudo actualizar la contraseña.';
            }
            mysqli_stmt_close($stmt);
        }
    }
}

$result = mysqli_query(
    $conexion,
    'SELECT u.id, u.usuario, u.rol, u.local_id, l.nombre AS local_nombre
     FROM usuarios u
     LEFT JOIN locales l ON l.id = u.local_id
     ORDER BY u.rol, u.usuario'
);

$opciones = [];
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $opciones[] = $row;
    }
}

require __DIR__ . '/inc/header.php';
?>

<div class="page-head">
    <h2 style="margin:0;">Directorio de accesos</h2>
    <span class="muted">Administrador, cajeros por sede y clientes delivery</span>
</div>

<?php if ($flash !== ''): ?>
<div class="login-alert login-alert--info" role="status"><?php echo htmlspecialchars($flash, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>
<?php if ($flashErr !== ''): ?>
<div class="login-alert" role="alert"><?php echo htmlspecialchars($flashErr, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>

<div class="tabla-wrap tabla-wrap--hint">
    <table class="tabla">
        <thead>
            <tr><th>ID</th><th>Usuario</th><th>Rol</th><th>Sede</th></tr>
        </thead>
        <tbody>
        <?php foreach ($opciones as $row): ?>
            <tr>
                <td><?php echo (int) $row['id']; ?></td>
                <td><?php echo htmlspecialchars($row['usuario'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><span class="badge"><?php echo htmlspecialchars($row['rol'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                <?php
                $sede = $row['local_nombre'] ?? '';
                if ($sede === '' && ($row['rol'] ?? '') === 'Cajero') {
                    $sede = 'Sin asignar';
                }
                ?>
                <td><?php echo htmlspecialchars((string) $sede, ENT_QUOTES, 'UTF-8'); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="card" style="margin-top:1.25rem;">
    <h3 style="margin-top:0;">Cambiar contraseña</h3>
    <p class="muted" style="margin-top:0;">Use esto al arrancar operación para dejar de usar las claves iniciales.</p>
    <form method="post" class="form-stack">
        <select name="user_id" required>
            <option value="">Usuario</option>
            <?php foreach ($opciones as $u): ?>
            <option value="<?php echo (int) $u['id']; ?>">
                <?php echo htmlspecialchars($u['usuario'] . ' · ' . $u['rol'], ENT_QUOTES, 'UTF-8'); ?>
            </option>
            <?php endforeach; ?>
        </select>
        <input type="password" name="nueva_clave" placeholder="Nueva contraseña (mín. 6)" required minlength="6" autocomplete="new-password">
        <button type="submit" name="cambiar_clave" value="1" class="btn btn-primary" style="align-self:flex-start;">Guardar clave</button>
    </form>
</div>

<?php require __DIR__ . '/inc/footer.php'; ?>
