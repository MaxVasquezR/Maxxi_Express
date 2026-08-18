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
    $tel = preg_replace('/\D+/', '', (string) ($row['telefono'] ?? ''));

    return strlen($tel) >= 9;
}

function mx_cliente_verificar_password(string $password, string $hashStr): bool
{
    if ($password === '' || $hashStr === '') {
        return false;
    }
    if (password_verify($password, $hashStr)) {
        return true;
    }

    return $password === $hashStr;
}

/** @return array{ok: bool, error?: string, created?: bool} */
function mx_cliente_acceso(mysqli $db, string $nombre, string $celular): array
{
    $nombre = trim($nombre);
    $celular = preg_replace('/\D+/', '', $celular);
    if ($nombre === '' || strlen($nombre) < 2) {
        return ['ok' => false, 'error' => 'Indica tu nombre (mínimo 2 caracteres).'];
    }
    if (strlen($celular) < 9) {
        return ['ok' => false, 'error' => 'Celular: mínimo 9 dígitos. Es tu clave de acceso.'];
    }

    $stmt = mysqli_prepare($db, "SELECT id, password, telefono FROM usuarios WHERE usuario = ? AND rol = 'Cliente' LIMIT 1");
    if (!$stmt) {
        return ['ok' => false, 'error' => 'No se pudo validar el acceso.'];
    }
    mysqli_stmt_bind_param($stmt, 's', $nombre);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);

    if ($row !== null) {
        $hashStr = (string) ($row['password'] ?? '');
        if (!mx_cliente_verificar_password($celular, $hashStr)) {
            return ['ok' => false, 'error' => 'Celular incorrecto para este nombre.'];
        }
        if ($hashStr !== '' && strlen($hashStr) < 60) {
            $newHash = password_hash($celular, PASSWORD_DEFAULT);
            $uid = (int) $row['id'];
            $esc = mysqli_real_escape_string($db, $newHash);
            mysqli_query($db, "UPDATE usuarios SET password='{$esc}' WHERE id={$uid}");
        }
        $telEsc = mysqli_real_escape_string($db, $celular);
        mysqli_query($db, "UPDATE usuarios SET telefono='{$telEsc}' WHERE id=" . (int) $row['id'] . " AND (telefono = '' OR telefono IS NULL)");
        session_regenerate_id(true);
        $_SESSION['usuario'] = $nombre;
        $_SESSION['rol'] = 'Cliente';
        $_SESSION['user_local_id'] = 0;

        return ['ok' => true, 'created' => false];
    }

    $chk = mysqli_prepare($db, 'SELECT id FROM usuarios WHERE usuario = ? LIMIT 1');
    mysqli_stmt_bind_param($chk, 's', $nombre);
    mysqli_stmt_execute($chk);
    $ex = mysqli_stmt_get_result($chk);
    if ($ex && mysqli_num_rows($ex) > 0) {
        mysqli_stmt_close($chk);

        return ['ok' => false, 'error' => 'Ese nombre ya está registrado con otro acceso.'];
    }
    mysqli_stmt_close($chk);

    $hash = password_hash($celular, PASSWORD_DEFAULT);
    $ins = mysqli_prepare(
        $db,
        "INSERT INTO usuarios (usuario, password, rol, telefono) VALUES (?, ?, 'Cliente', ?)"
    );
    if (!$ins) {
        return ['ok' => false, 'error' => 'No se pudo crear la cuenta.'];
    }
    mysqli_stmt_bind_param($ins, 'sss', $nombre, $hash, $celular);
    if (!mysqli_stmt_execute($ins)) {
        mysqli_stmt_close($ins);

        return ['ok' => false, 'error' => 'No se pudo registrar.'];
    }
    mysqli_stmt_close($ins);

    session_regenerate_id(true);
    $_SESSION['usuario'] = $nombre;
    $_SESSION['rol'] = 'Cliente';
    $_SESSION['user_local_id'] = 0;

    return ['ok' => true, 'created' => true];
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
