<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Audit;
use App\Content;
use App\Database;
use App\Http;
use App\Session;
use App\View;

final class CategoryController
{
    public function index(): void
    {
        $this->list($this->typeFromQuery(), '', null);
    }

    public function store(): void
    {
        $type = input('type');
        if (!Content::valid($type)) {
            Http::abort(422, 'Ungültiger Inhaltstyp.');
        }
        $name  = input('name');
        $error = $this->nameError($type, $name, 0);
        if ($error !== null) {
            $this->list($type, $name, $error, 422);
            return;
        }
        Database::execute('INSERT INTO categories (type, name, created_at) VALUES (?, ?, ?)', [$type, $name, time()]);
        Audit::log('category.create', 'category:' . Database::lastId());
        Session::flash('success', 'Kategorie angelegt.');
        redirect('/admin/categories?type=' . $type);
    }

    public function edit(int $id): void
    {
        View::admin('categories/form', ['title' => 'Kategorie umbenennen', 'cat' => $this->find($id), 'error' => null]);
    }

    public function update(int $id): void
    {
        $cat   = $this->find($id);
        $name  = input('name');
        $error = $this->nameError($cat['type'], $name, $id);
        if ($error !== null) {
            View::admin('categories/form', ['title' => 'Kategorie umbenennen', 'cat' => ['id' => $id, 'type' => $cat['type'], 'name' => $name], 'error' => $error], 422);
            return;
        }
        Database::execute('UPDATE categories SET name = ? WHERE id = ?', [$name, $id]);
        Audit::log('category.update', 'category:' . $id);
        Session::flash('success', 'Kategorie gespeichert.');
        redirect('/admin/categories?type=' . $cat['type']);
    }

    public function delete(int $id): void
    {
        $cat = $this->find($id);
        // posts.category_id is ON DELETE SET NULL: the posts are kept.
        Database::execute('DELETE FROM categories WHERE id = ?', [$id]);
        Audit::log('category.delete', 'category:' . $id);
        Session::flash('success', 'Kategorie gelöscht. Die Einträge bleiben ohne Kategorie erhalten.');
        redirect('/admin/categories?type=' . $cat['type']);
    }

    private function typeFromQuery(): string
    {
        $type = Http::query('type');
        return Content::valid($type) ? $type : 'news';
    }

    private function list(string $type, string $name, ?string $error, int $status = 200): void
    {
        View::admin('categories/index', [
            'title'      => 'Kategorien',
            'type'       => $type,
            'categories' => Database::all(
                'SELECT c.id, c.name, (SELECT COUNT(*) FROM posts p WHERE p.category_id = c.id) AS post_count
                   FROM categories c WHERE c.type = ? ORDER BY c.name',
                [$type]
            ),
            'name'  => $name,
            'error' => $error,
        ], $status);
    }

    /** @return array<string,mixed> */
    private function find(int $id): array
    {
        $cat = Database::one('SELECT id, type, name FROM categories WHERE id = ?', [$id]);
        if ($cat === null) {
            Http::abort(404, 'Kategorie nicht gefunden.');
        }
        return $cat;
    }

    private function nameError(string $type, string $name, int $exceptId): ?string
    {
        if ($name === '' || str_len($name) > 100) {
            return 'Der Name ist erforderlich (maximal 100 Zeichen).';
        }
        if (Database::one('SELECT id FROM categories WHERE type = ? AND name = ? AND id <> ?', [$type, $name, $exceptId]) !== null) {
            return 'Eine Kategorie mit diesem Namen gibt es hier bereits.';
        }
        return null;
    }
}
