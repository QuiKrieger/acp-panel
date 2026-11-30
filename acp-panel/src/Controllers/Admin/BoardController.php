<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Audit;
use App\Database;
use App\Http;
use App\Session;
use App\View;

/** Forum boards (admins only). */
final class BoardController
{
    public function index(): void
    {
        $this->render(['name' => '', 'description' => '', 'sort_order' => '0'], []);
    }

    public function store(): void
    {
        $name  = input('name');
        $desc  = input('description');
        $sort  = input('sort_order');
        $errors = [];
        if (str_len($name) < 2 || str_len($name) > 80) {
            $errors['name'] = 'Der Name muss 2 bis 80 Zeichen lang sein.';
        }
        if (str_len($desc) > 200) {
            $errors['description'] = 'Maximal 200 Zeichen.';
        }
        if ($sort === '') {
            $sort = '0';
        }
        if (!preg_match('/^-?\d{1,6}$/', $sort)) {
            $errors['sort_order'] = 'Bitte eine ganze Zahl angeben.';
        }
        if ($errors) {
            $this->render(['name' => $name, 'description' => $desc, 'sort_order' => $sort], $errors, 422);
            return;
        }
        Database::execute('INSERT INTO forum_boards (name, description, sort_order) VALUES (?, ?, ?)', [$name, $desc, (int) $sort]);
        Audit::log('board.create', 'board:' . Database::lastId());
        Session::flash('success', 'Forum angelegt.');
        redirect('/admin/boards');
    }

    public function delete(int $id): void
    {
        if (Database::one('SELECT id FROM forum_boards WHERE id = ?', [$id]) === null) {
            Http::abort(404, 'Forum nicht gefunden.');
        }
        // Explicit deletes keep this independent of the database's foreign-key settings.
        Database::execute('DELETE FROM forum_posts WHERE thread_id IN (SELECT id FROM forum_threads WHERE board_id = ?)', [$id]);
        Database::execute('DELETE FROM forum_threads WHERE board_id = ?', [$id]);
        Database::execute('DELETE FROM forum_boards WHERE id = ?', [$id]);
        Audit::log('board.delete', 'board:' . $id);
        Session::flash('success', 'Forum samt Themen gelöscht.');
        redirect('/admin/boards');
    }

    /** @param array<string,string> $form @param array<string,string> $errors */
    private function render(array $form, array $errors, int $status = 200): void
    {
        View::admin('boards', [
            'title'  => 'Foren',
            'boards' => Database::all('SELECT b.*, (SELECT COUNT(*) FROM forum_threads t WHERE t.board_id = b.id) AS threads FROM forum_boards b ORDER BY b.sort_order, b.name'),
            'form'   => $form,
            'errors' => $errors,
        ], $status);
    }
}
