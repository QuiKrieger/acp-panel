<?php

declare(strict_types=1);

namespace App;

/**
 * Minimal router. Every route MUST declare an access level, so "forgot the
 * auth check" cannot happen by omission:
 *   'public' – anyone
 *   'auth'   – any logged-in user (members included)
 *   'staff'  – logged-in admins and editors (admin area)
 *   'admin'  – logged-in admins only
 * All POST requests are CSRF-verified here, centrally.
 */
final class Router
{
    /** @var list<array{method:string,regex:string,handler:array{0:class-string,1:string},access:string}> */
    private array $routes = [];

    /** @param array{0:class-string,1:string} $handler */
    public function get(string $pattern, array $handler, string $access): void
    {
        $this->add('GET', $pattern, $handler, $access);
    }

    /** @param array{0:class-string,1:string} $handler */
    public function post(string $pattern, array $handler, string $access): void
    {
        $this->add('POST', $pattern, $handler, $access);
    }

    /** @param array{0:class-string,1:string} $handler */
    private function add(string $method, string $pattern, array $handler, string $access): void
    {
        if (!in_array($access, ['public', 'auth', 'staff', 'admin'], true)) {
            throw new \InvalidArgumentException('Invalid access level: ' . $access);
        }
        $regex = '#^' . preg_replace('#\{[a-z]+\}#', '(\d+)', $pattern) . '$#';
        $this->routes[] = ['method' => $method, 'regex' => $regex, 'handler' => $handler, 'access' => $access];
    }

    public function dispatch(string $method, string $path): void
    {
        $method        = $method === 'HEAD' ? 'GET' : strtoupper($method);
        $pathMatched   = false;

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $m)) {
                continue;
            }
            $pathMatched = true;
            if ($route['method'] !== $method) {
                continue;
            }

            if ($method === 'POST') {
                Csrf::verify();
            }

            $user = Auth::user();
            if ($route['access'] !== 'public' && $user === null) {
                if ($method === 'GET') {
                    redirect('/login');
                }
                Http::abort(403, 'Bitte melde dich zuerst an.');
            }
            if ($route['access'] === 'staff' && !Auth::isStaff()) {
                Http::abort(403, 'Dieser Bereich ist nur für das Team.');
            }
            if ($route['access'] === 'admin' && !Auth::isAdmin()) {
                Http::abort(403, 'Dieser Bereich ist nur für Administratoren.');
            }

            array_shift($m);
            $args = array_map('intval', $m);
            [$class, $action] = $route['handler'];
            (new $class())->$action(...$args);
            return;
        }

        if ($pathMatched) {
            header('Allow: GET, POST');
            Http::abort(405, 'Methode nicht erlaubt.');
        }
        Http::abort(404, 'Diese Seite gibt es nicht.');
    }
}
