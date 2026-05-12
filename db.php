<?php

declare(strict_types=1);

require_once __DIR__ . '/inc/env.php';

mx_load_env(__DIR__ . '/.env');

$host = mx_env('DB_HOST', 'localhost') ?? 'localhost';
$user = mx_env('DB_USER', 'root') ?? 'root';
$pass = mx_env('DB_PASSWORD', '') ?? '';
$name = mx_env('DB_NAME', 'sistema') ?? 'sistema';

$conexion = mysqli_connect($host, $user, $pass, $name);
if (!$conexion) {
    die('Error al conectar: ' . mysqli_connect_error());
}

mysqli_set_charset($conexion, 'utf8mb4');
