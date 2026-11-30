<?php

declare(strict_types=1);

namespace App;

final class View
{
    /** @param array<string,mixed> $data */
    public static function render(string $template, array $data = [], int $status = 200, string $layout = 'site'): void
    {
        http_response_code($status);
        $content = self::capture($template, $data);
        echo self::capture('layouts/' . $layout, $data + ['content' => $content]);
    }

    /** Admin area page: same shell as the public site, with the admin navigation. @param array<string,mixed> $data */
    public static function admin(string $template, array $data = [], int $status = 200): void
    {
        self::render('admin/' . $template, $data, $status, 'admin');
    }

    /** @param array<string,mixed> $data */
    public static function partial(string $name, array $data = []): void
    {
        echo self::capture('partials/' . $name, $data);
    }

    /** @param array<string,mixed> $data */
    private static function capture(string $template, array $data): string
    {
        // Template names are internal constants, never user input.
        extract($data, EXTR_SKIP);
        ob_start();
        require ROOT . '/templates/' . $template . '.php';
        return (string) ob_get_clean();
    }
}
