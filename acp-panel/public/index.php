<?php

declare(strict_types=1);

// PHP built-in dev server: let it serve existing static files (assets) itself.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . (string) parse_url((string) $_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file)) {
        return false;
    }
}

require __DIR__ . '/../src/bootstrap.php';

App\Http::sendSecurityHeaders();

// Anonymous visitors of the public site don't get a session (no cookie, no server-side state).
// A session is started for the login/admin area, or when a session cookie is already present.
$path = App\Http::path();
if (isset($_COOKIE['acp_session']) || $path === '/login' || $path === '/registrieren' || $path === '/logout' || str_starts_with($path, '/admin')) {
    App\Session::start();
}

/** @var App\Router $router */
$router = require ROOT . '/src/routes.php';
$router->dispatch($_SERVER['REQUEST_METHOD'], $path);
