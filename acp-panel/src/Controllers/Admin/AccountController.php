<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Audit;
use App\Auth;
use App\Csrf;
use App\Database;
use App\Session;
use App\View;

final class AccountController
{
    public function show(): void
    {
        $this->render([], [], $this->profile());
    }

    public function updateProfile(): void
    {
        $name  = input('display_name');
        $about = input('about');
        $team  = input('team_visible') === '1' ? 1 : 0;

        $errors = [];
        if ($name !== '' && ($e = \App\Members::displayNameError($name, (int) Auth::user()['id'], false)) !== null) {
            $errors['display_name'] = $e;
        }
        if (str_len($about) > 500) {
            $errors['about'] = 'Der Text ist zu lang (maximal 500 Zeichen).';
        }
        if ($team === 1 && $name === '') {
            $errors['display_name'] = 'Für die Teamseite brauchst du einen Anzeigenamen.';
        }
        $profile = ['display_name' => $name, 'about' => $about, 'team_visible' => $team];
        if ($errors) {
            $this->render([], $errors, $profile, 422);
            return;
        }

        $id = (int) Auth::user()['id'];
        Database::execute('UPDATE users SET display_name = ?, about = ?, team_visible = ? WHERE id = ?', [$name, $about, $team, $id]);
        Audit::log('account.profile_update', 'user:' . $id);
        Session::flash('success', 'Profil gespeichert.');
        redirect('/admin/account');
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
            $this->render($errors, [], $this->profile(), 422);
            return;
        }

        Database::execute('UPDATE users SET password_hash = ? WHERE id = ?', [Auth::hash($new), $user['id']]);
        session_regenerate_id(true);
        Csrf::rotate();
        Audit::log('account.password_change', 'user:' . $user['id']);
        Session::flash('success', 'Passwort geändert.');
        redirect('/admin/account');
    }

    /** @return array<string,mixed> */
    private function profile(): array
    {
        return Database::one('SELECT display_name, about, team_visible FROM users WHERE id = ?', [Auth::user()['id']]) ?? [];
    }

    /** @param array<string,string> $pwErrors @param array<string,string> $profileErrors @param array<string,mixed> $profile */
    private function render(array $pwErrors, array $profileErrors, array $profile, int $status = 200): void
    {
        View::admin('account', ['title' => 'Mein Konto', 'pwErrors' => $pwErrors, 'profileErrors' => $profileErrors, 'profile' => $profile], $status);
    }
}
