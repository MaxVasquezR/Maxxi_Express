<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/inc/paths.php';
$eraCliente = ($_SESSION['rol'] ?? '') === 'Cliente';
session_unset();
session_destroy();
header('Location: ' . mx_asset($eraCliente ? 'app.php' : 'registro_cliente.php?tab=equipo'));
exit;
