<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Audit;
use App\Auth;
use App\Config;
use App\Csrf;
use App\Database;
use App\Http;
use App\Members;
use App\Session;
use App\View;

final class AuthController
{

    public function showLogin(): void
    {
        if (Auth::user() !== null) {
            redirect(Auth::home());
        }
        View::render('login', ['title' => 'Login', 'error' => null, 'username' => '']);
    }

    public function login(): void
    {
        $username = input('username');
        $password = $_POST['password'] ?? '';
        $password = is_string($password) ? $password : '';

        $result = Auth::attempt($username, $password);
        if ($result === 'ok') {
            redirect(Auth::home());
        }

        $error = $result === 'locked'
            ? 'Zu viele Fehlversuche. Bitte versuche es in 15 Minuten erneut.'
            : 'Benutzername oder Passwort ist falsch.';
        View::render('login', ['title' => 'Login', 'error' => $error, 'username' => $username], $result === 'locked' ? 429 : 401);
    }

    public function showRegister(): void
    {
        if (Auth::user() !== null) {
            redirect(Auth::home());
        }
        View::render('register', ['title' => 'Registrieren', 'errors' => [], 'values' => ['username' => '', 'display_name' => '']]);
    }

    public function register(): void
    {
        $username = strtolower(input('username'));
        $name     = Members::normalizeName(input('display_name'));
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $repeat   = is_string($_POST['repeat_password'] ?? null) ? $_POST['repeat_password'] : '';
        $values   = ['username' => $username, 'display_name' => $name];

        // Limit sign-ups per IP so nobody can fill the member list with bots.
        $recent = (int) Database::value(
            "SELECT COUNT(*) FROM audit_log WHERE action = 'register' AND ip = ? AND created_at > ?",
            [Http::ip(), time() - 3600]
        );
        if ($recent >= Config::int('REGISTER_LIMIT_PER_HOUR', 5)) {
            View::render('register', ['title' => 'Registrieren', 'errors' => ['form' => 'Von dieser Adresse wurden gerade zu viele Konten angelegt. Bitte versuche es später erneut.'], 'values' => $values], 429);
            return;
        }

        $errors = [];
        if (!preg_match('/^[a-z0-9_]{3,24}$/', $username)) {
            $errors['username'] = 'Benutzername: 3–24 Zeichen, nur Kleinbuchstaben, Ziffern und Unterstrich.';
        } elseif (Database::one('SELECT id FROM users WHERE username = ?', [$username]) !== null) {
            $errors['username'] = 'Dieser Benutzername ist bereits vergeben.';
        }
        if (($e = Members::displayNameError($name)) !== null) {
            $errors['display_name'] = $e;
        }
        if (($e = Auth::passwordError($password, $username)) !== null) {
            $errors['password'] = $e;
        }
        if ($password !== $repeat) {
            $errors['repeat_password'] = 'Die beiden Passwörter stimmen nicht überein.';
        }
        if ($errors) {
            View::render('register', ['title' => 'Registrieren', 'errors' => $errors, 'values' => $values], 422);
            return;
        }

        Database::execute(
            "INSERT INTO users (username, email, password_hash, role, active, display_name, created_at) VALUES (?, '', ?, 'member', 1, ?, ?)",
            [$username, Auth::hash($password), $name, time()]
        );
        $id = Database::lastId();
        Audit::log('register', 'user:' . $id, ['id' => $id, 'username' => $username]);

        // Log the new member straight in (fresh session id against fixation).
        session_regenerate_id(true);
        $_SESSION['uid'] = $id;
        Csrf::rotate();
        Session::flash('success', 'Willkommen, ' . $name . '! Trage jetzt deine Konsolen und Spiele ein.');
        redirect('/bibliothek');
    }

    public function logout(): void
    {
        Auth::logout();
        Session::flash('success', 'Du wurdest abgemeldet.');
        redirect('/');
    }
}
