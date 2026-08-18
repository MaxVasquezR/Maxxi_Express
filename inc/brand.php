<?php

declare(strict_types=1);

function mx_brand_suffix(): string
{
    return 'Maxxi Express';
}

function mx_brand_lockup(): string
{
    return '<span class="brand-word">Maxxi</span> <span class="brand-word-accent">Express</span>';
}

function mx_brand_tagline(): string
{
    return 'La tienda más rápida del mundo';
}

function mx_brand_mascot_name(): string
{
    return 'Chita';
}

/** Guepardo (chita): velocidad e innovación Maxxi Express. */
function mx_brand_cheetah_svg(string $size = 'md'): string
{
    static $instances = 0;
    $instances++;
    $uid = 'mxCh' . $instances;
    $class = 'mx-cheetah mx-cheetah--' . $size;

    return '<svg class="' . $class . '" viewBox="0 0 64 48" role="img" aria-label="Guepardo Maxxi Express" xmlns="http://www.w3.org/2000/svg">'
        . '<defs><linearGradient id="' . $uid . 'Body" x1="0%" y1="0%" x2="100%" y2="100%">'
        . '<stop offset="0%" stop-color="#fbbf24"/><stop offset="45%" stop-color="#f59e0b"/>'
        . '<stop offset="100%" stop-color="#d97706"/></linearGradient>'
        . '<linearGradient id="' . $uid . 'Spot" x1="0%" y1="0%" x2="0%" y2="100%">'
        . '<stop offset="0%" stop-color="#1a1208"/><stop offset="100%" stop-color="#3d2810"/></linearGradient></defs>'
        . '<ellipse cx="18" cy="38" rx="16" ry="4" fill="rgba(0,231,184,0.12)"/>'
        . '<path fill="url(#' . $uid . 'Body)" d="M8 32c2-8 8-14 16-16 4-1 8 0 12 2 6 3 10 8 12 14 1 4 0 8-2 10-3 3-8 4-14 4H20c-6 0-10-2-12-6-2-4-2-8 0-8z"/>'
        . '<path fill="url(#' . $uid . 'Spot)" opacity="0.85" d="M22 24c0-2 1-3 2-3s2 1 2 3-1 4-2 4-2-2-2-4zm10 2c1-1 2-1 3 0s0 3-1 4-2 1-3 0-3-1 0-3z"/>'
        . '<path fill="url(#' . $uid . 'Spot)" opacity="0.7" d="M30 18c2-1 5-1 7 1 2 2 3 5 2 8-1 2-4 3-7 2-3-1-5-4-4-7 1-2 2-4 2-4z"/>'
        . '<path fill="url(#' . $uid . 'Body)" d="M44 20c6-2 12 0 16 6 2 3 2 7 0 10-2 4-6 6-12 6-4 0-8-2-10-5 4-6 4-12 6-17z"/>'
        . '<circle cx="50" cy="26" r="2.2" fill="#0b1220"/><circle cx="50.5" cy="25.5" r="0.6" fill="#00e7b8"/>'
        . '<path fill="#f59e0b" d="M54 22l8-4-2 6-6 2z"/>'
        . '<path class="mx-cheetah-speed" stroke="#00e7b8" stroke-width="1.5" stroke-linecap="round" opacity="0.6" d="M4 28h12M2 32h10M6 24h8"/>'
        . '</svg>';
}

function mx_brand_lockup_with_mascot(string $cheetahSize = 'md'): string
{
    return '<span class="brand-lockup-row">'
        . mx_brand_cheetah_svg($cheetahSize)
        . '<span class="brand-lockup-text">' . mx_brand_lockup() . '</span>'
        . '</span>';
}
