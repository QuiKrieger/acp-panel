<?php

declare(strict_types=1);

namespace App;

/**
 * CSRF protection. The Router calls verify() for EVERY POST request, so a
 * forgotten check in a controller is impossible; a form that forgets
 * csrf_field() simply fails closed.
 */
final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf']) || !is_string($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(self::token()) . '">';
    }

    public static function rotate(): void
    {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }

    public static function verify(): void
    {
        $sent = $_POST['_csrf'] ?? '';
        if (!is_string($sent) || !hash_equals(self::token(), $sent) || !self::originMatches()) {
            Http::abort(403, 'Invalid or expired form token. Please go back, reload the page and try again.');
        }
    }

    /**
     * Defence in depth on top of the token:
     *  1. Browsers send Sec-Fetch-Site on every request and it cannot be set by a
     *     web page; a state-changing POST must be 'same-origin'.
     *  2. Older browsers: if an Origin header is present it must match our host.
     * (Non-browser clients such as curl send neither and are not a CSRF vector.)
     */
    private static function originMatches(): bool
    {
        $site = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? null;
        if ($site !== null) {
            return $site === 'same-origin';
        }

        $origin = $_SERVER['HTTP_ORIGIN'] ?? null;
        if ($origin === null) {
            return true;
        }
        $parts = parse_url((string) $origin);
        if (!is_array($parts) || empty($parts['host'])) {
            return false;
        }
        $originHost = strtolower($parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : ''));
        return $originHost === strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    }
}
