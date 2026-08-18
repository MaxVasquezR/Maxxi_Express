<?php

declare(strict_types=1);

require_once __DIR__ . '/inc/init.php';
mx_require_roles(['Administrador', 'Cajero']);

$pageTitle = 'POS';
$navActive = 'ventas';
$localId = mx_local_id();
$localLabel = mx_local_label($conexion);
$tiendaAbierta = mx_operacion_tienda_disponible();
$mensajeTiendaCerrada = $tiendaAbierta ? '' : mx_operacion_mensaje_cerrado('tienda');

$ok = false;
$error = '';
$ventaId = 0;
$qrRef = '';
$medioPago = '';
$etaMin = 0;
$totalOk = 0.0;
$lineasOk = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pedido_accion'])) {
    $vid = (int) ($_POST['venta_id'] ?? 0);
    $estado = (string) ($_POST['estado_pedido'] ?? '');
    if ($vid > 0 && in_array($estado, ['preparando', 'en_camino', 'entregado'], true)) {
        $esc = mysqli_real_escape_string($conexion, $estado);
        mysqli_query($conexion, "UPDATE ventas SET estado_pedido='{$esc}' WHERE id={$vid} AND local_id={$localId}");
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout'])) {
    if (!mx_operacion_tienda_disponible()) {
        $error = mx_operacion_mensaje_cerrado('tienda');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout']) && $error === '') {
    $canal = (string) ($_POST['canal'] ?? 'mostrador');
    if (!in_array($canal, ['mostrador', 'delivery', 'app'], true)) {
        $canal = 'mostrador';
    }
    $medioPago = (string) ($_POST['medio_pago'] ?? 'efectivo');
    if (!in_array($medioPago, ['efectivo', 'qr_yape', 'qr_plin', 'tarjeta'], true)) {
        $medioPago = 'efectivo';
    }
    $clienteRef = trim((string) ($_POST['cliente_ref'] ?? ''));
    $clienteUbicacion = trim((string) ($_POST['cliente_ubicacion'] ?? ''));
    $raw = $_POST['cart_json'] ?? '[]';
    $cart = json_decode((string) $raw, true);
    if (!is_array($cart) || count($cart) === 0) {
        $error = 'Escanea o toca productos antes de cobrar.';
    } elseif ($canal !== 'mostrador' && $clienteUbicacion === '') {
        $error = 'Indica ubicación para delivery.';
    } else {
        $lines = [];
        $total = 0.0;
        foreach ($cart as $row) {
            $id = (int) ($row['id'] ?? 0);
            $qty = max(1, (int) ($row['qty'] ?? 1));
            $price = (float) ($row['price'] ?? 0);
            $name = (string) ($row['name'] ?? '');
            if ($id <= 0 || $price <= 0) {
                continue;
            }
            $sub = round($qty * $price, 2);
            $total += $sub;
            $lines[] = ['id' => $id, 'qty' => $qty, 'price' => $price, 'name' => $name, 'sub' => $sub];
        }
        if ($total <= 0 || count($lines) === 0) {
            $error = 'Carrito no válido.';
        } else {
            foreach ($lines as $ln) {
                if (mx_stock_producto($conexion, $ln['id'], $localId) < $ln['qty']) {
                    $error = 'Stock insuficiente en ' . $localLabel . ' para: ' . $ln['name'];
                    break;
                }
            }
            if ($error === '') {
                $etaLimiteSql = null;
                $etaMin = 0;
                if ($canal === 'mostrador') {
                    $etaMin = 0;
                } else {
                    $itemCount = 0;
                    foreach ($lines as $ln) {
                        $itemCount += (int) $ln['qty'];
                    }
                    $etaData = mx_eta_entrega_segura($canal, $clienteUbicacion, $itemCount);
                    if (!$etaData['ok']) {
                        $error = (string) ($etaData['error'] ?? 'No se pudo calcular entrega.');
                    } else {
                        $etaMin = (int) $etaData['minutos'];
                        $etaLimiteSql = (string) ($etaData['limite_sql'] ?? '');
                    }
                }
                if ($error === '') {
                $qrRef = str_starts_with($medioPago, 'qr_') ? mx_generar_ref_qr($medioPago) : '';
                $estadoPago = 'confirmado';
                $estadoPedido = $canal === 'mostrador' ? 'entregado' : 'en_camino';
                mysqli_begin_transaction($conexion);
                $stmt = mysqli_prepare(
                    $conexion,
                    'INSERT INTO ventas (total, usuario, canal, local_id, medio_pago, qr_referencia, eta_minutos, eta_limite_at, cliente_ref, cliente_ubicacion, estado_pago, estado_pedido)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
                );
                if (!$stmt) {
                    mysqli_rollback($conexion);
                    $error = 'No se pudo registrar la venta.';
                } else {
                    $totalRounded = round($total, 2);
                    $escUser = mx_user();
                    mysqli_stmt_bind_param(
                        $stmt,
                        'dssississsss',
                        $totalRounded,
                        $escUser,
                        $canal,
                        $localId,
                        $medioPago,
                        $qrRef,
                        $etaMin,
                        $etaLimiteSql,
                        $clienteRef,
                        $clienteUbicacion,
                        $estadoPago,
                        $estadoPedido
                    );
                    $okIns = mysqli_stmt_execute($stmt);
                    $ventaId = $okIns ? (int) mysqli_insert_id($conexion) : 0;
                    mysqli_stmt_close($stmt);
                    if ($ventaId <= 0) {
                        mysqli_rollback($conexion);
                        $error = 'No se pudo registrar la venta.';
                    } else {
                        $fail = false;
                        foreach ($lines as $ln) {
                            $stmtLine = mysqli_prepare(
                                $conexion,
                                'INSERT INTO ventas_linea (venta_id, producto_id, nombre, cantidad, precio_unit, subtotal) VALUES (?,?,?,?,?,?)'
                            );
                            if (!$stmtLine) {
                                $fail = true;
                                break;
                            }
                            $pid = $ln['id'];
                            $qty = $ln['qty'];
                            $nm = $ln['name'];
                            $pu = round($ln['price'], 2);
                            $sb = round($ln['sub'], 2);
                            mysqli_stmt_bind_param($stmtLine, 'iisidd', $ventaId, $pid, $nm, $qty, $pu, $sb);
                            if (!mysqli_stmt_execute($stmtLine)) {
                                $fail = true;
                                mysqli_stmt_close($stmtLine);
                                break;
                            }
                            mysqli_stmt_close($stmtLine);
                            $stmtStock = mysqli_prepare(
                                $conexion,
                                'UPDATE stock_local SET stock = stock - ? WHERE local_id = ? AND producto_id = ? AND stock >= ?'
                            );
                            if (!$stmtStock) {
                                $fail = true;
                                break;
                            }
                            mysqli_stmt_bind_param($stmtStock, 'iiii', $qty, $localId, $pid, $qty);
                            mysqli_stmt_execute($stmtStock);
                            if (mysqli_stmt_affected_rows($stmtStock) < 1) {
                                $fail = true;
                                mysqli_stmt_close($stmtStock);
                                break;
                            }
                            mysqli_stmt_close($stmtStock);
                        }
                        if ($fail) {
                            mysqli_rollback($conexion);
                            $error = 'No se pudo actualizar el inventario del local.';
                        } else {
                            mysqli_commit($conexion);
                            $ok = true;
                            $totalOk = $totalRounded;
                            $lineasOk = $lines;
                        }
                    }
                }
                }
            }
        }
    }
}

$productos = [];
$combos = [];
$scanMap = [];
$res = mysqli_query(
    $conexion,
    'SELECT p.id, p.nombre, p.precio, p.categoria, p.es_combo, p.combo_detalle, p.codigo_barras, p.imagen_key,
            COALESCE(sl.stock, 0) AS stock
     FROM productos p
     LEFT JOIN stock_local sl ON sl.producto_id = p.id AND sl.local_id = ' . (int) $localId . '
     ORDER BY p.es_combo DESC, p.categoria, p.nombre'
);
if ($res) {
    while ($r = mysqli_fetch_assoc($res)) {
        if ((string) ($r['codigo_barras'] ?? '') !== '') {
            $scanMap[(string) $r['codigo_barras']] = [
                'id' => (int) $r['id'],
                'name' => (string) $r['nombre'],
                'price' => (float) $r['precio'],
            ];
        }
        if ((int) ($r['es_combo'] ?? 0) === 1) {
            $combos[] = $r;
        } else {
            $productos[] = $r;
        }
    }
}

$cola = [];
$qCola = mysqli_query(
    $conexion,
    "SELECT id, total, canal, cliente_ref, cliente_ubicacion, estado_pedido, eta_minutos, created_at
     FROM ventas
     WHERE local_id = {$localId} AND canal IN ('app','delivery') AND estado_pedido <> 'entregado'
     ORDER BY created_at ASC LIMIT 12"
);
if ($qCola) {
    while ($row = mysqli_fetch_assoc($qCola)) {
        $cola[] = $row;
    }
}

$medioLabels = [
    'efectivo' => 'Efectivo',
    'qr_yape' => 'QR Yape',
    'qr_plin' => 'QR Plin',
    'tarjeta' => 'Tarjeta',
];

require __DIR__ . '/inc/header.php';
?>

<?php if ($ok): ?>
    <div class="card pos-receipt" id="comprobante" style="margin-bottom:1rem;border-color:rgba(0,231,184,0.35);">
        <strong>Comprobante · <?php echo htmlspecialchars($localLabel, ENT_QUOTES, 'UTF-8'); ?></strong>
        <p class="muted" style="margin:0.35rem 0 0;">
            Ticket #<?php echo $ventaId; ?> · <?php echo htmlspecialchars(mx_format_soles($totalOk), ENT_QUOTES, 'UTF-8'); ?>
            · <?php echo htmlspecialchars($medioLabels[$medioPago] ?? $medioPago, ENT_QUOTES, 'UTF-8'); ?>
        </p>
        <ul class="receipt-lines">
            <?php foreach ($lineasOk as $ln): ?>
                <li><?php echo htmlspecialchars($ln['name'], ENT_QUOTES, 'UTF-8'); ?> ×<?php echo (int) $ln['qty']; ?> · <?php echo htmlspecialchars(mx_format_soles((float) $ln['sub']), ENT_QUOTES, 'UTF-8'); ?></li>
            <?php endforeach; ?>
        </ul>
        <?php if ($qrRef !== ''): ?>
            <div class="qr-panel" aria-label="Pago QR confirmado">
                <div class="qr-art" role="presentation"></div>
                <div>
                    <div class="qr-label">Pago QR</div>
                    <code class="qr-ref"><?php echo htmlspecialchars($qrRef, ENT_QUOTES, 'UTF-8'); ?></code>
                </div>
            </div>
        <?php endif; ?>
        <button type="button" class="btn btn-secondary" onclick="window.print()">Imprimir comprobante</button>
        <div class="receipt-follow-actions">
            <a class="btn btn-primary" href="<?php echo htmlspecialchars(mx_asset('ventas.php'), ENT_QUOTES, 'UTF-8'); ?>">Nueva venta</a>
            <a class="btn btn-secondary" href="<?php echo htmlspecialchars(mx_asset('ventas.php'), ENT_QUOTES, 'UTF-8'); ?>">Seguir en POS</a>
            <a class="btn btn-secondary subtle" href="<?php echo htmlspecialchars(mx_asset('menu.php'), ENT_QUOTES, 'UTF-8'); ?>">Inicio</a>
        </div>
    </div>
    <script>window.addEventListener('load', function(){ window.print(); });</script>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="card" style="margin-bottom:1rem;border-color:rgba(196,30,74,0.45);">
        <strong>No se completó</strong>
        <p class="muted" style="margin:0.35rem 0 0;"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
    </div>
<?php endif; ?>

<?php if (!$tiendaAbierta): ?>
    <div class="login-alert" role="alert" style="margin-bottom:1rem;">
        <?php echo htmlspecialchars($mensajeTiendaCerrada, ENT_QUOTES, 'UTF-8'); ?>
        <span class="muted" style="display:block;margin-top:0.35rem;font-size:0.85rem;">
            Tiendas <?php echo htmlspecialchars(mx_operacion_horario_tienda_texto(), ENT_QUOTES, 'UTF-8'); ?> · Miércoles sin atención (Lima).
        </span>
    </div>
<?php endif; ?>

<div class="pos-scan-bar">
    <label for="scan-input" class="scan-label">Lector de barras</label>
    <input type="text" id="scan-input" class="scan-input" placeholder="Pasa el producto por el lector" autocomplete="off" autofocus>
    <span class="muted scan-hint">El foco permanece aquí · beep y suma al ticket</span>
</div>

<div class="pos-layout pos-touch">
    <div>
        <?php if (count($cola) > 0): ?>
            <div class="card queue-card" style="margin-bottom:1rem;">
                <h3 style="margin-top:0;">Cola app / delivery</h3>
                <div class="queue-list">
                    <?php foreach ($cola as $p): ?>
                        <div class="queue-item">
                            <div class="queue-meta">
                                <strong>#<?php echo (int) $p['id']; ?></strong>
                                <span class="badge"><?php echo htmlspecialchars((string) $p['canal'], ENT_QUOTES, 'UTF-8'); ?></span>
                                <span class="muted"><?php echo htmlspecialchars((string) $p['estado_pedido'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                            <div class="muted" style="font-size:0.8rem;"><?php echo htmlspecialchars((string) $p['cliente_ubicacion'], ENT_QUOTES, 'UTF-8'); ?></div>
                            <form method="post" class="queue-actions">
                                <input type="hidden" name="pedido_accion" value="1">
                                <input type="hidden" name="venta_id" value="<?php echo (int) $p['id']; ?>">
                                <button type="submit" name="estado_pedido" value="preparando" class="btn btn-secondary">Preparar</button>
                                <button type="submit" name="estado_pedido" value="en_camino" class="btn btn-secondary">En camino</button>
                                <button type="submit" name="estado_pedido" value="entregado" class="btn btn-primary">Entregado</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="page-head" style="margin-bottom:0.75rem;">
            <h2 style="margin:0;font-size:1rem;">Combos táctiles</h2>
            <span class="muted"><?php echo htmlspecialchars($localLabel, ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
        <div class="combo-grid" id="combo-catalog">
            <?php foreach ($combos as $c): ?>
                <article class="combo-card product-card touch-card"
                     data-id="<?php echo (int) $c['id']; ?>"
                     data-name="<?php echo htmlspecialchars($c['nombre'], ENT_QUOTES, 'UTF-8'); ?>"
                     data-price="<?php echo htmlspecialchars((string) $c['precio'], ENT_QUOTES, 'UTF-8'); ?>"
                     data-barcode="<?php echo htmlspecialchars((string) $c['codigo_barras'], ENT_QUOTES, 'UTF-8'); ?>">
                    <?php echo mx_catalog_product_visual_html((string) $c['imagen_key'], 'lg'); ?>
                    <h3 class="combo-title"><?php echo htmlspecialchars($c['nombre'], ENT_QUOTES, 'UTF-8'); ?></h3>
                    <p class="combo-detail"><?php echo htmlspecialchars((string) $c['combo_detalle'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <span class="price"><?php echo htmlspecialchars(mx_format_soles((float) $c['precio']), ENT_QUOTES, 'UTF-8'); ?></span>
                    <button type="button" class="btn btn-primary js-add">+ Combo</button>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="product-grid" id="catalog">
            <?php foreach ($productos as $p): ?>
                <div class="product-card touch-card"
                     data-id="<?php echo (int) $p['id']; ?>"
                     data-name="<?php echo htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8'); ?>"
                     data-price="<?php echo htmlspecialchars((string) $p['precio'], ENT_QUOTES, 'UTF-8'); ?>"
                     data-barcode="<?php echo htmlspecialchars((string) $p['codigo_barras'], ENT_QUOTES, 'UTF-8'); ?>">
                    <?php echo mx_catalog_product_visual_html((string) $p['imagen_key'], 'sm'); ?>
                    <span class="name"><?php echo htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="price"><?php echo htmlspecialchars(mx_format_soles((float) $p['precio']), ENT_QUOTES, 'UTF-8'); ?></span>
                    <button type="button" class="btn btn-secondary js-add">+</button>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="cart-panel card pos-cart">
        <h3 style="margin-top:0;">Ticket</h3>
        <div class="cart-lines" id="cart-lines"></div>
        <div class="cart-total"><span>Total</span><span id="cart-total">S/ 0.00</span></div>
        <form method="post" id="pos-form" class="pos-form">
            <select name="canal" id="pos-canal">
                <option value="mostrador">Mostrador</option>
                <option value="delivery">Delivery</option>
            </select>
            <div class="pos-pay-options">
                <label class="pay-chip"><input type="radio" name="medio_pago" value="efectivo" checked> Efectivo</label>
                <label class="pay-chip"><input type="radio" name="medio_pago" value="qr_yape"> Yape</label>
                <label class="pay-chip"><input type="radio" name="medio_pago" value="qr_plin"> Plin</label>
                <label class="pay-chip"><input type="radio" name="medio_pago" value="tarjeta"> Tarjeta</label>
            </div>
            <input type="text" name="cliente_ref" placeholder="Cliente (opcional)">
            <input type="text" name="cliente_ubicacion" id="cliente_ubicacion" placeholder="Ubicación delivery">
            <input type="hidden" name="cart_json" id="cart_json" value="[]">
            <input type="hidden" name="checkout" value="1">
            <button type="submit" class="btn btn-primary btn-xl" id="pos-cobrar"<?php echo $tiendaAbierta ? '' : ' disabled'; ?>>Cobrar</button>
        </form>
    </div>
</div>

<script>
(function(){
  var TIENDA_ABIERTA = <?php echo $tiendaAbierta ? 'true' : 'false'; ?>;
  var cart = [];
  var scanMap = <?php echo json_encode($scanMap, JSON_UNESCAPED_UNICODE); ?>;
  var posForm = document.getElementById('pos-form');
  var linesEl = document.getElementById('cart-lines');
  var totalEl = document.getElementById('cart-total');
  var hidden = document.getElementById('cart_json');
  var scanInput = document.getElementById('scan-input');
  function money(n){ return 'S/ ' + n.toFixed(2); }
  function findLine(id){ return cart.find(function(l){ return l.id===id; }); }
  function addItem(id, name, price){
    var line = findLine(id);
    if (line) line.qty += 1;
    else cart.push({id:id, name:name, price:price, qty:1});
    render();
  }
  function render(){
    linesEl.innerHTML = '';
    var total = 0;
    cart.forEach(function(l){
      total += l.qty * l.price;
      var row = document.createElement('div');
      row.className = 'cart-line';
      row.innerHTML = '<span>'+l.name+' ×'+l.qty+'</span><span>'+money(l.qty*l.price)+'</span>';
      linesEl.appendChild(row);
    });
    totalEl.textContent = money(total);
    hidden.value = JSON.stringify(cart);
  }
  function bindAdd(root){
    root.addEventListener('click', function(e){
      var btn = e.target.closest('.js-add');
      if (!btn) return;
      var card = btn.closest('.product-card');
      addItem(
        parseInt(card.getAttribute('data-id'),10),
        card.getAttribute('data-name'),
        parseFloat(card.getAttribute('data-price'))
      );
    });
  }
  bindAdd(document.getElementById('catalog'));
  bindAdd(document.getElementById('combo-catalog'));
  scanInput.addEventListener('keydown', function(e){
    if (e.key !== 'Enter') return;
    e.preventDefault();
    var code = scanInput.value.trim();
    scanInput.value = '';
    if (!code) return;
    if (scanMap[code]) {
      var p = scanMap[code];
      addItem(p.id, p.name, p.price);
    }
  });
  document.addEventListener('click', function(){ scanInput.focus(); });
  if (posForm) {
    posForm.addEventListener('submit', function(e){
      if (!TIENDA_ABIERTA) {
        e.preventDefault();
        alert('Tienda cerrada. Horario 9:00–23:00. Miércoles sin atención.');
      } else if (cart.length === 0) {
        e.preventDefault();
        alert('Agrega productos al ticket.');
      }
    });
  }
  render();
  scanInput.focus();
})();
</script>

<?php require __DIR__ . '/inc/footer.php'; ?>
