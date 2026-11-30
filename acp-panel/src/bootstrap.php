<?php

declare(strict_types=1);

define('ROOT', dirname(__DIR__));

spl_autoload_register(static function (string $class): void {
    if (strncmp($class, 'App\\', 4) !== 0) {
        return;
    }
    $file = ROOT . '/src/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require ROOT . '/src/helpers.php';

App\Config::load(ROOT . '/.env');

date_default_timezone_set(App\Config::get('APP_TIMEZONE', 'UTC') ?? 'UTC');

$debug = App\Config::bool('APP_DEBUG');
error_reporting(E_ALL);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');

set_exception_handler(static function (Throwable $e) use ($debug): void {
    error_log((string) $e);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    echo $debug
        ? '<pre>' . e((string) $e) . '</pre>'
        : '<h1>500 Internal Server Error</h1><p>Something went wrong. Details were written to the server log.</p>';
});
