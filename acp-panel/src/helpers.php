<?php

declare(strict_types=1);

use App\Config;
use App\Csrf;
use App\Http;

/** Escape a value for HTML output. Use for EVERY dynamic value in templates. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Build an internal URL (respects installation in a sub-directory). */
function url(string $path = '/'): string
{
    return Http::basePath() . $path;
}

/** Redirect to an internal path (never to a user-supplied absolute URL). */
function redirect(string $path): never
{
    header('Location: ' . url($path), true, 303);
    exit;
}

function csrf_field(): string
{
    return Csrf::field();
}

/** Trimmed string from POST; arrays and missing keys become ''. */
function input(string $key): string
{
    $v = $_POST[$key] ?? '';
    return is_string($v) ? trim($v) : '';
}

function site_name(): string
{
    return Config::get('SITE_NAME', 'Pixel Lounge') ?? 'Pixel Lounge';
}

function site_tagline(): string
{
    return Config::get('SITE_TAGLINE', 'Deine Gaming-Community: Spielstand teilen, Backlog sortieren, Tipps austauschen') ?? '';
}

function fmt_date(?int $timestamp): string
{
    return $timestamp ? date('d.m.Y H:i', $timestamp) : '–';
}

function fmt_day(?int $timestamp): string
{
    return $timestamp ? date('d.m.Y', $timestamp) : '–';
}

function fmt_size(?int $bytes): string
{
    if ($bytes === null) {
        return '–';
    }
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    if ($bytes < 1048576) {
        return number_format($bytes / 1024, 1, ',', '.') . ' KB';
    }
    return number_format($bytes / 1048576, 1, ',', '.') . ' MB';
}

/** Cut a string to at most $len characters (UTF-8 safe). */
function str_cut(string $s, int $len): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($s, 0, $len, 'UTF-8');
    }
    return preg_match('/^.{0,' . $len . '}/su', $s, $m) === 1 ? $m[0] : substr($s, 0, $len);
}

/** First letter of a name, upper-cased (for avatar circles). */
function initial(string $name): string
{
    $c = str_cut($name, 1);
    return function_exists('mb_strtoupper') ? mb_strtoupper($c, 'UTF-8') : strtoupper($c);
}

function str_len(string $s): int
{
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
}


/** Small inline SVG icon (24x24 grid, stroke = current text colour). Safe: fixed paths only. */
function icon(string $name): string
{
    static $paths = [
        'home'     => 'M3 11l9-8 9 8M5 10v10h5v-6h4v6h5V10',
        'news'     => 'M4 4h13v16H6a2 2 0 0 1-2-2V4zM17 8h3v10a2 2 0 0 1-2 2M8 8h5M8 12h5M8 16h5',
        'book'     => 'M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2V5zM4 19a2 2 0 0 0 2 2h13',
        'forum'    => 'M4 5h16v11H9l-5 4V5z',
        'users'    => 'M9 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7zM2 20c0-3.3 3-6 7-6s7 2.7 7 6M17 5a3 3 0 0 1 0 6M19 14c2 .6 3 2.4 3 4',
        'gamepad'  => 'M7 8h10a5 5 0 0 1 5 5v1a3 3 0 0 1-5.4 1.8L15 14H9l-1.6 1.8A3 3 0 0 1 2 14v-1a5 5 0 0 1 5-5zM8 10.5v3M6.5 12h3M16 11.5h.01M18 13.5h.01',
        'library'  => 'M4 4h4v16H4zM10 4h4v16h-4zM16.5 5.5l3.8 1-3.4 13-3.8-1z',
        'user'     => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21c0-4 3.6-7 8-7s8 3 8 7',
        'shield'   => 'M12 3l8 3v6c0 4.5-3.2 8-8 9-4.8-1-8-4.5-8-9V6l8-3z',
        'link'     => 'M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3A4 4 0 0 0 11 18.7l1-1',
        'star'     => 'M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9L12 3z',
        'login'    => 'M14 4h5v16h-5M10 8l4 4-4 4M14 12H3',
        'logout'   => 'M10 4H5v16h5M16 8l4 4-4 4M20 12H9',
        'plus'     => 'M12 5v14M5 12h14',
        'grid'     => 'M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z',
        'folder'   => 'M3 6a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6z',
        'list'     => 'M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01',
        'tag'      => 'M3 12V4h8l10 10-8 8L3 12zM7.5 8.5h.01',
        'globe'    => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18',
        'desktop'  => 'M3 5h18v11H3zM8 20h8M12 16v4',
    ];
    $d = $paths[$name] ?? $paths['star'];
    return '<svg class="ico" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $d . '"/></svg>';
}

/** One of 8 avatar colour classes, stable per name (inline styles are blocked by the CSP). */
function avatar_class(string $name): string
{
    return 'av-' . (crc32(strtolower($name)) % 8);
}
