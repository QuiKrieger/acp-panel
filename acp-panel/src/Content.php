<?php

declare(strict_types=1);

namespace App;

/** The content types of the portal. Add a type here (and in both schema files) to extend it. */
final class Content
{
    public const TYPES = [
        'news'     => ['label' => 'News',     'plural' => 'News',      'path' => '/news'],
        'tutorial' => ['label' => 'Guide',    'plural' => 'Guides',    'path' => '/tutorials'],
    ];

    public static function valid(string $type): bool
    {
        return isset(self::TYPES[$type]);
    }

    public static function label(string $type): string
    {
        return self::TYPES[$type]['label'] ?? $type;
    }

    public static function plural(string $type): string
    {
        return self::TYPES[$type]['plural'] ?? $type;
    }

    public static function publicPath(string $type, ?int $id = null): string
    {
        return (self::TYPES[$type]['path'] ?? '/') . ($id !== null ? '/' . $id : '');
    }
}
