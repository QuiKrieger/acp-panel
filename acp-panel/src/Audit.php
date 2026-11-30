<?php

declare(strict_types=1);

namespace App;

final class Audit
{
    /**
     * @param array{id:int|null,username:string}|null $actor defaults to the logged-in user
     */
    public static function log(string $action, ?string $target = null, ?array $actor = null): void
    {
        if ($actor === null) {
            $u     = Auth::user();
            $actor = ['id' => $u ? (int) $u['id'] : null, 'username' => $u ? (string) $u['username'] : ''];
        }
        Database::execute(
            'INSERT INTO audit_log (user_id, username, action, target, ip, created_at) VALUES (?, ?, ?, ?, ?, ?)',
            [$actor['id'], substr($actor['username'], 0, 64), $action, $target !== null ? substr($target, 0, 190) : null, Http::ip(), time()]
        );
    }
}
