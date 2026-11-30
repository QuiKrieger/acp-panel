<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Audit;
use App\Database;
use App\Http;
use App\Session;
use App\View;

/** Platform / console list (admins only). */
final class PlatformController
{
    public function index(): void
    {
        $this->render('', null);
    }

    public function store(): void
    {
        $name  = input('name');
        $error = null;
        if (str_len($name) < 2 || str_len($name) > 60) {
            $error = 'Der Name muss 2 bis 60 Zeichen lang sein.';
        } elseif (Database::one('SELECT id FROM platforms WHERE name = ?', [$name]) !== null) {
            $error = 'Diese Plattform gibt es schon.';
        }
        if ($error !== null) {
            $this->render($name, $error, 422);
            return;
        }
        $next = (int) Database::value('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM platforms');
        Database::execute('INSERT INTO platforms (name, sort_order) VALUES (?, ?)', [$name, $next]);
        Audit::log('platform.create', 'platform:' . Database::lastId());
        Session::flash('success', 'Plattform angelegt.');
        redirect('/admin/platforms');
    }

    public function delete(int $id): void
    {
        if (Database::one('SELECT id FROM platforms WHERE id = ?', [$id]) === null) {
            Http::abort(404, 'Plattform nicht gefunden.');
        }
        Database::execute('DELETE FROM user_platforms WHERE platform_id = ?', [$id]);
        Database::execute('UPDATE user_games SET platform_id = NULL WHERE platform_id = ?', [$id]);
        Database::execute('DELETE FROM platforms WHERE id = ?', [$id]);
        Audit::log('platform.delete', 'platform:' . $id);
        Session::flash('success', 'Plattform gelöscht.');
        redirect('/admin/platforms');
    }

    private function render(string $name, ?string $error, int $status = 200): void
    {
        View::admin('platforms', [
            'title'     => 'Plattformen',
            'platforms' => Database::all('SELECT p.*, (SELECT COUNT(*) FROM user_platforms up WHERE up.platform_id = p.id) AS owners FROM platforms p ORDER BY p.sort_order, p.name'),
            'name'      => $name,
            'error'     => $error,
        ], $status);
    }
}
