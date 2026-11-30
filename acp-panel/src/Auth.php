<?php

declare(strict_types=1);

namespace App;

final class Auth
{
    public const ROLE_ADMIN  = 'admin';
    public const ROLE_EDITOR = 'editor';
    public const ROLE_MEMBER = 'member';
    public const ROLES       = [self::ROLE_ADMIN, self::ROLE_EDITOR, self::ROLE_MEMBER];

    public const MAX_FAILS_PER_USER = 5;
    public const MAX_FAILS_PER_IP   = 20;
    public const LOCK_WINDOW        = 900; // seconds

    public const PASSWORD_MIN = 10;
    public const PASSWORD_MAX = 200;

    /** @var array<string,mixed>|null */
    private static ?array $user = null;
    private static bool $loaded = false;

    /** Currently logged-in user (fresh from the DB on every request), or null. */
    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$user;
        }
        self::$loaded = true;

        $id = $_SESSION['uid'] ?? null;
        if (!is_int($id)) {
            return self::$user = null;
        }
        $u = Database::one('SELECT id, username, email, role, active, display_name FROM users WHERE id = ?', [$id]);
        if ($u === null || (int) $u['active'] !== 1) {
            // Deleted or deactivated while logged in: kill the session immediately.
            Session::destroy();
            return self::$user = null;
        }
        return self::$user = $u;
    }

    public static function isAdmin(): bool
    {
        return (self::user()['role'] ?? null) === self::ROLE_ADMIN;
    }

    /** Admin or editor: may use the admin area. Members may not. */
    public static function isStaff(): bool
    {
        $role = self::user()['role'] ?? null;
        return $role === self::ROLE_ADMIN || $role === self::ROLE_EDITOR;
    }

    /** Where to send someone right after logging in. */
    public static function home(): string
    {
        return self::isStaff() ? '/admin' : '/bibliothek';
    }

    /** Admin, or the owner of the record. */
    public static function canManage(?int $ownerId): bool
    {
        $u = self::user();
        if ($u === null) {
            return false;
        }
        return $u['role'] === self::ROLE_ADMIN || ($ownerId !== null && (int) $u['id'] === $ownerId);
    }

    /** @return 'ok'|'invalid'|'locked' */
    public static function attempt(string $username, string $password): string
    {
        $username = strtolower(trim($username));
        $ip       = Http::ip();
        $now      = time();

        Database::execute('DELETE FROM login_attempts WHERE created_at < ?', [$now - 86400]);

        $window = $now - self::LOCK_WINDOW;
        $byUser = (int) Database::value('SELECT COUNT(*) FROM login_attempts WHERE username = ? AND created_at > ?', [$username, $window]);
        $byIp   = (int) Database::value('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND created_at > ?', [$ip, $window]);
        if ($byUser >= self::MAX_FAILS_PER_USER || $byIp >= self::MAX_FAILS_PER_IP) {
            return 'locked';
        }

        $user = null;
        if ($username !== '' && strlen($password) <= self::PASSWORD_MAX) {
            $user = Database::one('SELECT id, username, password_hash, active FROM users WHERE username = ?', [$username]);
        }

        // Always run a hash verification, so response time doesn't reveal whether the user exists.
        $hash = $user['password_hash'] ?? self::dummyHash();
        $ok   = password_verify($password, $hash) && $user !== null && (int) $user['active'] === 1;

        if (!$ok) {
            Database::execute('INSERT INTO login_attempts (username, ip, created_at) VALUES (?, ?, ?)', [$username, $ip, $now]);
            Audit::log('login.failed', 'user:' . $username, ['id' => null, 'username' => $username]);
            return 'invalid';
        }

        Database::execute('DELETE FROM login_attempts WHERE username = ?', [$username]);

        if (password_needs_rehash($user['password_hash'], self::algo())) {
            Database::execute('UPDATE users SET password_hash = ? WHERE id = ?', [self::hash($password), $user['id']]);
        }
        Database::execute('UPDATE users SET last_login = ? WHERE id = ?', [$now, $user['id']]);

        // Prevent session fixation.
        session_regenerate_id(true);
        $_SESSION['uid'] = (int) $user['id'];
        Csrf::rotate();

        self::$loaded = false;
        self::$user   = null;
        Audit::log('login.success', 'user:' . $user['id'], ['id' => (int) $user['id'], 'username' => (string) $user['username']]);
        return 'ok';
    }

    public static function logout(): void
    {
        Audit::log('logout');
        Session::destroy();
        self::$loaded = false;
        self::$user   = null;
    }

    /** @return string|null error message, or null if the password is acceptable */
    public static function passwordError(string $password, string $username = ''): ?string
    {
        $len = str_len($password);
        if ($len < self::PASSWORD_MIN) {
            return 'Das Passwort muss mindestens ' . self::PASSWORD_MIN . ' Zeichen lang sein.';
        }
        if ($len > self::PASSWORD_MAX) {
            return 'Das Passwort darf höchstens ' . self::PASSWORD_MAX . ' Zeichen lang sein.';
        }
        if ($username !== '' && strtolower($password) === strtolower($username)) {
            return 'Das Passwort darf nicht dem Benutzernamen entsprechen.';
        }
        return null;
    }

    public static function hash(string $password): string
    {
        return password_hash($password, self::algo());
    }

    private static function algo(): string|int
    {
        return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
    }

    private static function dummyHash(): string
    {
        static $h = null;
        return $h ??= password_hash('not-a-real-password', self::algo());
    }
}
