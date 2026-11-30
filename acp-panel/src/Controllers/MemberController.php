<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Audit;
use App\Auth;
use App\Csrf;
use App\Database;
use App\Format;
use App\Http;
use App\Library;
use App\Members;
use App\Session;
use App\View;

/** Member directory, public member profiles and the member's own account page. */
final class MemberController
{
    private const PER_PAGE = 20;

    public function index(): void
    {
        $q      = str_cut(trim(Http::query('q')), 40);
        $page   = max(1, (int) Http::query('seite'));
        $where  = "u.active = 1 AND u.display_name <> ''";
        $params = [];
        if ($q !== '') {
            $where   .= " AND u.display_name LIKE ? ESCAPE '!'";
            $params[] = '%' . Database::likeEscape($q) . '%';
        }
        $total = (int) Database::value("SELECT COUNT(*) FROM users u WHERE $where", $params);
        $rows  = Database::all(
            "SELECT u.id, u.display_name, u.role, u.created_at,
                    (SELECT COUNT(*) FROM user_games g WHERE g.user_id = u.id AND g.status = 'playing')   AS playing,
                    (SELECT COUNT(*) FROM user_games g WHERE g.user_id = u.id AND g.status = 'completed') AS completed,
                    (SELECT COUNT(*) FROM user_games g WHERE g.user_id = u.id AND g.status = 'backlog')   AS backlog
               FROM users u WHERE $where
           ORDER BY LOWER(u.display_name) LIMIT " . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE),
            $params
        );
        foreach ($rows as &$r) {
            $r['platforms'] = array_column(Database::all(
                'SELECT p.name FROM user_platforms up JOIN platforms p ON p.id = up.platform_id WHERE up.user_id = ? ORDER BY p.sort_order, p.name',
                [$r['id']]
            ), 'name');
        }
        unset($r);

        View::render('members/index', [
            'title' => 'Mitglieder', 'members' => $rows, 'q' => $q, 'total' => $total,
            'page' => $page, 'pages' => max(1, (int) ceil($total / self::PER_PAGE)),
        ]);
    }

    public function show(int $id): void
    {
        $m = Database::one("SELECT id, display_name, about, role, created_at, last_login FROM users WHERE id = ? AND active = 1 AND display_name <> ''", [$id]);
        if ($m === null) {
            Http::abort(404, 'Dieses Mitglied gibt es nicht.');
        }
        $games = [];
        foreach (array_keys(Library::STATUSES) as $status) {
            $games[$status] = Database::all(
                'SELECT g.id, g.name, p.name AS platform
                   FROM user_games ug JOIN games g ON g.id = ug.game_id LEFT JOIN platforms p ON p.id = ug.platform_id
                  WHERE ug.user_id = ? AND ug.status = ? ORDER BY ug.updated_at DESC LIMIT 100',
                [$id, $status]
            );
        }
        View::render('members/show', [
            'title'     => (string) $m['display_name'],
            'm'         => $m,
            'aboutHtml' => Format::text((string) $m['about']),
            'platforms' => array_column(Database::all(
                'SELECT p.name FROM user_platforms up JOIN platforms p ON p.id = up.platform_id WHERE up.user_id = ? ORDER BY p.sort_order, p.name',
                [$id]
            ), 'name'),
            'games'     => $games,
            'isMe'      => (int) Auth::user()['id'] === $id,
        ]);
    }

    // ---- own account -----------------------------------------------------

    public function account(): void
    {
        $this->renderAccount([], [], $this->profile());
    }

    public function updateProfile(): void
    {
        $id    = (int) Auth::user()['id'];
        $name  = Members::normalizeName(input('display_name'));
        $about = input('about');

        $errors = [];
        // Reserved names only apply to normal members; staff may keep a team name.
        if (($e = Members::displayNameError($name, $id, !Auth::isStaff())) !== null) {
            $errors['display_name'] = $e;
        }
        if (($e = Members::aboutError($about)) !== null) {
            $errors['about'] = $e;
        }
        $profile = ['display_name' => $name, 'about' => $about];
        if ($errors) {
            $this->renderAccount([], $errors, $profile, 422);
            return;
        }

        Database::execute('UPDATE users SET display_name = ?, about = ? WHERE id = ?', [$name, $about, $id]);
        Members::savePlatforms($id, $_POST['platforms'] ?? []);
        Audit::log('account.profile_update', 'user:' . $id);
        Session::flash('success', 'Profil gespeichert.');
        redirect('/konto');
    }

    public function changePassword(): void
    {
        $user    = Auth::user();
        $current = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
        $new     = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
        $repeat  = is_string($_POST['repeat_password'] ?? null) ? $_POST['repeat_password'] : '';

        $row    = Database::one('SELECT password_hash FROM users WHERE id = ?', [$user['id']]);
        $errors = [];
        if ($row === null || strlen($current) > Auth::PASSWORD_MAX || !password_verify($current, $row['password_hash'])) {
            $errors['current_password'] = 'Das aktuelle Passwort ist falsch.';
        }
        if (($e = Auth::passwordError($new, (string) $user['username'])) !== null) {
            $errors['new_password'] = $e;
        }
        if ($new !== $repeat) {
            $errors['repeat_password'] = 'Die beiden Passwörter stimmen nicht überein.';
        }
        if ($errors) {
            $this->renderAccount($errors, [], $this->profile(), 422);
            return;
        }

        Database::execute('UPDATE users SET password_hash = ? WHERE id = ?', [Auth::hash($new), $user['id']]);
        session_regenerate_id(true);
        Csrf::rotate();
        Audit::log('account.password_change', 'user:' . $user['id']);
        Session::flash('success', 'Passwort geändert.');
        redirect('/konto');
    }

    /** Members can delete their own account (staff accounts are managed by an admin). */
    public function deleteAccount(): void
    {
        $user = Auth::user();
        if ($user['role'] !== Auth::ROLE_MEMBER) {
            Http::abort(403, 'Team-Konten werden von einem Admin verwaltet.');
        }
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $row      = Database::one('SELECT password_hash FROM users WHERE id = ?', [$user['id']]);
        if ($row === null || strlen($password) > Auth::PASSWORD_MAX || !password_verify($password, $row['password_hash'])) {
            $this->renderAccount([], [], $this->profile(), 422, 'Zum Löschen musst du dein Passwort richtig eingeben.');
            return;
        }

        $id = (int) $user['id'];
        Audit::log('account.delete', 'user:' . $id);
        $games = array_map('intval', array_column(Database::all('SELECT game_id FROM user_games WHERE user_id = ?', [$id]), 'game_id'));
        Database::execute('DELETE FROM users WHERE id = ?', [$id]);
        foreach ($games as $gid) {
            Library::pruneGame($gid);
        }
        Auth::logout();
        Session::flash('success', 'Dein Konto wurde gelöscht.');
        redirect('/');
    }

    /** @return array<string,mixed> */
    private function profile(): array
    {
        return Database::one('SELECT display_name, about FROM users WHERE id = ?', [Auth::user()['id']]) ?? [];
    }

    /** @param array<string,string> $pwErrors @param array<string,string> $profileErrors @param array<string,mixed> $profile */
    private function renderAccount(array $pwErrors, array $profileErrors, array $profile, int $status = 200, ?string $deleteError = null): void
    {
        View::render('members/account', [
            'title'         => 'Mein Konto',
            'pwErrors'      => $pwErrors,
            'profileErrors' => $profileErrors,
            'deleteError'   => $deleteError,
            'profile'       => $profile,
            'platforms'     => Database::all('SELECT id, name FROM platforms ORDER BY sort_order, name'),
            'owned'         => Members::platformIds((int) Auth::user()['id']),
            'canDelete'     => Auth::user()['role'] === Auth::ROLE_MEMBER,
        ], $status);
    }
}
