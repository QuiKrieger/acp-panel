<?php

declare(strict_types=1);

namespace App;

/** Game library: the status values and the game catalog helpers. */
final class Library
{
    public const STATUSES = [
        'playing'   => ['label' => 'Spiele ich gerade', 'short' => 'Spielt gerade',  'plural' => 'Spiele ich gerade'],
        'backlog'   => ['label' => 'Will ich spielen',  'short' => 'Backlog',        'plural' => 'Will ich spielen'],
        'completed' => ['label' => 'Durchgespielt',     'short' => 'Durchgespielt',  'plural' => 'Durchgespielt'],
        'dropped'   => ['label' => 'Abgebrochen',       'short' => 'Abgebrochen',    'plural' => 'Abgebrochen'],
    ];

    public const MAX_PER_USER = 500;
    public const NAME_MAX     = 80;

    public static function validStatus(string $status): bool
    {
        return isset(self::STATUSES[$status]);
    }

    public static function statusLabel(string $status): string
    {
        return self::STATUSES[$status]['label'] ?? $status;
    }

    /** Normalised lookup key, so "Zelda", "zelda " and "ZELDA" are one game. */
    public static function key(string $name): string
    {
        $name = preg_replace('/\s+/u', ' ', trim($name)) ?? $name;
        return function_exists('mb_strtolower') ? mb_strtolower($name, 'UTF-8') : strtolower($name);
    }

    /** Clean up a typed game name (collapse whitespace). */
    public static function cleanName(string $name): string
    {
        return preg_replace('/\s+/u', ' ', trim($name)) ?? trim($name);
    }

    /** @return string|null error message */
    public static function nameError(string $name): ?string
    {
        $len = str_len($name);
        if ($len < 2 || $len > self::NAME_MAX) {
            return 'Der Spielname muss 2 bis ' . self::NAME_MAX . ' Zeichen lang sein.';
        }
        if (preg_match('/[\x00-\x1F\x7F<>]/u', $name) === 1) {
            return 'Der Spielname enthält ungültige Zeichen.';
        }
        return null;
    }

    /** Find the game by name or create it. */
    public static function gameId(string $name): int
    {
        $key = self::key($name);
        $id  = Database::value('SELECT id FROM games WHERE name_key = ?', [$key]);
        if ($id !== null) {
            return (int) $id;
        }
        Database::execute('INSERT INTO games (name, name_key, created_at) VALUES (?, ?, ?)', [$name, $key, time()]);
        return Database::lastId();
    }

    /** Remove games nobody has in a library any more. */
    public static function pruneGame(int $gameId): void
    {
        Database::execute('DELETE FROM games WHERE id = ? AND NOT EXISTS (SELECT 1 FROM user_games WHERE game_id = ?)', [$gameId, $gameId]);
    }
}
