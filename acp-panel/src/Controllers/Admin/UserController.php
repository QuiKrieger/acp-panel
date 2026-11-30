<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Audit;
use App\Auth;
use App\Database;
use App\Http;
use App\Session;
use App\View;

final class UserController
{
    public function index(): void
    {
        View::admin('users/index', [
            'title' => 'Benutzer',
            'users' => Database::all(
                'SELECT u.id, u.username, u.email, u.role, u.active, u.last_login,
                        (SELECT COUNT(*) FROM posts p WHERE p.owner_id = u.id) AS post_count
                   FROM users u ORDER BY u.username'
            ),
        ]);
    }

    public function create(): void
    {
        $this->form('Neuer Benutzer', '/admin/users', ['username' => '', 'email' => '', 'role' => Auth::ROLE_EDITOR, 'active' => 1], [], false);
    }

    public function store(): void
    {
        $username = strtolower(input('username'));
        $email    = input('email');
        $role     = input('role');
        $password = $_POST['password'] ?? '';
        $password = is_string($password) ? $password : '';

        $errors = $this->validateCommon($username, $email, $role, 0);
        if (($e = Auth::passwordError($password, $username)) !== null) {
            $errors['password'] = $e;
        }
        if ($errors) {
            $this->form('Neuer Benutzer', '/admin/users', ['username' => $username, 'email' => $email, 'role' => $role, 'active' => 1], $errors, false, 422);
            return;
        }

        Database::execute(
            'INSERT INTO users (username, email, password_hash, role, active, created_at) VALUES (?, ?, ?, ?, 1, ?)',
            [$username, $email, Auth::hash($password), $role, time()]
        );
        Audit::log('user.create', 'user:' . Database::lastId());
        Session::flash('success', 'Benutzer angelegt.');
        redirect('/admin/users');
    }

    public function edit(int $id): void
    {
        $this->form('Benutzer bearbeiten', '/admin/users/' . $id, $this->find($id), [], true);
    }

    public function update(int $id): void
    {
        $user     = $this->find($id);
        $email    = input('email');
        $role     = input('role');
        $active   = input('active') === '1' ? 1 : 0;
        $password = $_POST['password'] ?? '';
        $password = is_string($password) ? $password : '';

        $errors = $this->validateCommon((string) $user['username'], $email, $role, $id, true);

        $self = (int) Auth::user()['id'] === $id;
        if ($self && ($role !== Auth::ROLE_ADMIN || $active !== 1)) {
            $errors['role'] = 'Du kannst dir weder die Admin-Rechte nehmen noch dich selbst deaktivieren.';
        }
        if (!$self && $user['role'] === Auth::ROLE_ADMIN && ($role !== Auth::ROLE_ADMIN || $active !== 1) && $this->otherActiveAdmins($id) === 0) {
            $errors['role'] = 'Es muss mindestens ein aktiver Admin übrig bleiben.';
        }
        if ($password !== '' && ($e = Auth::passwordError($password, (string) $user['username'])) !== null) {
            $errors['password'] = $e;
        }
        if ($errors) {
            $this->form('Benutzer bearbeiten', '/admin/users/' . $id, ['id' => $id, 'username' => $user['username'], 'email' => $email, 'role' => $role, 'active' => $active], $errors, true, 422);
            return;
        }

        Database::execute('UPDATE users SET email = ?, role = ?, active = ? WHERE id = ?', [$email, $role, $active, $id]);
        if ($password !== '') {
            Database::execute('UPDATE users SET password_hash = ? WHERE id = ?', [Auth::hash($password), $id]);
        }
        Audit::log('user.update', 'user:' . $id . ($password !== '' ? ' (Passwort geändert)' : ''));
        Session::flash('success', 'Benutzer gespeichert.');
        redirect('/admin/users');
    }

    public function delete(int $id): void
    {
        $user = $this->find($id);
        if ((int) Auth::user()['id'] === $id) {
            Session::flash('error', 'Du kannst dein eigenes Konto nicht löschen.');
            redirect('/admin/users');
        }
        if ($user['role'] === Auth::ROLE_ADMIN && $this->otherActiveAdmins($id) === 0) {
            Session::flash('error', 'Es muss mindestens ein aktiver Admin übrig bleiben.');
            redirect('/admin/users');
        }
        // posts.owner_id is ON DELETE SET NULL: the content is kept, only the owner link is removed.
        Database::execute('DELETE FROM users WHERE id = ?', [$id]);
        Audit::log('user.delete', 'user:' . $id . ' (' . $user['username'] . ')');
        Session::flash('success', 'Benutzer gelöscht.');
        redirect('/admin/users');
    }

    /** @return array<string,mixed> */
    private function find(int $id): array
    {
        $u = Database::one('SELECT id, username, email, role, active FROM users WHERE id = ?', [$id]);
        if ($u === null) {
            Http::abort(404, 'Benutzer nicht gefunden.');
        }
        return $u;
    }

    private function otherActiveAdmins(int $exceptId): int
    {
        return (int) Database::value("SELECT COUNT(*) FROM users WHERE role = 'admin' AND active = 1 AND id <> ?", [$exceptId]);
    }

    /** @return array<string,string> */
    private function validateCommon(string $username, string $email, string $role, int $exceptId, bool $usernameFixed = false): array
    {
        $errors = [];
        if (!$usernameFixed) {
            if (!preg_match('/^[a-z0-9._-]{3,32}$/', $username)) {
                $errors['username'] = 'Benutzername: 3–32 Zeichen, nur Buchstaben, Ziffern, Punkt, Unterstrich und Bindestrich.';
            } elseif (Database::one('SELECT id FROM users WHERE username = ? AND id <> ?', [$username, $exceptId]) !== null) {
                $errors['username'] = 'Dieser Benutzername ist bereits vergeben.';
            }
        }
        if ($email === '' || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Bitte eine gültige E-Mail-Adresse angeben.';
        }
        if (!in_array($role, Auth::ROLES, true)) {
            $errors['role'] = 'Ungültige Rolle.';
        }
        return $errors;
    }

    /** @param array<string,mixed> $user @param array<string,string> $errors */
    private function form(string $title, string $action, array $user, array $errors, bool $editing, int $status = 200): void
    {
        View::admin('users/form', [
            'title'   => $title,
            'action'  => $action,
            'user'    => $user,
            'errors'  => $errors,
            'editing' => $editing,
            'roles'   => Auth::ROLES,
        ], $status);
    }
}
