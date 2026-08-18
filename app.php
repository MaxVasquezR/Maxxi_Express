<?php

declare(strict_types=1);

require_once __DIR__ . '/inc/init.php';
require_once __DIR__ . '/inc/app_order.php';
require_once __DIR__ . '/inc/mercadopago.php';

$deliveryLoggedIn = isset($_SESSION['usuario']) && mx_rol() === 'Cliente';
$mxClienteGuest = !$deliveryLoggedIn;
$mxClienteLayout = true;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout'])) {
    if ($mxClienteGuest) {
        header('Location: ' . mx_asset('registro_cliente.php?checkout=1&tab=delivery'));
        exit;
    }
}

$pageTitle = 'Delivery';
$navActive = 'app';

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
    $mediosPermitidos = ['qr_yape', 'qr_plin'];
    if (!in_array($medioPago, $mediosPermitidos, true)) {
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
                $etaTextoOk = (string) ($res['eta_texto'] ?? '');
                $etaNotaOk = (string) ($res['eta_nota'] ?? '');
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
$deliveryAbierto = mx_operacion_delivery_disponible();
$mensajeCerrado = $deliveryAbierto ? '' : mx_operacion_mensaje_cerrado('delivery');
$etaTextoOk = '';
$etaNotaOk = '';

if (isset($_GET['ajax_eta']) && $_GET['ajax_eta'] === '1') {
    header('Content-Type: application/json; charset=utf-8');
    $ubi = trim((string) ($_GET['ubicacion'] ?? ''));
    $items = max(0, (int) ($_GET['items'] ?? 0));
    echo json_encode(mx_eta_entrega_segura('app', $ubi, $items), JSON_UNESCAPED_UNICODE);
    exit;
}

$combos = [];
$productos = [];
$res = mysqli_query(
    $conexion,
    'SELECT p.id, p.nombre, p.precio, p.categoria, p.es_combo, p.combo_detalle, p.imagen_key, p.imagen_url, p.descripcion,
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

$categorias = [];
foreach ($productos as $p) {
    $cat = trim((string) ($p['categoria'] ?? 'General'));
    if ($cat !== '' && !in_array($cat, $categorias, true)) {
        $categorias[] = $cat;
    }
}
sort($categorias);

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
            <?php if ($etaTextoOk !== ''): ?>
                · <?php echo htmlspecialchars($etaTextoOk, ENT_QUOTES, 'UTF-8'); ?>
            <?php else: ?>
                · máx. <?php echo (int) $etaMin; ?> min
            <?php endif; ?>
            · <?php echo htmlspecialchars(mx_local_label($conexion), ENT_QUOTES, 'UTF-8'); ?>
        </p>
        <?php if ($etaNotaOk !== ''): ?>
            <p class="muted" style="margin:0.35rem 0 0;font-size:0.85rem;"><?php echo htmlspecialchars($etaNotaOk, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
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
<div class="app-client-hero app-client-hero--cheetah">
    <div class="app-client-hero-visual" aria-hidden="true">
        <?php echo mx_brand_cheetah_svg('hero'); ?>
        <div class="app-speed-lines"></div>
    </div>
    <div class="app-client-hero-copy">
        <p class="login-badge"><span>●</span> <?php echo htmlspecialchars(mx_brand_mascot_name(), ENT_QUOTES, 'UTF-8'); ?> · velocidad e innovación</p>
        <h2 class="brand-lockup" style="margin:0.35rem 0 0.15rem;"><?php echo mx_brand_lockup(); ?></h2>
        <p class="brand-promise" style="margin:0 0 0.5rem;font-size:1rem;"><?php echo htmlspecialchars(mx_brand_tagline(), ENT_QUOTES, 'UTF-8'); ?></p>
        <p class="muted">
            <?php if ($mxClienteGuest): ?>
                El menú es lo primero: explora sin cuenta. Usa <strong>Login</strong> cuando quieras o al confirmar tu pedido (nombre + celular).
            <?php else: ?>
                Hola, <?php echo htmlspecialchars(mx_user(), ENT_QUOTES, 'UTF-8'); ?>. Arma tu pedido y confirma entrega abajo.
            <?php endif; ?>
        </p>
    </div>
</div>

<div class="app-promo-strip app-promo-strip--compact" aria-label="Destacados">
    <article class="app-promo-card">
        <span class="app-promo-icon" aria-hidden="true">🕐</span>
        <strong>Delivery</strong>
        <span class="muted"><?php echo htmlspecialchars(mx_operacion_horario_delivery_texto(), ENT_QUOTES, 'UTF-8'); ?></span>
    </article>
    <article class="app-promo-card app-promo-card--accent">
        <span class="app-promo-icon" aria-hidden="true">🐆</span>
        <strong>Miércoles</strong>
        <span class="muted">Sin atención</span>
    </article>
    <article class="app-promo-card">
        <span class="app-promo-icon" aria-hidden="true">📍</span>
        <strong><?php echo htmlspecialchars(mx_local_label($conexion), ENT_QUOTES, 'UTF-8'); ?></strong>
        <span class="muted">Tiendas <?php echo htmlspecialchars(mx_operacion_horario_tienda_texto(), ENT_QUOTES, 'UTF-8'); ?></span>
    </article>
</div>

<?php if (!$deliveryAbierto): ?>
<div class="login-alert app-cerrado-banner" role="alert" style="margin-bottom:1rem;">
    <?php echo htmlspecialchars($mensajeCerrado, ENT_QUOTES, 'UTF-8'); ?>
</div>
<?php endif; ?>

<form method="post" id="app-form" class="pos-form app-checkout-flow" action="">

<div class="app-flow-shop">
<section class="app-combo-panel card" id="menu" data-combo-section>
    <div class="app-section-head">
        <h3>Combos</h3>
        <span class="muted"><?php echo htmlspecialchars(mx_local_label($conexion), ENT_QUOTES, 'UTF-8'); ?></span>
    </div>
    <div class="combo-grid app-combo-grid" id="app-combos">
        <?php foreach ($combos as $c): ?>
            <?php
            $imgKey = (string) $c['imagen_key'];
            $imgUrl = mx_catalog_image_url($imgKey, (string) ($c['imagen_url'] ?? ''));
            $detTxt = trim((string) ($c['descripcion'] ?? '')) !== '' ? (string) $c['descripcion'] : (string) ($c['combo_detalle'] ?? '');
            ?>
            <article class="combo-card product-card touch-card js-prod-card"
                 data-id="<?php echo (int) $c['id']; ?>"
                 data-name="<?php echo htmlspecialchars($c['nombre'], ENT_QUOTES, 'UTF-8'); ?>"
                 data-price="<?php echo htmlspecialchars((string) $c['precio'], ENT_QUOTES, 'UTF-8'); ?>"
                 data-detail="<?php echo htmlspecialchars($detTxt, ENT_QUOTES, 'UTF-8'); ?>"
                 data-art="1"
                 data-categoria="combo">
                <span class="combo-badge">Combo</span>
                <?php if ($imgUrl): ?>
                    <img class="prod-photo" src="<?php echo htmlspecialchars($imgUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="" loading="lazy" width="220" height="140">
                <?php else: ?>
                    <?php echo mx_catalog_product_visual_html($imgKey, 'lg'); ?>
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
    <div class="app-catalog-toolbar card" id="app-catalog-toolbar">
        <label class="app-search" for="app-search">
            <span class="app-search-icon" aria-hidden="true">⌕</span>
            <input type="search" id="app-search" placeholder="Buscar licor, snack, bebida…" autocomplete="off" enterkeyhint="search">
        </label>
        <?php if (count($categorias) > 0): ?>
        <div class="app-category-chips" role="tablist" aria-label="Filtrar por categoría">
            <button type="button" class="app-cat-chip is-active" data-cat="" role="tab" aria-selected="true">Todos</button>
            <button type="button" class="app-cat-chip" data-cat="combo" role="tab" aria-selected="false">Combos</button>
            <?php foreach ($categorias as $cat): ?>
                <button type="button" class="app-cat-chip" data-cat="<?php echo htmlspecialchars(mb_strtolower($cat), ENT_QUOTES, 'UTF-8'); ?>" role="tab" aria-selected="false">
                    <?php echo htmlspecialchars($cat, ENT_QUOTES, 'UTF-8'); ?>
                </button>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
    <div class="product-grid app-product-grid" id="app-catalog">
        <?php foreach ($productos as $p): ?>
            <?php
            $imgKey = (string) $p['imagen_key'];
            $imgUrl = mx_catalog_image_url($imgKey, (string) ($p['imagen_url'] ?? ''));
            $detTxt = trim((string) ($p['descripcion'] ?? ''));
            $catLabel = trim((string) ($p['categoria'] ?? 'General'));
            ?>
            <div class="product-card touch-card app-product-card js-prod-card"
                 data-id="<?php echo (int) $p['id']; ?>"
                 data-name="<?php echo htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8'); ?>"
                 data-price="<?php echo htmlspecialchars((string) $p['precio'], ENT_QUOTES, 'UTF-8'); ?>"
                 data-detail="<?php echo htmlspecialchars($detTxt, ENT_QUOTES, 'UTF-8'); ?>"
                 data-art="1"
                 data-categoria="<?php echo htmlspecialchars(mb_strtolower($catLabel), ENT_QUOTES, 'UTF-8'); ?>">
                <span class="cat"><?php echo htmlspecialchars($catLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                <?php if ($imgUrl): ?>
                    <img class="prod-photo prod-photo-sm" src="<?php echo htmlspecialchars($imgUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="" loading="lazy" width="108" height="72">
                <?php else: ?>
                    <?php echo mx_catalog_product_visual_html($imgKey, 'sm'); ?>
                <?php endif; ?>
                <span class="name"><?php echo htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8'); ?></span>
                <span class="price"><?php echo htmlspecialchars(mx_format_soles((float) $p['precio']), ENT_QUOTES, 'UTF-8'); ?></span>
                <div class="app-card-actions">
                    <button type="button" class="btn btn-secondary js-detail">Detalle</button>
                    <button type="button" class="btn btn-secondary js-add">+</button>
                </div>
            </div>
        <?php endforeach; ?>
        <p class="app-catalog-empty" id="app-catalog-empty" hidden>No hay productos con ese filtro.</p>
    </div>
</section>
</div>

<div class="app-flow-side" id="checkout">
<div class="cart-panel card app-cart">
    <h3>Pedido</h3>
    <div class="cart-lines" id="cart-lines"></div>
    <div class="cart-total"><span>Total</span><span id="cart-total">S/ 0.00</span></div>
        <div class="app-eta-preview" id="app-eta-preview">
            <p class="app-eta-preview-label">Entrega máxima (puede llegar antes)</p>
            <p class="app-eta-preview-value" id="app-eta-preview-text">Indica dirección para calcular</p>
        </div>
        <p class="muted app-pay-policy">Sin efectivo en delivery.</p>
        <div class="app-pay-methods-block">
            <p class="app-section-label">Transferencia manual</p>
            <div class="pos-pay-options" id="app-pay-methods">
                <label class="pay-chip"><input type="radio" name="medio_pago" value="qr_yape" checked> Yape</label>
                <label class="pay-chip"><input type="radio" name="medio_pago" value="qr_plin"> Plin</label>
            </div>
        </div>
        <div class="app-pay-gateway-note card">
            <p class="app-section-label">Tarjeta · débito · pasarela</p>
            <?php if ($mpEnabled): ?>
                <p style="margin:0;font-size:0.85rem;">Disponible con <strong>Mercado Pago</strong> (tarjeta y otros medios). Al continuar, usa el botón de la pasarela o Yape/Plin manual.</p>
            <?php else: ?>
                <p style="margin:0;font-size:0.85rem;line-height:1.4;">
                    <strong>Mercado Pago</strong> es la pasarela para tarjeta y pago automático.
                    No está activa en esta instalación (<code style="font-size:0.78rem;">MP_ACCESS_TOKEN</code> vacío en <code style="font-size:0.78rem;">.env</code>).
                </p>
                <p class="muted" style="margin:0.35rem 0 0;font-size:0.78rem;">Mientras tanto solo Yape/Plin con confirmación manual. Sin prometer tarjeta sin pasarela real.</p>
            <?php endif; ?>
        </div>
        <div class="app-pay-panel is-hidden" id="app-pay-panel" hidden>
            <p class="app-pay-panel-title">Pago manual</p>
            <p class="muted app-pay-panel-total">Total <strong id="app-pay-total">S/ 0.00</strong></p>
            <p class="muted app-pay-direccion-resumen" id="app-pay-direccion-resumen" style="margin:0.5rem 0 0;font-size:0.85rem;line-height:1.35;"></p>
            <p class="muted" id="app-pay-eta-resumen" style="margin:0.35rem 0 0;font-size:0.85rem;"></p>
            <?php if ($mpEnabled): ?>
            <button type="button" class="btn btn-primary" id="app-mp-pay" style="width:100%;margin:0.5rem 0;">Pagar con tarjeta · Mercado Pago</button>
            <p class="muted" style="font-size:0.75rem;margin:0 0 0.5rem;">Redirige a Mercado Pago (tarjeta, débito y más). Sin checkbox manual.</p>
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
        <button type="button" class="btn btn-secondary" id="app-pay-open" style="width:100%;"<?php echo $deliveryAbierto ? '' : ' disabled'; ?>>Continuar</button>
        <button type="submit" class="btn btn-primary is-hidden" id="app-pay-submit" style="width:100%;" hidden<?php echo $deliveryAbierto ? '' : ' disabled'; ?>>Confirmar pedido</button>
</div>

<div class="card app-delivery-card" id="entrega">
    <h3 class="app-delivery-title">Entrega</h3>
    <p class="muted app-delivery-hint">Dirección para el reparto. Vista previa = comprobante.</p>
    <input type="hidden" name="delivery_lat" id="delivery_lat" value="<?php echo htmlspecialchars($prefillGeoLat, ENT_QUOTES, 'UTF-8'); ?>">
    <input type="hidden" name="delivery_lng" id="delivery_lng" value="<?php echo htmlspecialchars($prefillGeoLng, ENT_QUOTES, 'UTF-8'); ?>">
    <div class="app-delivery-actions">
        <button type="button" class="btn btn-primary" id="app-btn-geo">Usar mi ubicación</button>
        <span class="muted app-geo-status" id="app-geo-status" aria-live="polite"></span>
    </div>
    <label class="muted" for="cliente_ubicacion" style="display:block;margin-top:0.75rem;">Dirección de entrega y comprobante</label>
    <textarea name="cliente_ubicacion" id="cliente_ubicacion" rows="3" class="app-ubicacion-input" placeholder="Distrito, calle, número y referencia" required><?php echo htmlspecialchars($prefillUbicacion, ENT_QUOTES, 'UTF-8'); ?></textarea>
    <div class="app-comprobante-boc" role="region" aria-label="Vista comprobante">
        <div class="app-comprobante-boc-title">Vista comprobante</div>
        <p id="app-comprobante-preview-line" class="app-comprobante-preview-text"></p>
    </div>
    <p class="app-sede-asignada">
        <span class="muted">Sede:</span>
        <strong><?php echo htmlspecialchars(mx_local_label($conexion), ENT_QUOTES, 'UTF-8'); ?></strong>
    </p>
</div>
</div>

<div class="app-cart-dock" id="app-cart-dock" hidden>
    <div class="app-cart-dock-panel" id="app-cart-dock-panel" hidden></div>
    <button type="button" class="app-cart-dock-btn" id="app-cart-dock-toggle" aria-expanded="false" aria-controls="checkout">
        <span class="app-dock-label">Ver pedido · <span id="app-cart-dock-count">0</span> ítems</span>
        <span class="app-dock-meta" id="app-cart-dock-sum">S/ 0.00</span>
    </button>
</div>

<div class="mx-modal" id="mx-prod-modal" hidden aria-modal="true" role="dialog">
    <div class="mx-modal-backdrop" id="mx-prod-modal-bg"></div>
    <div class="mx-modal-card">
        <button type="button" class="mx-modal-close" id="mx-prod-modal-x" aria-label="Cerrar">×</button>
        <div id="mx-prod-modal-art" class="mx-modal-art" hidden></div>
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
  var REGISTRO_URL = <?php echo json_encode(mx_asset('registro_cliente.php'), JSON_UNESCAPED_UNICODE); ?>;
  var DELIVERY_LOGGED_IN = <?php echo $deliveryLoggedIn ? 'true' : 'false'; ?>;
  var DELIVERY_ABIERTO = <?php echo $deliveryAbierto ? 'true' : 'false'; ?>;
  var ETA_AJAX_URL = <?php echo json_encode(mx_asset('app.php?ajax_eta=1'), JSON_UNESCAPED_UNICODE); ?>;
  var LS_KEY = <?php echo json_encode($deliveryLoggedIn ? 'mx_app_cart_' . mx_user() : 'mx_app_cart_guest', JSON_UNESCAPED_UNICODE); ?>;
  var cart = [];
  var resumeCheckout = window.location.search.indexOf('resume=1') !== -1;
  try {
    if (resumeCheckout) {
      var ck = sessionStorage.getItem('mx_checkout_cart');
      if (ck) {
        var ckParsed = JSON.parse(ck);
        if (Array.isArray(ckParsed) && ckParsed.length) { cart = ckParsed; }
        sessionStorage.removeItem('mx_checkout_cart');
        sessionStorage.setItem('mx_app_cart_bak', JSON.stringify(cart));
      }
    }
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
  var modalArt = document.getElementById('mx-prod-modal-art');
  var modalTitle = document.getElementById('mx-prod-modal-title');
  var modalPrice = document.getElementById('mx-prod-modal-price');
  var modalDesc = document.getElementById('mx-prod-modal-desc');
  var modalAdd = document.getElementById('mx-prod-modal-add');
  var mpPayBtn = document.getElementById('app-mp-pay');
  var etaPreviewText = document.getElementById('app-eta-preview-text');
  var payEtaResumen = document.getElementById('app-pay-eta-resumen');
  var etaTimer = null;
  var modalCard = null;
  if (resumeCheckout) {
    try {
      var ubiCk = sessionStorage.getItem('mx_checkout_ubicacion');
      if (ubiCk && ubicacion) { ubicacion.value = ubiCk; sessionStorage.removeItem('mx_checkout_ubicacion'); }
      var latCk = sessionStorage.getItem('mx_checkout_lat');
      var lngCk = sessionStorage.getItem('mx_checkout_lng');
      if (latCk && deliveryLat) { deliveryLat.value = latCk; sessionStorage.removeItem('mx_checkout_lat'); }
      if (lngCk && deliveryLng) { deliveryLng.value = lngCk; sessionStorage.removeItem('mx_checkout_lng'); }
      if (window.history && window.history.replaceState) {
        window.history.replaceState({}, '', APP_URL);
      }
    } catch (e) {}
  }
  function syncComprobante(){
    if (!comprobanteLine || !ubicacion) return;
    var t = ubicacion.value.trim();
    comprobanteLine.textContent = t || '— Escribe la dirección o usa «Usar mi ubicación» —';
    comprobanteLine.classList.toggle('is-placeholder', !t);
  }
  function refreshEtaPreview(){
    if (!etaPreviewText) return;
    if (!DELIVERY_ABIERTO) {
      etaPreviewText.textContent = 'Delivery cerrado ahora';
      if (payEtaResumen) payEtaResumen.textContent = '';
      return;
    }
    var ubi = ubicacion ? ubicacion.value.trim() : '';
    var qty = cart.reduce(function(s, l){ return s + l.qty; }, 0);
    if (cart.length === 0 || ubi === '') {
      etaPreviewText.textContent = cart.length ? 'Indica dirección para calcular' : 'Agrega productos al pedido';
      if (payEtaResumen) payEtaResumen.textContent = '';
      return;
    }
    etaPreviewText.textContent = 'Calculando…';
    var url = ETA_AJAX_URL + '&ubicacion=' + encodeURIComponent(ubi) + '&items=' + qty;
    fetch(url, { credentials: 'same-origin' })
      .then(function(r){ return r.json(); })
      .then(function(data){
        if (!data || !data.ok) {
          etaPreviewText.textContent = (data && data.error) ? data.error : 'No disponible';
          if (payEtaResumen) payEtaResumen.textContent = '';
          return;
        }
        etaPreviewText.textContent = data.texto || ('Máx. ' + data.minutos + ' min');
        if (payEtaResumen) payEtaResumen.textContent = data.texto ? (data.texto + (data.nota ? ' · ' + data.nota : '')) : '';
      })
      .catch(function(){
        etaPreviewText.textContent = 'No se pudo estimar';
      });
  }
  function scheduleEtaRefresh(){
    if (etaTimer) clearTimeout(etaTimer);
    etaTimer = setTimeout(refreshEtaPreview, 350);
  }
  if (ubicacion) {
    ubicacion.addEventListener('input', function(){
      syncComprobante();
      scheduleEtaRefresh();
    });
    ubicacion.addEventListener('change', function(){
      syncComprobante();
      scheduleEtaRefresh();
    });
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
    var artWrap = card.querySelector('.prod-art-wrap');
    if (modalArt) {
      modalArt.innerHTML = '';
      if (artWrap) {
        modalArt.appendChild(artWrap.cloneNode(true));
        modalArt.hidden = false;
      } else {
        modalArt.hidden = true;
      }
    }
    var src = (card.getAttribute('data-img') || '').trim();
    if (src && modalImg) {
      modalImg.src = src;
      modalImg.hidden = false;
      if (modalArt) modalArt.hidden = true;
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
    scheduleEtaRefresh();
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

  var searchInput = document.getElementById('app-search');
  var catalogEmpty = document.getElementById('app-catalog-empty');
  var comboSection = document.querySelector('[data-combo-section]');
  var activeCat = '';

  function norm(s){ return (s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''); }

  function applyCatalogFilter(){
    var q = searchInput ? norm(searchInput.value.trim()) : '';
    var cards = document.querySelectorAll('#app-catalog .js-prod-card');
    var comboCards = document.querySelectorAll('#app-combos .js-prod-card');
    var visible = 0;

    comboCards.forEach(function(card){
      var name = norm(card.getAttribute('data-name'));
      var matchSearch = !q || name.indexOf(q) !== -1;
      var matchCat = !activeCat || activeCat === 'combo';
      var show = matchSearch && matchCat;
      card.classList.toggle('is-filtered-out', !show);
    });

    if (comboSection) {
      if (activeCat && activeCat !== 'combo') {
        comboSection.hidden = true;
      } else {
        var anyCombo = Array.prototype.some.call(comboCards, function(c){ return !c.classList.contains('is-filtered-out'); });
        comboSection.hidden = !anyCombo;
      }
    }

    cards.forEach(function(card){
      var name = norm(card.getAttribute('data-name'));
      var cat = card.getAttribute('data-categoria') || '';
      var matchSearch = !q || name.indexOf(q) !== -1;
      var matchCat = !activeCat || activeCat === 'combo' ? false : (activeCat === cat);
      if (!activeCat) matchCat = true;
      if (activeCat === 'combo') matchCat = false;
      var show = matchSearch && matchCat;
      card.classList.toggle('is-filtered-out', !show);
      if (show) visible += 1;
    });

    if (catalogEmpty) {
      var showEmpty = activeCat && activeCat !== 'combo' && visible === 0;
      catalogEmpty.hidden = !showEmpty;
    }
  }

  document.querySelectorAll('.app-cat-chip').forEach(function(chip){
    chip.addEventListener('click', function(){
      document.querySelectorAll('.app-cat-chip').forEach(function(c){
        c.classList.remove('is-active');
        c.setAttribute('aria-selected', 'false');
      });
      chip.classList.add('is-active');
      chip.setAttribute('aria-selected', 'true');
      activeCat = chip.getAttribute('data-cat') || '';
      applyCatalogFilter();
    });
  });

  if (searchInput) {
    searchInput.addEventListener('input', applyCatalogFilter);
  }
  applyCatalogFilter();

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
  var checkoutBlock = document.getElementById('checkout');
  if (dockToggle && dockPanel) {
    dockToggle.addEventListener('click', function(){
      if (cart.length === 0) {
        alert('Agrega productos al pedido.');
        return;
      }
      if (checkoutBlock) {
        checkoutBlock.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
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
  function guardarCheckoutYRegistrar(){
    if (!DELIVERY_ABIERTO) {
      alert('Delivery cerrado. Horario 11:00–23:00. Miércoles sin atención.');
      return;
    }
    try {
      sessionStorage.setItem('mx_checkout_cart', JSON.stringify(cart));
      sessionStorage.setItem('mx_checkout_ubicacion', ubicacion ? ubicacion.value.trim() : '');
      if (deliveryLat) sessionStorage.setItem('mx_checkout_lat', deliveryLat.value);
      if (deliveryLng) sessionStorage.setItem('mx_checkout_lng', deliveryLng.value);
    } catch (e) {}
    window.location.href = REGISTRO_URL + '?checkout=1';
  }
  payOpen.addEventListener('click', function(){
    if (!DELIVERY_ABIERTO) {
      alert('Delivery cerrado. Horario 11:00–23:00. Miércoles sin atención.');
      return;
    }
    if (cart.length === 0) {
      alert('Agrega productos al pedido.');
      return;
    }
    if (!ubicacion.value.trim()) {
      ubicacion.focus();
      alert('Indica la dirección de entrega.');
      return;
    }
    if (!DELIVERY_LOGGED_IN) {
      guardarCheckoutYRegistrar();
      return;
    }
    if (payDirResumen && ubicacion) {
      var td = ubicacion.value.trim();
      payDirResumen.textContent = td ? ('Entrega / comprobante: ' + td) : '';
    }
    refreshEtaPreview();
    payPanel.hidden = false;
    payPanel.classList.remove('is-hidden');
    payOpen.hidden = true;
    payOpen.classList.add('is-hidden');
    paySubmit.hidden = false;
    paySubmit.classList.remove('is-hidden');
    payPanel.scrollIntoView({behavior:'smooth', block:'nearest'});
  });
  form.addEventListener('submit', function(e){
    if (!DELIVERY_ABIERTO) {
      e.preventDefault();
      alert('Delivery cerrado. Horario 11:00–23:00. Miércoles sin atención.');
      return;
    }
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
    if (!DELIVERY_LOGGED_IN) {
      e.preventDefault();
      guardarCheckoutYRegistrar();
      return;
    }
    if (payPanel.hidden) {
      e.preventDefault();
      payOpen.click();
      return;
    }
    if (!pagoConfirmadoChk || !pagoConfirmadoChk.checked) {
      e.preventDefault();
      alert('Marque «Pago realizado»' + (mpPayBtn ? ' o use Mercado Pago.' : '.'));
      return;
    }
    pagoConfirmado.value = '1';
  });
  if (mpPayBtn) {
    mpPayBtn.addEventListener('click', function(){
      if (!DELIVERY_ABIERTO) {
        alert('Delivery cerrado. Horario 11:00–23:00. Miércoles sin atención.');
        return;
      }
      if (cart.length === 0) {
        alert('Carrito vacío.');
        return;
      }
      if (!ubicacion.value.trim()) {
        ubicacion.focus();
        alert('Indique dirección de entrega.');
        return;
      }
      if (!DELIVERY_LOGGED_IN) {
        guardarCheckoutYRegistrar();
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
