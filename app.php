<?php

declare(strict_types=1);

require_once __DIR__ . '/inc/init.php';
mx_require_roles(['Cliente']);

$pageTitle = 'Delivery';
$navActive = 'app';
$mxClienteLayout = true;

$localId = mx_local_id();
$error = '';
$ok = false;
$ventaId = 0;
$totalOk = 0.0;
$etaMin = 0;
$qrRef = '';
$medioPago = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout'])) {
    $localId = (int) ($_POST['local_id'] ?? $localId);
    $_SESSION['local_id'] = $localId;
    $medioPago = (string) ($_POST['medio_pago'] ?? 'qr_yape');
    if (!in_array($medioPago, ['qr_yape', 'qr_plin', 'tarjeta'], true)) {
        $medioPago = 'qr_yape';
    }
    $pagoConfirmado = (string) ($_POST['pago_confirmado'] ?? '') === '1';
    $clienteRef = trim((string) ($_POST['cliente_ref'] ?? mx_user()));
    $clienteUbicacion = trim((string) ($_POST['cliente_ubicacion'] ?? ''));
    $raw = $_POST['cart_json'] ?? '[]';
    $cart = json_decode((string) $raw, true);
    if (!is_array($cart) || count($cart) === 0) {
        $error = 'Agrega productos al pedido.';
    } elseif ($clienteUbicacion === '') {
        $error = 'Indica tu ubicación para el delivery.';
    } elseif (!$pagoConfirmado) {
        $error = 'Confirma el pago antes de enviar el pedido. En delivery no hay vuelta atrás.';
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
                    $error = 'Sin stock en la sede elegida para: ' . $ln['name'];
                    break;
                }
            }
            if ($error === '') {
                $etaMin = mx_eta_minutos('app', $clienteUbicacion);
                $qrRef = str_starts_with($medioPago, 'qr_') ? mx_generar_ref_qr($medioPago) : mx_generar_ref_qr('tarjeta');
                $canal = 'app';
                $estadoPago = 'pagado';
                $estadoPedido = 'nuevo';
                mysqli_begin_transaction($conexion);
                $stmt = mysqli_prepare(
                    $conexion,
                    'INSERT INTO ventas (total, usuario, canal, local_id, medio_pago, qr_referencia, eta_minutos, cliente_ref, cliente_ubicacion, estado_pago, estado_pedido)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?)'
                );
                if (!$stmt) {
                    mysqli_rollback($conexion);
                    $error = 'No se pudo registrar el pedido.';
                } else {
                    $totalRounded = round($total, 2);
                    $escUser = mx_user();
                    mysqli_stmt_bind_param(
                        $stmt,
                        'dssississss',
                        $totalRounded,
                        $escUser,
                        $canal,
                        $localId,
                        $medioPago,
                        $qrRef,
                        $etaMin,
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
                        $error = 'No se pudo registrar el pedido.';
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
                            $error = 'No se pudo actualizar el inventario.';
                        } else {
                            mysqli_commit($conexion);
                            $ok = true;
                            $totalOk = $totalRounded;
                        }
                    }
                }
            }
        }
    }
}

$combos = [];
$productos = [];
$res = mysqli_query(
    $conexion,
    'SELECT p.id, p.nombre, p.precio, p.categoria, p.es_combo, p.combo_detalle, p.imagen_key,
            COALESCE(sl.stock, 0) AS stock
     FROM productos p
     LEFT JOIN stock_local sl ON sl.producto_id = p.id AND sl.local_id = ' . (int) $localId . '
     ORDER BY p.es_combo DESC, p.categoria, p.nombre'
);
if ($res) {
    while ($r = mysqli_fetch_assoc($res)) {
        if ((int) ($r['es_combo'] ?? 0) === 1) {
            $combos[] = $r;
        } else {
            $productos[] = $r;
        }
    }
}

require __DIR__ . '/inc/header.php';
?>

<?php if ($ok): ?>
    <div class="card pos-receipt app-order-locked" style="margin-bottom:1rem;border-color:rgba(0,231,184,0.35);">
        <strong>Pedido confirmado y pagado</strong>
        <p class="muted" style="margin:0.35rem 0 0;">
            #<?php echo $ventaId; ?> · <?php echo htmlspecialchars(mx_format_soles($totalOk), ENT_QUOTES, 'UTF-8'); ?>
            · ETA <?php echo (int) $etaMin; ?> min · <?php echo htmlspecialchars(mx_local_label($conexion), ENT_QUOTES, 'UTF-8'); ?>
        </p>
        <p class="app-pay-lock-note">El pago quedó registrado. No hay vuelta atrás ni cancelación desde la app.</p>
        <?php if ($qrRef !== ''): ?>
            <div class="qr-panel" aria-label="Pago registrado">
                <div class="qr-art" role="presentation"></div>
                <div>
                    <div class="qr-label">Referencia de pago</div>
                    <code class="qr-ref"><?php echo htmlspecialchars($qrRef, ENT_QUOTES, 'UTF-8'); ?></code>
                </div>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="card" style="margin-bottom:1rem;border-color:rgba(196,30,74,0.45);">
        <strong>No se completó</strong>
        <p class="muted" style="margin:0.35rem 0 0;"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
    </div>
<?php endif; ?>

<?php if (!$ok): ?>
<div class="app-client-hero">
    <h2>Delivery Maxxi</h2>
    <p>Elige la sede más cercana. El pago es antes del pedido y no admite reversa.</p>
</div>

<form method="get" class="app-local-pick" action="<?php echo htmlspecialchars(mx_asset('app.php'), ENT_QUOTES, 'UTF-8'); ?>">
    <label for="mx_local">Sede</label>
    <select id="mx_local" name="mx_local" onchange="this.form.submit()">
        <?php foreach (mx_locales($conexion) as $loc): ?>
            <option value="<?php echo (int) $loc['id']; ?>"<?php echo (int) $loc['id'] === $localId ? ' selected' : ''; ?>>
                <?php echo htmlspecialchars((string) $loc['nombre'], ENT_QUOTES, 'UTF-8'); ?>
            </option>
        <?php endforeach; ?>
    </select>
</form>

<section class="app-combo-panel card">
    <div class="app-section-head">
        <h3>Combos express</h3>
        <span class="muted">Panel destacado · <?php echo htmlspecialchars(mx_local_label($conexion), ENT_QUOTES, 'UTF-8'); ?></span>
    </div>
    <div class="combo-grid app-combo-grid" id="app-combos">
        <?php foreach ($combos as $c): ?>
            <?php $icon = mx_prod_icon((string) $c['imagen_key']); ?>
            <article class="combo-card product-card touch-card"
                 data-id="<?php echo (int) $c['id']; ?>"
                 data-name="<?php echo htmlspecialchars($c['nombre'], ENT_QUOTES, 'UTF-8'); ?>"
                 data-price="<?php echo htmlspecialchars((string) $c['precio'], ENT_QUOTES, 'UTF-8'); ?>">
                <div class="prod-visual prod-visual-lg prod-<?php echo htmlspecialchars((string) $c['imagen_key'], ENT_QUOTES, 'UTF-8'); ?>" data-icon="<?php echo htmlspecialchars($icon, ENT_QUOTES, 'UTF-8'); ?>" aria-hidden="true"></div>
                <h3 class="combo-title"><?php echo htmlspecialchars($c['nombre'], ENT_QUOTES, 'UTF-8'); ?></h3>
                <p class="combo-detail"><?php echo htmlspecialchars((string) $c['combo_detalle'], ENT_QUOTES, 'UTF-8'); ?></p>
                <span class="price"><?php echo htmlspecialchars(mx_format_soles((float) $c['precio']), ENT_QUOTES, 'UTF-8'); ?></span>
                <span class="stock">Stock: <?php echo (int) $c['stock']; ?></span>
                <button type="button" class="btn btn-primary js-add" style="width:100%;">Agregar</button>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section class="app-product-section">
    <div class="app-section-head">
        <h3>Productos</h3>
        <span class="muted">Guía visual compacta</span>
    </div>
    <div class="product-grid app-product-grid" id="app-catalog">
        <?php foreach ($productos as $p): ?>
            <?php $icon = mx_prod_icon((string) $p['imagen_key']); ?>
            <div class="product-card touch-card app-product-card"
                 data-id="<?php echo (int) $p['id']; ?>"
                 data-name="<?php echo htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8'); ?>"
                 data-price="<?php echo htmlspecialchars((string) $p['precio'], ENT_QUOTES, 'UTF-8'); ?>">
                <div class="prod-visual prod-visual-sm prod-<?php echo htmlspecialchars((string) $p['imagen_key'], ENT_QUOTES, 'UTF-8'); ?>" data-icon="<?php echo htmlspecialchars($icon, ENT_QUOTES, 'UTF-8'); ?>" aria-hidden="true"></div>
                <span class="name"><?php echo htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8'); ?></span>
                <span class="price"><?php echo htmlspecialchars(mx_format_soles((float) $p['precio']), ENT_QUOTES, 'UTF-8'); ?></span>
                <button type="button" class="btn btn-secondary js-add" style="width:100%;">Agregar</button>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<div class="cart-panel card app-cart">
    <h3>Tu pedido</h3>
    <div class="cart-lines" id="cart-lines"></div>
    <div class="cart-total"><span>Total</span><span id="cart-total">S/ 0.00</span></div>
    <form method="post" id="app-form" class="pos-form">
        <input type="hidden" name="local_id" value="<?php echo (int) $localId; ?>">
        <label class="muted" for="cliente_ubicacion">Ubicación</label>
        <input type="text" name="cliente_ubicacion" id="cliente_ubicacion" placeholder="Distrito y referencia" required>
        <p class="app-pay-policy">Delivery solo con pago anticipado (Yape, Plin o tarjeta). Sin efectivo.</p>
        <div class="pos-pay-options" id="app-pay-methods">
            <label class="pay-chip"><input type="radio" name="medio_pago" value="qr_yape" checked> Yape</label>
            <label class="pay-chip"><input type="radio" name="medio_pago" value="qr_plin"> Plin</label>
            <label class="pay-chip"><input type="radio" name="medio_pago" value="tarjeta"> Tarjeta</label>
        </div>
        <div class="app-pay-panel is-hidden" id="app-pay-panel" hidden>
            <p class="app-pay-panel-title">Paga primero</p>
            <p class="muted app-pay-panel-total">Monto a pagar: <strong id="app-pay-total">S/ 0.00</strong></p>
            <div class="qr-panel" aria-label="Instrucciones de pago">
                <div class="qr-art" role="presentation"></div>
                <div>
                    <div class="qr-label">Escanea y paga antes de confirmar</div>
                    <p class="muted" style="margin:0.35rem 0 0;font-size:0.8rem;">Usa el medio elegido. El pedido solo se envía después de validar el pago.</p>
                </div>
            </div>
            <label class="pay-confirm">
                <input type="checkbox" id="pago_confirmado_chk" name="pago_confirmado_chk" value="1">
                Confirmo que ya realicé el pago. Entiendo que no hay vuelta atrás.
            </label>
        </div>
        <input type="hidden" name="pago_confirmado" id="pago_confirmado" value="0">
        <input type="hidden" name="cart_json" id="cart_json" value="[]">
        <input type="hidden" name="checkout" value="1">
        <button type="button" class="btn btn-secondary" id="app-pay-open" style="width:100%;">Ir al pago</button>
        <button type="submit" class="btn btn-primary is-hidden" id="app-pay-submit" style="width:100%;" hidden>Confirmar pago y pedir</button>
    </form>
</div>

<script>
(function(){
  var cart = [];
  var linesEl = document.getElementById('cart-lines');
  var totalEl = document.getElementById('cart-total');
  var hidden = document.getElementById('cart_json');
  var form = document.getElementById('app-form');
  var ubicacion = document.getElementById('cliente_ubicacion');
  var payPanel = document.getElementById('app-pay-panel');
  var payOpen = document.getElementById('app-pay-open');
  var paySubmit = document.getElementById('app-pay-submit');
  var payTotal = document.getElementById('app-pay-total');
  var pagoConfirmado = document.getElementById('pago_confirmado');
  var pagoConfirmadoChk = document.getElementById('pago_confirmado_chk');
  function money(n){ return 'S/ ' + n.toFixed(2); }
  function cartTotal(){
    return cart.reduce(function(sum, l){ return sum + l.qty * l.price; }, 0);
  }
  function findLine(id){ return cart.find(function(l){ return l.id===id; }); }
  function render(){
    linesEl.innerHTML = '';
    var total = cartTotal();
    cart.forEach(function(l){
      var row = document.createElement('div');
      row.className = 'cart-line';
      row.innerHTML = '<span>'+l.name+' ×'+l.qty+'</span><span>'+money(l.qty*l.price)+'</span>';
      linesEl.appendChild(row);
    });
    totalEl.textContent = money(total);
    payTotal.textContent = money(total);
    hidden.value = JSON.stringify(cart);
    if (cart.length === 0) {
      payPanel.hidden = true;
      payPanel.classList.add('is-hidden');
      paySubmit.hidden = true;
      paySubmit.classList.add('is-hidden');
      payOpen.hidden = false;
      payOpen.classList.remove('is-hidden');
      pagoConfirmado.value = '0';
      if (pagoConfirmadoChk) pagoConfirmadoChk.checked = false;
    }
  }
  function bindAdd(root){
    root.addEventListener('click', function(e){
      var btn = e.target.closest('.js-add');
      if (!btn) return;
      var card = btn.closest('.product-card');
      var id = parseInt(card.getAttribute('data-id'),10);
      var name = card.getAttribute('data-name');
      var price = parseFloat(card.getAttribute('data-price'));
      var line = findLine(id);
      if (line) line.qty += 1; else cart.push({id:id,name:name,price:price,qty:1});
      render();
    });
  }
  bindAdd(document.getElementById('app-combos'));
  bindAdd(document.getElementById('app-catalog'));
  payOpen.addEventListener('click', function(){
    if (cart.length === 0) {
      alert('Agrega productos al pedido.');
      return;
    }
    if (!ubicacion.value.trim()) {
      ubicacion.focus();
      alert('Indica tu ubicación para el delivery.');
      return;
    }
    payPanel.hidden = false;
    payPanel.classList.remove('is-hidden');
    payOpen.hidden = true;
    payOpen.classList.add('is-hidden');
    paySubmit.hidden = false;
    paySubmit.classList.remove('is-hidden');
    payPanel.scrollIntoView({behavior:'smooth', block:'nearest'});
  });
  form.addEventListener('submit', function(e){
    if (cart.length === 0) {
      e.preventDefault();
      alert('Agrega productos al pedido.');
      return;
    }
    if (!ubicacion.value.trim()) {
      e.preventDefault();
      ubicacion.focus();
      alert('Indica tu ubicación para el delivery.');
      return;
    }
    if (payPanel.hidden) {
      e.preventDefault();
      payOpen.click();
      return;
    }
    if (!pagoConfirmadoChk || !pagoConfirmadoChk.checked) {
      e.preventDefault();
      alert('Confirma que ya realizaste el pago. En delivery no hay vuelta atrás.');
      return;
    }
    pagoConfirmado.value = '1';
  });
  render();
})();
</script>
<?php endif; ?>

<?php require __DIR__ . '/inc/footer.php'; ?>
