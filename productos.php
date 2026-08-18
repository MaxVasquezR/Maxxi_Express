<?php

declare(strict_types=1);

require_once __DIR__ . '/inc/init.php';
mx_require_roles(['Administrador']);

$pageTitle = 'Catálogo';
$navActive = 'productos';
$localId = mx_local_id();
$localLabel = mx_local_label($conexion);

if (mx_rol() === 'Administrador' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $nombre = trim((string) ($_POST['nombre'] ?? ''));
    $precio = (float) str_replace(',', '.', (string) ($_POST['precio'] ?? '0'));
    $cat = trim((string) ($_POST['categoria'] ?? 'General'));
    $stock = (int) ($_POST['stock'] ?? 0);
    if ($nombre !== '' && $precio >= 0) {
        $stmt = mysqli_prepare(
            $conexion,
            'INSERT INTO productos (nombre, precio, categoria, stock) VALUES (?,?,?,?)'
        );
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'sdsi', $nombre, $precio, $cat, $stock);
            mysqli_stmt_execute($stmt);
            $newId = (int) mysqli_insert_id($conexion);
            mysqli_stmt_close($stmt);
            if ($newId > 0) {
                $locRes = mysqli_query($conexion, 'SELECT id FROM locales ORDER BY id ASC');
                if ($locRes) {
                    while ($lr = mysqli_fetch_assoc($locRes)) {
                        $lid = (int) $lr['id'];
                        $qty = $lid === $localId ? max(0, $stock) : max(6, (int) ($stock / 2));
                        mysqli_query($conexion, "INSERT INTO stock_local (local_id, producto_id, stock) VALUES ({$lid}, {$newId}, {$qty})");
                    }
                }
            }
        }
    }
}

$result = mysqli_query(
    $conexion,
    'SELECT p.id, p.nombre, p.precio, p.categoria, p.es_combo, p.combo_detalle,
            COALESCE(sl.stock, 0) AS stock
     FROM productos p
     LEFT JOIN stock_local sl ON sl.producto_id = p.id AND sl.local_id = ' . (int) $localId . '
     ORDER BY p.es_combo DESC, p.categoria, p.nombre'
);

require __DIR__ . '/inc/header.php';
?>

<?php if (mx_rol() === 'Administrador'): ?>
<div class="card" style="margin-bottom:1rem;">
    <h3 style="margin-top:0;">Nuevo SKU</h3>
    <form method="post" class="form-stack">
        <input type="text" name="nombre" placeholder="Nombre del producto" required>
        <div class="form-row">
            <input type="text" name="precio" placeholder="Precio" required>
            <input type="number" name="stock" placeholder="Stock" value="0" min="0">
        </div>
        <select name="categoria">
            <option>Cervezas</option>
            <option>Licores</option>
            <option>Vapes</option>
            <option>Cigarros</option>
            <option>Energéticas</option>
            <option>Mixers</option>
            <option>Snacks</option>
            <option>Combos</option>
            <option>General</option>
        </select>
        <button type="submit" name="add_product" value="1" class="btn btn-primary" style="align-self:flex-start;">Añadir al catálogo</button>
    </form>
</div>
<?php endif; ?>

<div class="page-head">
    <h2 style="margin:0;">Inventario activo</h2>
    <span class="muted">Stock en <?php echo htmlspecialchars($localLabel, ENT_QUOTES, 'UTF-8'); ?> · surtido express (licor, vape, cerveza)</span>
</div>

<div class="tabla-wrap tabla-wrap--hint">
    <table class="tabla">
        <thead>
            <tr><th>ID</th><th>Nombre</th><th>Categoría</th><th>Precio</th><th>Stock sede</th></tr>
        </thead>
        <tbody>
        <?php
        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $low = (int) $row['stock'] < 25;
                echo '<tr' . ($low ? ' style="box-shadow:inset 3px 0 0 #c41e4a"' : '') . '>';
                echo '<td>' . (int) $row['id'] . '</td>';
                echo '<td>' . htmlspecialchars($row['nombre'], ENT_QUOTES, 'UTF-8') . '</td>';
                echo '<td><span class="badge' . ($row['categoria'] === 'Licores' ? ' badge-wine' : '') . '">' . htmlspecialchars($row['categoria'], ENT_QUOTES, 'UTF-8') . '</span></td>';
                echo '<td>' . htmlspecialchars(mx_format_soles((float) $row['precio']), ENT_QUOTES, 'UTF-8') . '</td>';
                echo '<td>' . (int) $row['stock'] . '</td>';
                echo '</tr>';
            }
        }
        ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/inc/footer.php'; ?>
