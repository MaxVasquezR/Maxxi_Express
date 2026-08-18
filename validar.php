<?php

declare(strict_types=1);

require_once __DIR__ . '/inc/init.php';

$usuario = trim((string) ($_POST['usuario'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$rol = trim((string) ($_POST['rol'] ?? ''));

if ($usuario === '' || $password === '' || $rol === '') {
    header('Location: ' . mx_asset('registro_cliente.php?tab=equipo&err=1'));
    exit;
}

if ($rol === 'Cliente') {
    header('Location: ' . mx_asset('registro_cliente.php?tab=delivery'));
    exit;
}

$stmt = mysqli_prepare($conexion, 'SELECT id, password, local_id FROM usuarios WHERE usuario = ? AND rol = ? LIMIT 1');
if (!$stmt) {
    header('Location: ' . mx_asset('registro_cliente.php?tab=equipo&err=1'));
    exit;
}

mysqli_stmt_bind_param($stmt, 'ss', $usuario, $rol);
if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    header('Location: ' . mx_asset('registro_cliente.php?tab=equipo&err=1'));
    exit;
}

$id = 0;
$hash = '';
$localId = null;
mysqli_stmt_bind_result($stmt, $id, $hash, $localId);
if (!mysqli_stmt_fetch($stmt)) {
    mysqli_stmt_close($stmt);
    header('Location: ' . mx_asset('registro_cliente.php?tab=equipo&err=1'));
    exit;
}
mysqli_stmt_close($stmt);

$ok = false;
$hashStr = (string) $hash;
if (password_verify($password, $hashStr)) {
    $ok = true;
} elseif ($password !== '' && $hashStr === $password) {
    $ok = true;
    $newHash = password_hash($password, PASSWORD_DEFAULT);
    $uid = (int) $id;
    $esc = mysqli_real_escape_string($conexion, $newHash);
    mysqli_query($conexion, "UPDATE usuarios SET password='{$esc}' WHERE id={$uid}");
}

if ($ok) {
    session_regenerate_id(true);
    $_SESSION['usuario'] = $usuario;
    $_SESSION['rol'] = $rol;
    $_SESSION['user_local_id'] = $localId !== null ? (int) $localId : 0;
    if ($rol === 'Cajero' && (int) $localId > 0) {
        $_SESSION['local_id'] = (int) $localId;
    }
    header('Location: ' . mx_asset('menu.php'));
    exit;
}

header('Location: ' . mx_asset('registro_cliente.php?tab=equipo&err=1'));
exit;
