<?php

declare(strict_types=1);

namespace App;

/** Rules for public member names and profile fields. */
final class Members
{
    public const RESERVED = ['admin', 'administrator', 'moderator', 'mod', 'team', 'redaktion', 'support', 'system', 'staff'];

    /** Collapse repeated spaces in a typed name. */
    public static function normalizeName(string $name): string
    {
        return preg_replace('/ {2,}/', ' ', trim($name)) ?? trim($name);
    }

    /** @return string|null error message */
    public static function displayNameError(string $name, int $exceptId = 0, bool $checkReserved = true): ?string
    {
        $len = str_len($name);
        if ($len < 3 || $len > 24) {
            return 'Der Spielername muss 3 bis 24 Zeichen lang sein.';
        }
        if (preg_match('/^[\p{L}\p{N}][\p{L}\p{N} _.\-]*[\p{L}\p{N}]$/u', $name) !== 1) {
            return 'Erlaubt sind Buchstaben, Ziffern, Leerzeichen sowie _ . - (nicht am Anfang oder Ende).';
        }
        $lower = Library::key($name);
        if ($checkReserved && in_array($lower, self::RESERVED, true)) {
            return 'Dieser Spielername ist reserviert.';
        }
        $taken = Database::one(
            "SELECT id FROM users WHERE LOWER(display_name) = ? AND id <> ?",
            [$lower, $exceptId]
        );
        // SQLite's LOWER() is ASCII-only: also compare in PHP to catch umlaut variants.
        if ($taken === null) {
            foreach (Database::all("SELECT id, display_name FROM users WHERE display_name <> '' AND id <> ?", [$exceptId]) as $row) {
                if (Library::key((string) $row['display_name']) === $lower) {
                    $taken = $row;
                    break;
                }
            }
        }
        return $taken !== null ? 'Dieser Spielername ist bereits vergeben.' : null;
    }

    public static function aboutError(string $about): ?string
    {
        return str_len($about) > 500 ? 'Der Text ist zu lang (maximal 500 Zeichen).' : null;
    }

    /** @return list<int> ids of the platforms the user owns */
    public static function platformIds(int $userId): array
    {
        return array_map('intval', array_column(
            Database::all('SELECT platform_id FROM user_platforms WHERE user_id = ?', [$userId]),
            'platform_id'
        ));
    }

    /** Replace the owned platforms by the submitted ids (unknown ids are ignored). @param mixed $submitted */
    public static function savePlatforms(int $userId, mixed $submitted): void
    {
        $valid = array_map('intval', array_column(Database::all('SELECT id FROM platforms'), 'id'));
        $ids   = [];
        foreach (is_array($submitted) ? $submitted : [] as $v) {
            if (is_string($v) && ctype_digit($v) && in_array((int) $v, $valid, true)) {
                $ids[(int) $v] = true;
            }
        }
        Database::execute('DELETE FROM user_platforms WHERE user_id = ?', [$userId]);
        foreach (array_keys($ids) as $pid) {
            Database::execute('INSERT INTO user_platforms (user_id, platform_id) VALUES (?, ?)', [$userId, $pid]);
        }
    }
}
