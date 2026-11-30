<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Audit;
use App\Database;
use App\Http;
use App\Session;
use App\View;

final class LinkController
{
    public function index(): void
    {
        View::admin('links/index', [
            'title' => 'Links',
            'links' => Database::all('SELECT * FROM links ORDER BY sort_order, name'),
        ]);
    }

    public function create(): void
    {
        $this->form('Neuer Link', '/admin/links', ['name' => '', 'url' => 'https://', 'description' => '', 'active' => 1, 'sort_order' => 0], []);
    }

    public function store(): void
    {
        [$data, $errors] = $this->validate();
        if ($errors) {
            $this->form('Neuer Link', '/admin/links', $data, $errors, 422);
            return;
        }
        Database::execute(
            'INSERT INTO links (name, url, description, active, sort_order, created_at) VALUES (?, ?, ?, ?, ?, ?)',
            [$data['name'], $data['url'], $data['description'], $data['active'], $data['sort_order'], time()]
        );
        Audit::log('link.create', 'link:' . Database::lastId());
        Session::flash('success', 'Link angelegt.');
        redirect('/admin/links');
    }

    public function edit(int $id): void
    {
        $this->form('Link bearbeiten', '/admin/links/' . $id, $this->find($id), []);
    }

    public function update(int $id): void
    {
        $this->find($id);
        [$data, $errors] = $this->validate();
        if ($errors) {
            $this->form('Link bearbeiten', '/admin/links/' . $id, $data, $errors, 422);
            return;
        }
        Database::execute(
            'UPDATE links SET name = ?, url = ?, description = ?, active = ?, sort_order = ? WHERE id = ?',
            [$data['name'], $data['url'], $data['description'], $data['active'], $data['sort_order'], $id]
        );
        Audit::log('link.update', 'link:' . $id);
        Session::flash('success', 'Link gespeichert.');
        redirect('/admin/links');
    }

    public function delete(int $id): void
    {
        $this->find($id);
        Database::execute('DELETE FROM links WHERE id = ?', [$id]);
        Audit::log('link.delete', 'link:' . $id);
        Session::flash('success', 'Link gelöscht.');
        redirect('/admin/links');
    }

    /** @return array<string,mixed> */
    private function find(int $id): array
    {
        $l = Database::one('SELECT * FROM links WHERE id = ?', [$id]);
        if ($l === null) {
            Http::abort(404, 'Link nicht gefunden.');
        }
        return $l;
    }

    /** @return array{0:array<string,mixed>,1:array<string,string>} */
    private function validate(): array
    {
        $name  = input('name');
        $url   = input('url');
        $desc  = input('description');
        $sort  = input('sort_order');

        $errors = [];
        if ($name === '' || str_len($name) > 100) {
            $errors['name'] = 'Der Name ist erforderlich (maximal 100 Zeichen).';
        }
        // Only http(s) links: blocks javascript:, data: and similar schemes.
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (strlen($url) > 255 || !filter_var($url, FILTER_VALIDATE_URL) || !in_array($scheme, ['http', 'https'], true)) {
            $errors['url'] = 'Bitte eine gültige Adresse mit http:// oder https:// angeben.';
        }
        if (str_len($desc) > 300) {
            $errors['description'] = 'Die Beschreibung ist zu lang (maximal 300 Zeichen).';
        }
        if ($sort !== '' && !preg_match('/^-?\d{1,5}$/', $sort)) {
            $errors['sort_order'] = 'Bitte eine ganze Zahl angeben.';
            $sort = '0';
        }

        return [[
            'name' => $name, 'url' => $url, 'description' => $desc,
            'active' => input('active') === '1' ? 1 : 0, 'sort_order' => (int) $sort,
        ], $errors];
    }

    /** @param array<string,mixed> $link @param array<string,string> $errors */
    private function form(string $title, string $action, array $link, array $errors, int $status = 200): void
    {
        View::admin('links/form', ['title' => $title, 'action' => $action, 'link' => $link, 'errors' => $errors], $status);
    }
}
