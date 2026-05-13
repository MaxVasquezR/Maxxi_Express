<?php

declare(strict_types=1);

function mx_cliente_fila(mysqli $db, string $usuario): ?array
{
    $stmt = mysqli_prepare($db, "SELECT id, usuario, email, telefono, dni, whatsapp_promos FROM usuarios WHERE usuario = ? AND rol = 'Cliente' LIMIT 1");
    if (!$stmt) {
        return null;
    }
    mysqli_stmt_bind_param($stmt, 's', $usuario);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);

    return $row ?: null;
}

function mx_cliente_perfil_completo(?array $row): bool
{
    if ($row === null) {
        return false;
    }
    $email = trim((string) ($row['email'] ?? ''));
    $tel = preg_replace('/\D+/', '', (string) ($row['telefono'] ?? ''));
    $dni = preg_replace('/\D+/', '', (string) ($row['dni'] ?? ''));

    return $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)
        && strlen($tel) >= 9
        && strlen($dni) >= 8;
}

function mx_require_cliente_perfil(mysqli $db): void
{
    if (mx_rol() !== 'Cliente') {
        return;
    }
    $u = mx_user();
    if ($u === '') {
        return;
    }
    $row = mx_cliente_fila($db, $u);
    if (!mx_cliente_perfil_completo($row)) {
        header('Location: ' . mx_asset('completar_perfil.php'));
        exit;
    }
}
