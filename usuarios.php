<?php

declare(strict_types=1);

require_once __DIR__ . '/inc/init.php';
mx_require_roles(['Administrador']);

$pageTitle = 'Equipo';
$navActive = 'usuarios';

$result = mysqli_query(
    $conexion,
    'SELECT u.id, u.usuario, u.rol, u.local_id, l.nombre AS local_nombre
     FROM usuarios u
     LEFT JOIN locales l ON l.id = u.local_id
     ORDER BY u.rol, u.usuario'
);

require __DIR__ . '/inc/header.php';
?>

<div class="page-head">
    <h2 style="margin:0;">Directorio de accesos</h2>
    <span class="muted">Administrador · Cajero por sede · Cliente app</span>
</div>

<div class="tabla-wrap">
    <table class="tabla">
        <thead>
            <tr><th>ID</th><th>Usuario</th><th>Rol</th><th>Sede</th></tr>
        </thead>
        <tbody>
        <?php
        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                echo '<tr>';
                echo '<td>' . (int) $row['id'] . '</td>';
                echo '<td>' . htmlspecialchars($row['usuario'], ENT_QUOTES, 'UTF-8') . '</td>';
                echo '<td><span class="badge">' . htmlspecialchars($row['rol'], ENT_QUOTES, 'UTF-8') . '</span></td>';
                $sede = $row['local_nombre'] ?? '';
                if ($sede === '' && ($row['rol'] ?? '') === 'Cajero') {
                    $sede = 'Sin asignar';
                }
                echo '<td>' . htmlspecialchars((string) $sede, ENT_QUOTES, 'UTF-8') . '</td>';
                echo '</tr>';
            }
        }
        ?>
        </tbody>
    </table>
</div>

<p class="muted" style="margin-top:1rem;">Alta de usuarios vía SQL o panel extendido en la siguiente entrega.</p>

<?php require __DIR__ . '/inc/footer.php'; ?>
