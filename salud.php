<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');

if (!isset($conexion) || !($conexion instanceof mysqli)) {
    http_response_code(503);
    echo 'db';
    exit;
}

$r = mysqli_query($conexion, 'SELECT 1');
if ($r === false) {
    http_response_code(503);
    echo 'query';
    exit;
}

echo 'ok';
