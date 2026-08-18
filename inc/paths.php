<?php

declare(strict_types=1);

/**
 * Ruta URL del proyecto (p. ej. /MAXXI_EXPRESS) calculada desde DOCUMENT_ROOT,
 * con respaldo a SCRIPT_NAME. Evita redirecciones rotas y CSS 404.
 */
function mx_public_base(): string
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    $cached = '';
    $docPath = $_SERVER['DOCUMENT_ROOT'] ?? '';
    $doc = $docPath !== '' ? realpath($docPath) : false;
    $app = realpath(__DIR__ . '/..');
    if ($doc !== false && $app !== false) {
        $doc = str_replace('\\', '/', $doc);
        $app = str_replace('\\', '/', $app);
        if (str_starts_with($app, $doc)) {
            $rel = trim(substr($app, strlen($doc)), '/');
            if ($rel !== '') {
                $cached = '/' . $rel;
            }
        }
    }
    if ($cached === '' && !empty($_SERVER['SCRIPT_NAME'])) {
        $dir = dirname(str_replace('\\', '/', (string) $_SERVER['SCRIPT_NAME']));
        $dir = trim($dir, '/');
        if ($dir !== '' && $dir !== '.') {
            $cached = '/' . $dir;
        }
    }

    return $cached;
}

function mx_asset(string $file): string
{
    $file = ltrim($file, '/');
    $base = mx_public_base();

    return $base === '' ? '/' . $file : $base . '/' . $file;
}

function mx_request_is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }

    return strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}

/** URL absoluta (Mercado Pago y enlaces públicos). */
function mx_absolute_asset(string $file): string
{
    $path = mx_asset($file);
    foreach (['APP_PUBLIC_URL', 'RENDER_EXTERNAL_URL'] as $key) {
        $raw = getenv($key);
        if ($raw === false) {
            $raw = $_SERVER[$key] ?? '';
        }
        $base = is_string($raw) ? rtrim(trim($raw), '/') : '';
        if ($base !== '') {
            return $base . $path;
        }
    }
    $scheme = mx_request_is_https() ? 'https' : 'http';
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');

    return $scheme . '://' . $host . $path;
}

function mx_print_stylesheet(): void
{
    static $printed = false;
    if ($printed) {
        return;
    }
    $printed = true;

    $path = dirname(__DIR__) . '/estilos.css';
    if (!is_readable($path)) {
        echo '<link rel="stylesheet" href="'
            . htmlspecialchars(mx_asset('estilos.css'), ENT_QUOTES, 'UTF-8')
            . '">';

        return;
    }

    $mtime = (int) filemtime($path);
    $href = 'estilos.css?v=' . $mtime;
    echo '<link rel="stylesheet" href="'
        . htmlspecialchars($href, ENT_QUOTES, 'UTF-8')
        . '">' . "\n    ";
    echo '<style id="mx-estilos">' . file_get_contents($path) . '</style>';
}
