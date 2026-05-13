<?php

declare(strict_types=1);

require_once __DIR__ . '/paths.php';
require_once __DIR__ . '/locales.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/bootstrap.php';

if (!isset($conexion) || !($conexion instanceof mysqli)) {
    exit('Error de configuración.');
}

mx_bootstrap($conexion);
mx_local_init($conexion);

function mx_require_login(): void
{
    if (!isset($_SESSION['usuario'])) {
        header('Location: ' . mx_asset('login.php'));
        exit;
    }
}

function mx_user(): string
{
    return (string) ($_SESSION['usuario'] ?? '');
}

function mx_rol(): string
{
    return (string) ($_SESSION['rol'] ?? '');
}

function mx_require_roles(array $roles): void
{
    mx_require_login();
    $rol = mx_rol();
    if ($rol === 'Cliente' && !in_array('Cliente', $roles, true)) {
        header('Location: ' . mx_asset('app.php'));
        exit;
    }
    if (!in_array($rol, $roles, true)) {
        header('Location: ' . mx_asset($rol === 'Cliente' ? 'app.php' : 'menu.php'));
        exit;
    }
}

function mx_nav_active(string $key, string $navActive): string
{
    return $key === $navActive ? ' is-active' : '';
}

require_once __DIR__ . '/catalogo.php';
require_once __DIR__ . '/cliente.php';
