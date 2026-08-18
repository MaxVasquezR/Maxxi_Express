<?php

declare(strict_types=1);

require_once __DIR__ . '/inc/init.php';
mx_require_roles(['Administrador']);

$pageTitle = 'Clientes';
$navActive = 'clientes';

if (mx_rol() === 'Administrador' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_cliente'])) {
    $nombre = trim((string) ($_POST['nombre'] ?? ''));
    $tel = trim((string) ($_POST['telefono'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $seg = trim((string) ($_POST['segmento'] ?? 'Retail'));
    if ($nombre !== '') {
        $stmt = mysqli_prepare(
            $conexion,
            'INSERT INTO clientes (nombre, telefono, email, segmento) VALUES (?,?,?,?)'
        );
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'ssss', $nombre, $tel, $email, $seg);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }
}

$res = mysqli_query($conexion, 'SELECT id, nombre, telefono, email, segmento, creado_at FROM clientes ORDER BY creado_at DESC');

require __DIR__ . '/inc/header.php';
?>

<?php if (mx_rol() === 'Administrador'): ?>
<div class="card" style="margin-bottom:1rem;">
    <h3 style="margin-top:0;">Alta rápida</h3>
    <form method="post" class="form-row" style="flex-direction:column;align-items:stretch;">
        <input type="text" name="nombre" placeholder="Nombre o razón social" required>
        <input type="text" name="telefono" placeholder="Teléfono">
        <input type="email" name="email" placeholder="Email">
        <select name="segmento">
            <option value="Retail">Retail</option>
            <option value="VIP">VIP</option>
            <option value="B2B">B2B</option>
            <option value="Delivery">Delivery recurrente</option>
        </select>
        <button type="submit" name="add_cliente" value="1" class="btn btn-primary" style="align-self:flex-start;">Guardar cliente</button>
    </form>
</div>
<?php endif; ?>

<div class="page-head">
    <h2 style="margin:0;">Directorio</h2>
    <span class="muted">Segmentación lista para campañas digitales</span>
</div>
<div class="tabla-wrap tabla-wrap--hint">
    <table class="tabla">
        <thead>
            <tr><th>ID</th><th>Nombre</th><th>Teléfono</th><th>Email</th><th>Segmento</th><th>Alta</th></tr>
        </thead>
        <tbody>
        <?php
        if ($res) {
            while ($row = mysqli_fetch_assoc($res)) {
                echo '<tr>';
                echo '<td>' . (int) $row['id'] . '</td>';
                echo '<td>' . htmlspecialchars($row['nombre'], ENT_QUOTES, 'UTF-8') . '</td>';
                echo '<td>' . htmlspecialchars($row['telefono'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>';
                echo '<td>' . htmlspecialchars($row['email'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>';
                echo '<td><span class="badge">' . htmlspecialchars($row['segmento'] ?? '', ENT_QUOTES, 'UTF-8') . '</span></td>';
                echo '<td>' . htmlspecialchars(substr((string) $row['creado_at'], 0, 16), ENT_QUOTES, 'UTF-8') . '</td>';
                echo '</tr>';
            }
        }
        ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/inc/footer.php'; ?>
