<?php

declare(strict_types=1);

require_once __DIR__ . '/env.php';

function mx_mp_access_token(): ?string
{
    $t = mx_env('MP_ACCESS_TOKEN', '');
    $t = trim((string) $t);

    return $t !== '' ? $t : null;
}

function mx_mp_public_key(): ?string
{
    $t = mx_env('MP_PUBLIC_KEY', '');
    $t = trim((string) $t);

    return $t !== '' ? $t : null;
}

/**
 * @param list<array{title:string, quantity:int, unit_price:float}> $items unit_price en PEN
 * @return array{ok:bool, init_point?:string, preference_id?:string, error?:string}
 */
function mx_mp_create_preference(
    string $accessToken,
    string $externalRef,
    array $items,
    string $payerEmail,
    string $backSuccess,
    string $backFailure,
    string $backPending
): array {
    $body = [
        'items' => [],
        'external_reference' => $externalRef,
        'back_urls' => [
            'success' => $backSuccess,
            'failure' => $backFailure,
            'pending' => $backPending,
        ],
        'auto_return' => 'approved',
        'binary_mode' => false,
    ];
    foreach ($items as $it) {
        $body['items'][] = [
            'title' => mb_substr($it['title'], 0, 127, 'UTF-8'),
            'quantity' => (int) $it['quantity'],
            'unit_price' => round((float) $it['unit_price'], 2),
            'currency_id' => 'PEN',
        ];
    }
    if ($payerEmail !== '' && filter_var($payerEmail, FILTER_VALIDATE_EMAIL)) {
        $body['payer'] = ['email' => $payerEmail];
    }

    $json = json_encode($body, JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        return ['ok' => false, 'error' => 'JSON inválido'];
    }

    $ch = curl_init('https://api.mercadopago.com/checkout/preferences');
    if ($ch === false) {
        return ['ok' => false, 'error' => 'cURL'];
    }
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $accessToken,
        ],
        CURLOPT_POSTFIELDS => $json,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
    ]);
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($raw === false || $code < 200 || $code >= 300) {
        return ['ok' => false, 'error' => 'Mercado Pago (' . $code . ')'];
    }
    $data = json_decode((string) $raw, true);
    if (!is_array($data)) {
        return ['ok' => false, 'error' => 'Respuesta inválida'];
    }
    $init = (string) ($data['init_point'] ?? '');
    $prefId = (string) ($data['id'] ?? '');
    if ($init === '' || $prefId === '') {
        return ['ok' => false, 'error' => 'Preference incompleta'];
    }

    return ['ok' => true, 'init_point' => $init, 'preference_id' => $prefId];
}

/** Consulta estado de un pago (Checkout Pro retorna payment_id en la URL). */
function mx_mp_get_payment(string $accessToken, string $paymentId): ?array
{
    $ch = curl_init('https://api.mercadopago.com/v1/payments/' . rawurlencode($paymentId));
    if ($ch === false) {
        return null;
    }
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $accessToken],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
    ]);
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($raw === false || $code < 200 || $code >= 300) {
        return null;
    }
    $data = json_decode((string) $raw, true);

    return is_array($data) ? $data : null;
}
