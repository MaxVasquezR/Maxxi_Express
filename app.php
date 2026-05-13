<?php

declare(strict_types=1);

require_once __DIR__ . '/inc/init.php';
require_once __DIR__ . '/inc/app_order.php';
require_once __DIR__ . '/inc/mercadopago.php';
mx_require_roles(['Cliente']);
mx_require_cliente_perfil($conexion);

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
$appDireccionExito = '';
if (isset($_GET['err']) && is_string($_GET['err']) && $_GET['err'] !== '') {
    $e = rawurldecode($_GET['err']);
    $error = $e === 'mpdatos' ? 'Datos incompletos para el pago.' : (strlen($e) < 200 ? $e : 'Error.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout'])) {
    $rawLat = trim((string) ($_POST['delivery_lat'] ?? ''));
    $rawLng = trim((string) ($_POST['delivery_lng'] ?? ''));
    $lat = $rawLat === '' ? null : (float) $rawLat;
    $lng = $rawLng === '' ? null : (float) $rawLng;
    if ($lat === null && $lng === null && isset($_SESSION['mx_cliente_geo_lat'], $_SESSION['mx_cliente_geo_lng'])) {
        $lat = (float) $_SESSION['mx_cliente_geo_lat'];
        $lng = (float) $_SESSION['mx_cliente_geo_lng'];
    }
    $clienteUbicacion = trim((string) ($_POST['cliente_ubicacion'] ?? ''));
    $localId = mx_resolve_app_delivery_local_id($conexion, $lat, $lng, $clienteUbicacion);
    $_SESSION['local_id'] = $localId;
    $medioPago = (string) ($_POST['medio_pago'] ?? 'qr_yape');
    if (!in_array($medioPago, ['qr_yape', 'qr_plin', 'tarjeta'], true)) {
        $medioPago = 'qr_yape';
    }
    $pagoConfirmado = (string) ($_POST['pago_confirmado'] ?? '') === '1';
    $clienteRef = trim((string) ($_POST['cliente_ref'] ?? mx_user()));
    $raw = $_POST['cart_json'] ?? '[]';
    $cart = json_decode((string) $raw, true);
    if (!is_array($cart) || count($cart) === 0) {
        $error = 'Carrito vacío.';
    } elseif ($clienteUbicacion === '') {
        $error = 'Indique dirección de entrega.';
    } elseif (!$pagoConfirmado) {
        $error = 'Confirme el pago.';
    } else {
        $val = mx_app_validar_carrito($conexion, $cart, $localId);
        if (!$val['ok']) {
            $error = (string) ($val['error'] ?? 'Carrito no válido.');
        } else {
            $res = mx_app_crear_venta(
                $conexion,
                mx_user(),
                $localId,
                $clienteUbicacion,
                $clienteRef,
                $medioPago,
                $val['lines'],
                'app'
            );
            if ($res['ok']) {
                $ok = true;
                $ventaId = (int) $res['venta_id'];
                $totalOk = (float) $res['total'];
                $etaMin = (int) ($res['eta'] ?? 0);
                $qrRef = (string) ($res['qr_ref'] ?? '');
                $appDireccionExito = $clienteUbicacion;
                unset($_SESSION['mx_cliente_direccion_comprobante'], $_SESSION['mx_cliente_geo_lat'], $_SESSION['mx_cliente_geo_lng']);
            } else {
                $error = (string) ($res['error'] ?? 'Error al registrar.');
            }
        }
    }
}

$mpEnabled = mx_mp_access_token() !== null;

$combos = [];
$productos = [];
$res = mysqli_query(
    $conexion,
    'SELECT p.id, p.nombre, p.precio, p.categoria, p.es_combo, p.combo_detalle, p.imagen_key, p.descripcion,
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

$storesForJs = [];
foreach (mx_locales($conexion) as $loc) {
    $code = (string) ($loc['codigo'] ?? '');
    $g = mx_local_geo_by_codigo()[$code] ?? null;
    if ($g !== null) {
        $storesForJs[] = [
            'id' => (int) $loc['id'],
            'nombre' => (string) $loc['nombre'],
            'lat' => $g['lat'],
            'lng' => $g['lng'],
        ];
    }
}

$prefillGeoLat = isset($_SESSION['mx_cliente_geo_lat']) ? (string) (float) $_SESSION['mx_cliente_geo_lat'] : '';
$prefillGeoLng = isset($_SESSION['mx_cliente_geo_lng']) ? (string) (float) $_SESSION['mx_cliente_geo_lng'] : '';
$prefillUbicacion = isset($_SESSION['mx_cliente_direccion_comprobante']) ? trim((string) $_SESSION['mx_cliente_direccion_comprobante']) : '';

require __DIR__ . '/inc/header.php';
?>

<?php if ($ok): ?>
    <script>try { localStorage.removeItem(<?php echo json_encode('mx_app_cart_' . mx_user(), JSON_UNESCAPED_UNICODE); ?>); } catch (e) {}</script>
    <div class="card pos-receipt app-order-locked" style="margin-bottom:1rem;border-color:rgba(0,231,184,0.35);">
        <strong>Pedido registrado</strong>
        <p class="muted" style="margin:0.35rem 0 0;">
            #<?php echo $ventaId; ?> · <?php echo htmlspecialchars(mx_format_soles($totalOk), ENT_QUOTES, 'UTF-8'); ?>
            · ETA <?php echo (int) $etaMin; ?> min · <?php echo htmlspecialchars(mx_local_label($conexion), ENT_QUOTES, 'UTF-8'); ?>
        </p>
        <?php if ($appDireccionExito !== ''): ?>
            <p class="app-comprobante-exito" style="margin:0.65rem 0 0;"><span class="muted">Entrega</span><br><strong><?php echo htmlspecialchars($appDireccionExito, ENT_QUOTES, 'UTF-8'); ?></strong></p>
        <?php endif; ?>
        <?php if ($qrRef !== ''): ?>
            <div class="qr-panel" aria-label="Referencia">
                <div class="qr-art" role="presentation"></div>
                <div>
                    <div class="qr-label">Referencia</div>
                    <code class="qr-ref"><?php echo htmlspecialchars($qrRef, ENT_QUOTES, 'UTF-8'); ?></code>
                </div>
            </div>
        <?php endif; ?>
        <div class="receipt-follow-actions receipt-follow-actions--app">
            <a class="btn btn-primary" href="<?php echo htmlspecialchars(mx_asset('app.php'), ENT_QUOTES, 'UTF-8'); ?>">Nuevo pedido</a>
            <a class="btn btn-secondary" href="<?php echo htmlspecialchars(mx_asset('mis_pedidos.php'), ENT_QUOTES, 'UTF-8'); ?>">Historial</a>
            <a class="btn btn-secondary subtle" href="<?php echo htmlspecialchars(mx_asset('salir.php'), ENT_QUOTES, 'UTF-8'); ?>">Salir</a>
        </div>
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
    <h2>Delivery</h2>
    <p class="muted">Sede según dirección de entrega. Dirección = comprobante.</p>
</div>

<form method="post" id="app-form" class="pos-form app-checkout-flow" action="">

<div class="card app-delivery-card">
    <h3 class="app-delivery-title">Entrega</h3>
    <p class="muted app-delivery-hint">GPS o dirección escrita. Vista previa = texto de comprobante.</p>
    <input type="hidden" name="delivery_lat" id="delivery_lat" value="<?php echo htmlspecialchars($prefillGeoLat, ENT_QUOTES, 'UTF-8'); ?>">
    <input type="hidden" name="delivery_lng" id="delivery_lng" value="<?php echo htmlspecialchars($prefillGeoLng, ENT_QUOTES, 'UTF-8'); ?>">
    <div class="app-delivery-actions">
        <button type="button" class="btn btn-primary" id="app-btn-geo">Usar mi ubicación</button>
        <span class="muted app-geo-status" id="app-geo-status" aria-live="polite"></span>
    </div>
    <label class="muted" for="cliente_ubicacion" style="display:block;margin-top:0.75rem;">Dirección de entrega y comprobante</label>
    <textarea name="cliente_ubicacion" id="cliente_ubicacion" rows="3" class="app-ubicacion-input" placeholder="Distrito, calle, número y referencia (puede ser distinto a donde estás tú)" required><?php echo htmlspecialchars($prefillUbicacion, ENT_QUOTES, 'UTF-8'); ?></textarea>
    <div class="app-comprobante-boc" role="region" aria-label="Vista comprobante">
        <div class="app-comprobante-boc-title">Vista comprobante</div>
        <p id="app-comprobante-preview-line" class="app-comprobante-preview-text"></p>
    </div>
    <p class="app-sede-asignada">
        <span class="muted">Sede:</span>
        <strong><?php echo htmlspecialchars(mx_local_label($conexion), ENT_QUOTES, 'UTF-8'); ?></strong>
    </p>
</div>

<section class="app-combo-panel card">
    <div class="app-section-head">
        <h3>Combos</h3>
        <span class="muted"><?php echo htmlspecialchars(mx_local_label($conexion), ENT_QUOTES, 'UTF-8'); ?></span>
    </div>
    <div class="combo-grid app-combo-grid" id="app-combos">
        <?php foreach ($combos as $c): ?>
            <?php
            $icon = mx_prod_icon((string) $c['imagen_key']);
            $imgUrl = mx_catalog_image_url((string) $c['imagen_key']);
            $detTxt = trim((string) ($c['descripcion'] ?? '')) !== '' ? (string) $c['descripcion'] : (string) ($c['combo_detalle'] ?? '');
            ?>
            <article class="combo-card product-card touch-card js-prod-card"
                 data-id="<?php echo (int) $c['id']; ?>"
                 data-name="<?php echo htmlspecialchars($c['nombre'], ENT_QUOTES, 'UTF-8'); ?>"
                 data-price="<?php echo htmlspecialchars((string) $c['precio'], ENT_QUOTES, 'UTF-8'); ?>"
                 data-detail="<?php echo htmlspecialchars($detTxt, ENT_QUOTES, 'UTF-8'); ?>"
                 data-img="<?php echo htmlspecialchars((string) ($imgUrl ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                <?php if ($imgUrl): ?>
                    <img class="prod-photo" src="<?php echo htmlspecialchars($imgUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="" loading="lazy" width="220" height="140">
                <?php else: ?>
                    <div class="prod-visual prod-visual-lg prod-<?php echo htmlspecialchars((string) $c['imagen_key'], ENT_QUOTES, 'UTF-8'); ?>" data-icon="<?php echo htmlspecialchars($icon, ENT_QUOTES, 'UTF-8'); ?>" aria-hidden="true"></div>
                <?php endif; ?>
                <h3 class="combo-title"><?php echo htmlspecialchars($c['nombre'], ENT_QUOTES, 'UTF-8'); ?></h3>
                <p class="combo-detail"><?php echo htmlspecialchars((string) $c['combo_detalle'], ENT_QUOTES, 'UTF-8'); ?></p>
                <span class="price"><?php echo htmlspecialchars(mx_format_soles((float) $c['precio']), ENT_QUOTES, 'UTF-8'); ?></span>
                <span class="stock">Stock <?php echo (int) $c['stock']; ?></span>
                <div class="app-card-actions">
                    <button type="button" class="btn btn-secondary js-detail">Detalle</button>
                    <button type="button" class="btn btn-primary js-add">Agregar</button>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section class="app-product-section">
    <div class="app-section-head">
        <h3>Catálogo</h3>
    </div>
    <div class="product-grid app-product-grid" id="app-catalog">
        <?php foreach ($productos as $p): ?>
            <?php
            $icon = mx_prod_icon((string) $p['imagen_key']);
            $imgUrl = mx_catalog_image_url((string) $p['imagen_key']);
            $detTxt = trim((string) ($p['descripcion'] ?? ''));
            ?>
            <div class="product-card touch-card app-product-card js-prod-card"
                 data-id="<?php echo (int) $p['id']; ?>"
                 data-name="<?php echo htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8'); ?>"
                 data-price="<?php echo htmlspecialchars((string) $p['precio'], ENT_QUOTES, 'UTF-8'); ?>"
                 data-detail="<?php echo htmlspecialchars($detTxt, ENT_QUOTES, 'UTF-8'); ?>"
                 data-img="<?php echo htmlspecialchars((string) ($imgUrl ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                <?php if ($imgUrl): ?>
                    <img class="prod-photo prod-photo-sm" src="<?php echo htmlspecialchars($imgUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="" loading="lazy" width="108" height="72">
                <?php else: ?>
                    <div class="prod-visual prod-visual-sm prod-<?php echo htmlspecialchars((string) $p['imagen_key'], ENT_QUOTES, 'UTF-8'); ?>" data-icon="<?php echo htmlspecialchars($icon, ENT_QUOTES, 'UTF-8'); ?>" aria-hidden="true"></div>
                <?php endif; ?>
                <span class="name"><?php echo htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8'); ?></span>
                <span class="price"><?php echo htmlspecialchars(mx_format_soles((float) $p['precio']), ENT_QUOTES, 'UTF-8'); ?></span>
                <div class="app-card-actions">
                    <button type="button" class="btn btn-secondary js-detail">Detalle</button>
                    <button type="button" class="btn btn-secondary js-add">+</button>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<div class="cart-panel card app-cart">
    <h3>Pedido</h3>
    <div class="cart-lines" id="cart-lines"></div>
    <div class="cart-total"><span>Total</span><span id="cart-total">S/ 0.00</span></div>
        <p class="muted" style="margin:0;font-size:0.82rem;">Pago anticipado. Sin efectivo.</p>
        <div class="pos-pay-options" id="app-pay-methods" style="margin-top:0.5rem;">
            <label class="pay-chip"><input type="radio" name="medio_pago" value="qr_yape" checked> Yape</label>
            <label class="pay-chip"><input type="radio" name="medio_pago" value="qr_plin"> Plin</label>
            <label class="pay-chip"><input type="radio" name="medio_pago" value="tarjeta"> Tarjeta</label>
        </div>
        <div class="app-pay-panel is-hidden" id="app-pay-panel" hidden>
            <p class="app-pay-panel-title">Pago</p>
            <p class="muted app-pay-panel-total">Total <strong id="app-pay-total">S/ 0.00</strong></p>
            <p class="muted app-pay-direccion-resumen" id="app-pay-direccion-resumen" style="margin:0.5rem 0 0;font-size:0.85rem;line-height:1.35;"></p>
            <?php if ($mpEnabled): ?>
            <button type="button" class="btn btn-primary" id="app-mp-pay" style="width:100%;margin-bottom:0.5rem;">Mercado Pago</button>
            <p class="muted" style="font-size:0.75rem;margin:0 0 0.5rem;">Sandbox / producción según credencial en .env</p>
            <?php endif; ?>
            <div class="qr-panel" aria-label="QR">
                <div class="qr-art" role="presentation"></div>
                <div>
                    <div class="qr-label">QR</div>
                    <p class="muted" style="margin:0.35rem 0 0;font-size:0.8rem;">Pague y marque confirmación abajo (modo manual).</p>
                </div>
            </div>
            <label class="pay-confirm">
                <input type="checkbox" id="pago_confirmado_chk" name="pago_confirmado_chk" value="1">
                Pago realizado (confirmación manual)
            </label>
        </div>
        <input type="hidden" name="pago_confirmado" id="pago_confirmado" value="0">
        <input type="hidden" name="cart_json" id="cart_json" value="[]">
        <input type="hidden" name="checkout" value="1">
        <button type="button" class="btn btn-secondary" id="app-pay-open" style="width:100%;">Continuar</button>
        <button type="submit" class="btn btn-primary is-hidden" id="app-pay-submit" style="width:100%;" hidden>Confirmar pedido</button>
</div>

<div class="app-cart-dock" id="app-cart-dock" hidden>
    <button type="button" class="app-cart-dock-btn" id="app-cart-dock-toggle" aria-expanded="false">
        <span id="app-cart-dock-count">0</span> · <span id="app-cart-dock-sum">S/ 0.00</span>
    </button>
    <div class="app-cart-dock-panel" id="app-cart-dock-panel" hidden></div>
</div>

<div class="mx-modal" id="mx-prod-modal" hidden aria-modal="true" role="dialog">
    <div class="mx-modal-backdrop" id="mx-prod-modal-bg"></div>
    <div class="mx-modal-card">
        <button type="button" class="mx-modal-close" id="mx-prod-modal-x" aria-label="Cerrar">×</button>
        <img id="mx-prod-modal-img" alt="" class="mx-modal-img" hidden>
        <h3 id="mx-prod-modal-title" style="margin:0.5rem 0 0.25rem;"></h3>
        <p id="mx-prod-modal-price" class="price" style="margin:0;"></p>
        <p id="mx-prod-modal-desc" class="muted" style="margin:0.75rem 0;font-size:0.9rem;line-height:1.4;"></p>
        <button type="button" class="btn btn-primary" id="mx-prod-modal-add">Agregar al pedido</button>
    </div>
</div>

</form>

<script>
(function(){
  var STORES = <?php echo json_encode($storesForJs, JSON_UNESCAPED_UNICODE); ?>;
  var APP_URL = <?php echo json_encode(mx_asset('app.php'), JSON_UNESCAPED_UNICODE); ?>;
  var MP_START = <?php echo json_encode(mx_asset('app_mp_start.php'), JSON_UNESCAPED_UNICODE); ?>;
  var LS_KEY = <?php echo json_encode('mx_app_cart_' . mx_user(), JSON_UNESCAPED_UNICODE); ?>;
  var cart = [];
  try {
    var bak = sessionStorage.getItem('mx_app_cart_bak');
    if (bak) {
      var parsed = JSON.parse(bak);
      if (Array.isArray(parsed)) { cart = parsed; }
      sessionStorage.removeItem('mx_app_cart_bak');
    } else {
      var lsRaw = localStorage.getItem(LS_KEY);
      if (lsRaw) {
        var lsParsed = JSON.parse(lsRaw);
        if (Array.isArray(lsParsed)) { cart = lsParsed; }
      }
    }
  } catch (e) {}
  var linesEl = document.getElementById('cart-lines');
  var totalEl = document.getElementById('cart-total');
  var hidden = document.getElementById('cart_json');
  var form = document.getElementById('app-form');
  var ubicacion = document.getElementById('cliente_ubicacion');
  var deliveryLat = document.getElementById('delivery_lat');
  var deliveryLng = document.getElementById('delivery_lng');
  var geoStatus = document.getElementById('app-geo-status');
  var btnGeo = document.getElementById('app-btn-geo');
  var payPanel = document.getElementById('app-pay-panel');
  var payOpen = document.getElementById('app-pay-open');
  var paySubmit = document.getElementById('app-pay-submit');
  var payTotal = document.getElementById('app-pay-total');
  var pagoConfirmado = document.getElementById('pago_confirmado');
  var pagoConfirmadoChk = document.getElementById('pago_confirmado_chk');
  var comprobanteLine = document.getElementById('app-comprobante-preview-line');
  var payDirResumen = document.getElementById('app-pay-direccion-resumen');
  var dock = document.getElementById('app-cart-dock');
  var dockToggle = document.getElementById('app-cart-dock-toggle');
  var dockPanel = document.getElementById('app-cart-dock-panel');
  var dockCount = document.getElementById('app-cart-dock-count');
  var dockSum = document.getElementById('app-cart-dock-sum');
  var modal = document.getElementById('mx-prod-modal');
  var modalBg = document.getElementById('mx-prod-modal-bg');
  var modalX = document.getElementById('mx-prod-modal-x');
  var modalImg = document.getElementById('mx-prod-modal-img');
  var modalTitle = document.getElementById('mx-prod-modal-title');
  var modalPrice = document.getElementById('mx-prod-modal-price');
  var modalDesc = document.getElementById('mx-prod-modal-desc');
  var modalAdd = document.getElementById('mx-prod-modal-add');
  var mpPayBtn = document.getElementById('app-mp-pay');
  var modalCard = null;
  function syncComprobante(){
    if (!comprobanteLine || !ubicacion) return;
    var t = ubicacion.value.trim();
    comprobanteLine.textContent = t || '— Escribe la dirección o usa «Usar mi ubicación» —';
    comprobanteLine.classList.toggle('is-placeholder', !t);
  }
  if (ubicacion) {
    ubicacion.addEventListener('input', syncComprobante);
    ubicacion.addEventListener('change', syncComprobante);
  }
  syncComprobante();
  function money(n){ return 'S/ ' + n.toFixed(2); }
  function toRad(d){ return d * Math.PI / 180; }
  function haversineKm(lat1, lng1, lat2, lng2){
    var R = 6371;
    var dLat = toRad(lat2 - lat1);
    var dLng = toRad(lng2 - lng1);
    var a = Math.sin(dLat/2)*Math.sin(dLat/2) + Math.cos(toRad(lat1))*Math.cos(toRad(lat2))*Math.sin(dLng/2)*Math.sin(dLng/2);
    var c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
    return R * c;
  }
  function nearestStore(lat, lng){
    var best = null, bestKm = 1e9;
    STORES.forEach(function(s){
      var km = haversineKm(lat, lng, s.lat, s.lng);
      if (km < bestKm) { bestKm = km; best = s; }
    });
    return best;
  }
  function cartTotal(){
    return cart.reduce(function(sum, l){ return sum + l.qty * l.price; }, 0);
  }
  function findLine(id){ return cart.find(function(l){ return l.id===id; }); }
  function persistCartLs(){
    try {
      if (cart.length) localStorage.setItem(LS_KEY, JSON.stringify(cart));
      else localStorage.removeItem(LS_KEY);
    } catch (e) {}
  }
  function openModal(card){
    if (!modal || !modalTitle) return;
    modalCard = card;
    modalTitle.textContent = card.getAttribute('data-name') || '';
    modalPrice.textContent = money(parseFloat(card.getAttribute('data-price') || '0'));
    var det = (card.getAttribute('data-detail') || '').trim();
    modalDesc.textContent = det || 'Sin descripción.';
    var src = (card.getAttribute('data-img') || '').trim();
    if (src && modalImg) {
      modalImg.src = src;
      modalImg.hidden = false;
    } else if (modalImg) {
      modalImg.removeAttribute('src');
      modalImg.hidden = true;
    }
    modal.hidden = false;
  }
  function closeModal(){
    if (modal) modal.hidden = true;
    modalCard = null;
  }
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
    persistCartLs();
    if (dock && dockCount && dockSum) {
      var qtySum = cart.reduce(function(s, l){ return s + l.qty; }, 0);
      dockCount.textContent = String(qtySum);
      dockSum.textContent = money(total);
      dock.hidden = cart.length === 0;
    }
    if (dockPanel) {
      dockPanel.innerHTML = '';
      cart.forEach(function(l){
        var d = document.createElement('div');
        d.className = 'app-dock-line';
        d.textContent = l.name + ' ×' + l.qty + ' · ' + money(l.qty * l.price);
        dockPanel.appendChild(d);
      });
    }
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
      var card = btn.closest('.js-prod-card');
      if (!card) return;
      var id = parseInt(card.getAttribute('data-id'), 10);
      var name = card.getAttribute('data-name');
      var price = parseFloat(card.getAttribute('data-price'));
      var line = findLine(id);
      if (line) line.qty += 1; else cart.push({id: id, name: name, price: price, qty: 1});
      render();
    });
  }
  function bindProdOpen(root){
    root.addEventListener('click', function(e){
      if (e.target.closest('.js-add')) return;
      if (e.target.closest('.js-detail')) {
        var c1 = e.target.closest('.js-prod-card');
        if (c1) openModal(c1);
        return;
      }
      var card = e.target.closest('.js-prod-card');
      if (card) openModal(card);
    });
  }
  bindAdd(document.getElementById('app-combos'));
  bindAdd(document.getElementById('app-catalog'));
  bindProdOpen(document.getElementById('app-combos'));
  bindProdOpen(document.getElementById('app-catalog'));
  if (modalBg) modalBg.addEventListener('click', closeModal);
  if (modalX) modalX.addEventListener('click', closeModal);
  document.addEventListener('keydown', function(e){
    if (e.key === 'Escape' && modal && !modal.hidden) closeModal();
  });
  if (modalAdd) {
    modalAdd.addEventListener('click', function(){
      if (!modalCard) return;
      var id = parseInt(modalCard.getAttribute('data-id'), 10);
      var name = modalCard.getAttribute('data-name');
      var price = parseFloat(modalCard.getAttribute('data-price'));
      var line = findLine(id);
      if (line) line.qty += 1; else cart.push({id: id, name: name, price: price, qty: 1});
      render();
      closeModal();
    });
  }
  if (dockToggle && dockPanel) {
    dockToggle.addEventListener('click', function(){
      var open = !dockPanel.hidden;
      dockPanel.hidden = open;
      dockToggle.setAttribute('aria-expanded', open ? 'false' : 'true');
    });
  }
  if (btnGeo && navigator.geolocation) {
    btnGeo.addEventListener('click', function(){
      geoStatus.textContent = 'Buscando…';
      navigator.geolocation.getCurrentPosition(function(pos){
        var lat = pos.coords.latitude;
        var lng = pos.coords.longitude;
        deliveryLat.value = String(lat);
        deliveryLng.value = String(lng);
        var near = nearestStore(lat, lng);
        geoStatus.textContent = near ? ('Listo · sede más cercana: ' + near.nombre) : 'Coordenadas guardadas.';
        try { sessionStorage.setItem('mx_app_cart_bak', JSON.stringify(cart)); } catch (e) {}
        var url = APP_URL + '?geo_lat=' + encodeURIComponent(lat) + '&geo_lng=' + encodeURIComponent(lng);
        window.location.href = url;
      }, function(){
        geoStatus.textContent = 'Activa el GPS o escribe la dirección abajo.';
        deliveryLat.value = '';
        deliveryLng.value = '';
      }, { enableHighAccuracy: true, timeout: 12000, maximumAge: 60000 });
    });
  } else if (btnGeo) {
    btnGeo.disabled = true;
    geoStatus.textContent = 'Tu navegador no expone ubicación; usa la dirección.';
  }
  payOpen.addEventListener('click', function(){
    if (cart.length === 0) {
      alert('Agrega productos al pedido.');
      return;
    }
    if (!ubicacion.value.trim()) {
      ubicacion.focus();
      alert('Indica la dirección de entrega.');
      return;
    }
    if (payDirResumen && ubicacion) {
      var td = ubicacion.value.trim();
      payDirResumen.textContent = td ? ('Entrega / comprobante: ' + td) : '';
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
      alert('Indica la dirección de entrega.');
      return;
    }
    if (payPanel.hidden) {
      e.preventDefault();
      payOpen.click();
      return;
    }
    if (!pagoConfirmadoChk || !pagoConfirmadoChk.checked) {
      e.preventDefault();
      alert('Marque «Pago realizado» o use Mercado Pago.');
      return;
    }
    pagoConfirmado.value = '1';
  });
  if (mpPayBtn) {
    mpPayBtn.addEventListener('click', function(){
      if (cart.length === 0) {
        alert('Carrito vacío.');
        return;
      }
      if (!ubicacion.value.trim()) {
        ubicacion.focus();
        alert('Indique dirección de entrega.');
        return;
      }
      var f = document.createElement('form');
      f.method = 'POST';
      f.action = MP_START;
      function addField(n, v){
        var i = document.createElement('input');
        i.type = 'hidden';
        i.name = n;
        i.value = v;
        f.appendChild(i);
      }
      addField('mp_checkout', '1');
      addField('cart_json', hidden.value);
      addField('cliente_ubicacion', ubicacion.value.trim());
      addField('delivery_lat', deliveryLat ? deliveryLat.value : '');
      addField('delivery_lng', deliveryLng ? deliveryLng.value : '');
      document.body.appendChild(f);
      f.submit();
    });
  }
  render();
})();
</script>
<?php endif; ?>

<?php require __DIR__ . '/inc/footer.php'; ?>
