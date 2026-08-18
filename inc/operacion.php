<?php

declare(strict_types=1);

const MX_TZ = 'America/Lima';
const MX_DELIVERY_HORA_INICIO = 11;
const MX_DELIVERY_HORA_FIN = 23;
const MX_TIENDA_HORA_INICIO = 9;
const MX_TIENDA_HORA_FIN = 23;

function mx_operacion_now(): DateTimeImmutable
{
    return new DateTimeImmutable('now', new DateTimeZone(MX_TZ));
}

function mx_operacion_es_miercoles(?DateTimeInterface $now = null): bool
{
    $dt = $now ?? mx_operacion_now();

    return (int) $dt->format('w') === 3;
}

function mx_operacion_en_franja(int $horaInicio, int $horaFin, ?DateTimeInterface $now = null): bool
{
    $dt = $now ?? mx_operacion_now();
    $h = (int) $dt->format('G');

    return $h >= $horaInicio && $h < $horaFin;
}

function mx_operacion_delivery_disponible(?DateTimeInterface $now = null): bool
{
    if (mx_operacion_es_miercoles($now)) {
        return false;
    }

    return mx_operacion_en_franja(MX_DELIVERY_HORA_INICIO, MX_DELIVERY_HORA_FIN, $now);
}

function mx_operacion_tienda_disponible(?DateTimeInterface $now = null): bool
{
    if (mx_operacion_es_miercoles($now)) {
        return false;
    }

    return mx_operacion_en_franja(MX_TIENDA_HORA_INICIO, MX_TIENDA_HORA_FIN, $now);
}

function mx_operacion_horario_delivery_texto(): string
{
    return sprintf('%02d:00 – %02d:00', MX_DELIVERY_HORA_INICIO, MX_DELIVERY_HORA_FIN);
}

function mx_operacion_horario_tienda_texto(): string
{
    return sprintf('%02d:00 – %02d:00', MX_TIENDA_HORA_INICIO, MX_TIENDA_HORA_FIN);
}

function mx_operacion_mensaje_cerrado(string $contexto = 'delivery'): string
{
    if (mx_operacion_es_miercoles()) {
        return 'Miércoles sin atención. Volvemos el jueves.';
    }

    if ($contexto === 'tienda') {
        return 'Tienda cerrada. Horario: ' . mx_operacion_horario_tienda_texto() . ' (Lima).';
    }

    return 'Delivery cerrado ahora. Horario: ' . mx_operacion_horario_delivery_texto() . ' (Lima).';
}

/** @return array{ok: bool, error?: string} */
function mx_operacion_validar_delivery(?DateTimeInterface $now = null): array
{
    if (mx_operacion_delivery_disponible($now)) {
        return ['ok' => true];
    }

    return ['ok' => false, 'error' => mx_operacion_mensaje_cerrado('delivery')];
}

/** @return array{ok: bool, error?: string} */
function mx_operacion_validar_tienda(?DateTimeInterface $now = null): array
{
    if (mx_operacion_tienda_disponible($now)) {
        return ['ok' => true];
    }

    return ['ok' => false, 'error' => mx_operacion_mensaje_cerrado('tienda')];
}
