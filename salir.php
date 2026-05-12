<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/inc/paths.php';
session_unset();
session_destroy();
header('Location: ' . mx_asset('login.php'));
exit;
