<?php

declare(strict_types=1);

/** Variante visual coherente con el nombre/tipo de producto. */
function mx_catalog_art_variant(string $imagenKey): string
{
    return match ($imagenKey) {
        'cusquena-dorada' => 'beer-can-gold',
        'cusquena-negra', 'cristal' => 'beer-can-dark',
        'pilsen-callao' => 'beer-can-blue',
        'corona', 'heineken' => 'beer-bottle',
        'sixpack-cusquena', 'sixpack-pilsen' => 'beer-six',
        'balde-cerveza' => 'beer-bucket',
        'pisco-queirolo', 'pisco-porton' => 'bottle-pisco',
        'ron-cartavio', 'ron-flor-cana' => 'bottle-ron',
        'vodka-absolut' => 'bottle-vodka',
        'whisky-jw-red', 'whisky-old-parr' => 'bottle-whisky',
        'fernet', 'jagermeister' => 'bottle-herbal',
        'gin-tanqueray' => 'bottle-gin',
        'vino-casillero' => 'bottle-wine',
        'tequila-cuervo' => 'bottle-tequila',
        'vape-elfbar', 'vape-lost-mary', 'vape-mango' => 'vape-stick',
        'vape-vuse-kit', 'vape-vuse-pod' => 'vape-pod',
        'marlboro-rojo', 'marlboro-ice', 'lucky-strike', 'pall-mall' => 'cigarettes',
        'red-bull', 'monster', 'speed-max' => 'energy-can',
        'ginger-ale' => 'soda-bottle',
        'hielo' => 'ice-bag',
        'agua-san-luis' => 'water-bottle',
        'lays', 'doritos' => 'chips',
        'mani' => 'peanuts',
        'toblerone' => 'chocolate',
        'combo-chita-licor', 'combo-viernes', 'combo-noche-licorera', 'combo-rider-premium' => 'combo-liquor',
        'combo-sixpack-noche', 'combo-tambo-killer' => 'combo-beer',
        'combo-vape-energy' => 'combo-vape',
        default => mx_catalog_art_variant_guess($imagenKey),
    };
}

function mx_catalog_art_variant_guess(string $key): string
{
    if (str_contains($key, 'combo')) {
        return 'combo-mix';
    }
    if (str_contains($key, 'vape')) {
        return 'vape-stick';
    }
    if (str_contains($key, 'marlboro') || str_contains($key, 'cigar')) {
        return 'cigarettes';
    }
    if (str_contains($key, 'cerveza') || str_contains($key, 'pilsen') || str_contains($key, 'cusquena')) {
        return 'beer-can-gold';
    }
    if (str_contains($key, 'whisky') || str_contains($key, 'ron') || str_contains($key, 'vodka') || str_contains($key, 'pisco')) {
        return 'bottle-liquor';
    }
    if (str_contains($key, 'hielo')) {
        return 'ice-bag';
    }
    if (str_contains($key, 'red-bull') || str_contains($key, 'monster') || str_contains($key, 'energy')) {
        return 'energy-can';
    }
    if (str_contains($key, 'snack') || str_contains($key, 'lays') || str_contains($key, 'dorito')) {
        return 'chips';
    }

    return 'generic-box';
}

function mx_catalog_art_svg(string $imagenKey, string $size = 'lg'): string
{
    $variant = mx_catalog_art_variant($imagenKey);
    $class = 'mx-prod-art mx-prod-art--' . $size . ' mx-prod-art--' . preg_replace('/[^a-z0-9-]/', '', $variant);
    $inner = mx_catalog_art_svg_inner($variant);

    return '<svg class="' . htmlspecialchars($class, ENT_QUOTES, 'UTF-8') . '" viewBox="0 0 120 100" role="img" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">'
        . $inner . '</svg>';
}

function mx_catalog_product_visual_html(string $imagenKey, string $size = 'lg'): string
{
    $sizeClass = $size === 'sm' ? 'prod-art-wrap--sm' : 'prod-art-wrap--lg';

    return '<div class="prod-art-wrap ' . $sizeClass . ' prod-art-wrap--' . htmlspecialchars(preg_replace('/[^a-z0-9-]/', '', mx_catalog_art_variant($imagenKey)), ENT_QUOTES, 'UTF-8') . '">'
        . mx_catalog_art_svg($imagenKey, $size)
        . '</div>';
}

function mx_catalog_art_svg_inner(string $variant): string
{
  $bg = '<rect width="120" height="100" rx="10" fill="#0f1728"/>';

    return match ($variant) {
        'beer-can-gold' => $bg . '
            <rect x="42" y="18" width="36" height="62" rx="6" fill="#f59e0b" stroke="#fcd34d" stroke-width="2"/>
            <rect x="46" y="28" width="28" height="18" rx="2" fill="#fef3c7" opacity="0.9"/>
            <text x="60" y="40" text-anchor="middle" font-size="7" font-family="sans-serif" fill="#92400e" font-weight="700">CERVEZA</text>
            <ellipse cx="60" cy="18" rx="18" ry="4" fill="#d97706"/>',
        'beer-can-dark' => $bg . '
            <rect x="42" y="18" width="36" height="62" rx="6" fill="#422006" stroke="#78350f" stroke-width="2"/>
            <rect x="46" y="28" width="28" height="18" rx="2" fill="#1c1917" opacity="0.85"/>
            <text x="60" y="40" text-anchor="middle" font-size="7" font-family="sans-serif" fill="#fcd34d" font-weight="700">NEGRA</text>
            <ellipse cx="60" cy="18" rx="18" ry="4" fill="#292524"/>',
        'beer-can-blue' => $bg . '
            <rect x="42" y="18" width="36" height="62" rx="6" fill="#1d4ed8" stroke="#60a5fa" stroke-width="2"/>
            <rect x="46" y="28" width="28" height="18" rx="2" fill="#dbeafe"/>
            <text x="60" y="40" text-anchor="middle" font-size="7" font-family="sans-serif" fill="#1e3a8a" font-weight="700">PILSEN</text>
            <ellipse cx="60" cy="18" rx="18" ry="4" fill="#1e40af"/>',
        'beer-bottle' => $bg . '
            <path d="M52 22h16v8c0 4-8 6-8 10v38H52V40c0-4-8-6-8-10v-8h8z" fill="#fef08a" stroke="#ca8a04" stroke-width="1.5"/>
            <rect x="50" y="48" width="20" height="24" rx="2" fill="#facc15" opacity="0.5"/>
            <rect x="54" y="14" width="12" height="10" rx="2" fill="#854d0e"/>',
        'beer-six' => $bg . '
            <rect x="22" y="32" width="14" height="36" rx="3" fill="#f59e0b"/>
            <rect x="38" y="32" width="14" height="36" rx="3" fill="#d97706"/>
            <rect x="54" y="32" width="14" height="36" rx="3" fill="#f59e0b"/>
            <rect x="70" y="32" width="14" height="36" rx="3" fill="#d97706"/>
            <rect x="86" y="32" width="14" height="36" rx="3" fill="#fbbf24"/>
            <rect x="18" y="28" width="86" height="44" rx="4" fill="none" stroke="#00e7b8" stroke-width="1.5" stroke-dasharray="4 2"/>
            <text x="60" y="24" text-anchor="middle" font-size="8" fill="#94a3b8" font-family="sans-serif">x6</text>',
        'beer-bucket' => $bg . '
            <path d="M28 42h64l-6 40H34z" fill="#334155" stroke="#64748b" stroke-width="1.5"/>
            <circle cx="45" cy="52" r="6" fill="#f59e0b"/><circle cx="60" cy="50" r="6" fill="#d97706"/><circle cx="75" cy="52" r="6" fill="#fbbf24"/>
            <text x="60" y="38" text-anchor="middle" font-size="8" fill="#00e7b8" font-family="sans-serif">12</text>',
        'bottle-pisco' => $bg . mx_catalog_svg_liquor_bottle('#f5e6c8', '#a16207', 'PISCO'),
        'bottle-ron' => $bg . mx_catalog_svg_liquor_bottle('#d97706', '#78350f', 'RON'),
        'bottle-vodka' => $bg . mx_catalog_svg_liquor_bottle('#e2e8f0', '#64748b', 'VODKA'),
        'bottle-whisky' => $bg . mx_catalog_svg_liquor_bottle('#b45309', '#451a03', 'WHISKY'),
        'bottle-herbal' => $bg . mx_catalog_svg_liquor_bottle('#166534', '#052e16', 'HERBAL'),
        'bottle-gin' => $bg . mx_catalog_svg_liquor_bottle('#cffafe', '#0e7490', 'GIN'),
        'bottle-wine' => $bg . '
            <path d="M54 20h12v10c0 8 10 12 10 22v32H44V52c0-10 10-14 10-22V20z" fill="#7f1d1d" stroke="#fca5a5" stroke-width="1.5"/>
            <ellipse cx="60" cy="58" rx="8" ry="10" fill="#450a0a" opacity="0.5"/>',
        'bottle-tequila' => $bg . mx_catalog_svg_liquor_bottle('#fef9c3', '#ca8a04', 'TEQ'),
        'bottle-liquor' => $bg . mx_catalog_svg_liquor_bottle('#cbd5e1', '#475569', '750'),
        'vape-stick' => $bg . '
            <rect x="48" y="20" width="24" height="58" rx="10" fill="#1e293b" stroke="#00e7b8" stroke-width="2"/>
            <rect x="52" y="26" width="16" height="20" rx="4" fill="#a855f7" opacity="0.8"/>
            <circle cx="60" cy="72" r="4" fill="#00e7b8" opacity="0.6"/>
            <path d="M56 14h8v8h-8z" fill="#64748b"/>',
        'vape-pod' => $bg . '
            <rect x="40" y="30" width="40" height="44" rx="8" fill="#312e81" stroke="#818cf8" stroke-width="2"/>
            <rect x="48" y="38" width="24" height="14" rx="3" fill="#c4b5fd"/>
            <rect x="52" y="58" width="16" height="10" rx="2" fill="#00e7b8" opacity="0.7"/>',
        'cigarettes' => $bg . '
            <rect x="32" y="36" width="56" height="36" rx="4" fill="#f8fafc" stroke="#94a3b8" stroke-width="1.5"/>
            <rect x="36" y="40" width="48" height="12" fill="#dc2626"/>
            <text x="60" y="49" text-anchor="middle" font-size="7" fill="#fff" font-family="sans-serif" font-weight="700">20</text>
            <line x1="38" y1="58" x2="82" y2="58" stroke="#cbd5e1" stroke-width="2"/>',
        'energy-can' => $bg . '
            <rect x="40" y="22" width="40" height="56" rx="8" fill="#1e3a8a" stroke="#3b82f6" stroke-width="2"/>
            <path d="M52 38h16l-8 22z" fill="#fbbf24"/>
            <text x="60" y="34" text-anchor="middle" font-size="7" fill="#93c5fd" font-family="sans-serif">ENERGY</text>',
        'soda-bottle' => $bg . '
            <path d="M50 18h20v12c0 6-10 8-10 14v36H50V44c0-6-10-8-10-14V18h10z" fill="#fef2f2" stroke="#f87171" stroke-width="1.5"/>
            <text x="60" y="52" text-anchor="middle" font-size="6" fill="#b91c1c" font-family="sans-serif">GINGER</text>',
        'ice-bag' => $bg . '
            <path d="M34 38h52l-8 36H42z" fill="#e0f2fe" stroke="#7dd3fc" stroke-width="2"/>
            <circle cx="48" cy="50" r="3" fill="#fff"/><circle cx="60" cy="46" r="4" fill="#fff"/><circle cx="72" cy="52" r="3" fill="#fff"/>
            <text x="60" y="64" text-anchor="middle" font-size="8" fill="#0369a1" font-family="sans-serif">HIELO</text>',
        'water-bottle' => $bg . '
            <path d="M48 20h24v10c0 6-12 8-12 16v34H48V46c0-8-12-10-12-16V20z" fill="#bae6fd" stroke="#0ea5e9" stroke-width="1.5" opacity="0.9"/>
            <text x="60" y="55" text-anchor="middle" font-size="7" fill="#0369a1" font-family="sans-serif">AGUA</text>',
        'chips' => $bg . '
            <path d="M30 42h60l-6 32H36z" fill="#ea580c" stroke="#fdba74" stroke-width="2"/>
            <ellipse cx="50" cy="50" rx="10" ry="6" fill="#fbbf24" transform="rotate(-20 50 50)"/>
            <ellipse cx="70" cy="52" rx="10" ry="6" fill="#fde047" transform="rotate(15 70 52)"/>',
        'peanuts' => $bg . '
            <rect x="34" y="40" width="52" height="34" rx="6" fill="#fef3c7" stroke="#d97706" stroke-width="1.5"/>
            <ellipse cx="50" cy="54" rx="8" ry="5" fill="#b45309"/><ellipse cx="68" cy="52" rx="7" ry="4" fill="#92400e"/>',
        'chocolate' => $bg . '
            <rect x="38" y="38" width="44" height="40" rx="4" fill="#422006" stroke="#fbbf24" stroke-width="2"/>
            <path d="M42 42h12v12H42zm16 0h12v12H58zm-16 16h12v12H42zm16 0h12v12H58z" fill="#fbbf24" opacity="0.5"/>',
        'combo-liquor' => $bg . mx_catalog_svg_combo(['#a16207', '#00e7b8', '#64748b']),
        'combo-beer' => $bg . mx_catalog_svg_combo(['#f59e0b', '#fbbf24', '#ea580c']),
        'combo-vape' => $bg . mx_catalog_svg_combo(['#a855f7', '#1d4ed8', '#00e7b8']),
        'combo-mix' => $bg . '
            <rect x="20" y="28" width="80" height="48" rx="8" fill="#1e293b" stroke="#00e7b8" stroke-width="2"/>
            <text x="60" y="58" text-anchor="middle" font-size="11" fill="#00e7b8" font-family="sans-serif" font-weight="700">COMBO</text>
            <circle cx="36" cy="44" r="8" fill="#f59e0b"/><rect x="68" y="36" width="14" height="22" rx="3" fill="#a855f7"/>',
        default => $bg . '
            <rect x="35" y="32" width="50" height="40" rx="6" fill="#1e293b" stroke="#00e7b8" stroke-width="2"/>
            <text x="60" y="58" text-anchor="middle" font-size="10" fill="#94a3b8" font-family="sans-serif">MX</text>',
    };
}

function mx_catalog_svg_liquor_bottle(string $fill, string $stroke, string $label): string
{
    $label = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');

    return '
        <path d="M50 18h20v10c0 5-10 7-10 12v42H50V40c0-5-10-7-10-12V18z" fill="' . $fill . '" stroke="' . $stroke . '" stroke-width="2"/>
        <rect x="52" y="44" width="16" height="20" rx="2" fill="' . $stroke . '" opacity="0.25"/>
        <text x="60" y="56" text-anchor="middle" font-size="7" fill="' . $stroke . '" font-family="sans-serif" font-weight="700">' . $label . '</text>
        <text x="60" y="66" text-anchor="middle" font-size="6" fill="#94a3b8" font-family="sans-serif">750ml</text>';
}

/** @param list<string> $colors */
function mx_catalog_svg_combo(array $colors): string
{
    $c0 = $colors[0] ?? '#00e7b8';
    $c1 = $colors[1] ?? '#f59e0b';
    $c2 = $colors[2] ?? '#a855f7';

    return '
        <rect x="18" y="26" width="84" height="52" rx="8" fill="#0b1220" stroke="#00e7b8" stroke-width="2"/>
        <circle cx="38" cy="48" r="10" fill="' . $c0 . '"/>
        <rect x="52" y="38" width="14" height="28" rx="3" fill="' . $c1 . '"/>
        <rect x="72" y="40" width="18" height="24" rx="4" fill="' . $c2 . '"/>
        <text x="60" y="68" text-anchor="middle" font-size="9" fill="#00e7b8" font-family="sans-serif" font-weight="700">COMBO</text>';
}
