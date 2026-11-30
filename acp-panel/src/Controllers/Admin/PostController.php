<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Audit;
use App\Auth;
use App\Content;
use App\Database;
use App\Http;
use App\Session;
use App\Upload;
use App\UploadException;
use App\View;

final class PostController
{
    private const PER_PAGE = 20;

    public function index(): void
    {
        $type = $this->typeFromQuery();
        $page = ctype_digit(Http::query('seite')) ? max(1, (int) Http::query('seite')) : 1;

        $total = (int) Database::value('SELECT COUNT(*) FROM posts WHERE type = ?', [$type]);
        $posts = Database::all(
            'SELECT p.*, c.name AS category_name, u.username AS owner_name
               FROM posts p
          LEFT JOIN categories c ON c.id = p.category_id
          LEFT JOIN users u ON u.id = p.owner_id
              WHERE p.type = ?
           ORDER BY p.id DESC
              LIMIT ' . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE),
            [$type]
        );

        View::admin('posts/index', [
            'title' => Content::plural($type),
            'type'  => $type,
            'posts' => $posts,
            'total' => $total,
            'page'  => $page,
            'pages' => max(1, (int) ceil($total / self::PER_PAGE)),
        ]);
    }

    public function create(): void
    {
        $type = $this->typeFromQuery();
        $this->form($type, '/admin/posts', ['title' => '', 'summary' => '', 'body' => '', 'category_id' => null, 'status' => 'draft', 'image_name' => null], [], 0, 200);
    }

    public function store(): void
    {
        $type = input('type');
        if (!Content::valid($type)) {
            Http::abort(422, 'Ungültiger Inhaltstyp.');
        }

        [$data, $errors] = $this->validate($type);
        $uploads = $errors ? ['image' => null] : $this->handleUploads($type, $errors);

        if ($errors) {
            $this->discard($uploads);
            $this->form($type, '/admin/posts', $data + ['image_name' => null], $errors, 0, 422);
            return;
        }

        $now = time();
        Database::execute(
            'INSERT INTO posts (type, title, summary, body, category_id, status, image_name, image_mime, owner_id, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $type, $data['title'], $data['summary'], $data['body'], $data['category_id'], $data['status'],
                $uploads['image']['name'] ?? null, $uploads['image']['mime'] ?? null,
                Auth::user()['id'], $now, $now,
            ]
        );
        Audit::log('post.create', $type . ':' . Database::lastId());
        Session::flash('success', Content::label($type) . ' wurde angelegt.');
        redirect('/admin/posts?type=' . $type);
    }

    public function edit(int $id): void
    {
        $post = $this->findManageable($id);
        $this->form($post['type'], '/admin/posts/' . $id, $post, [], $id, 200);
    }

    public function update(int $id): void
    {
        $post = $this->findManageable($id);
        $type = $post['type'];

        [$data, $errors] = $this->validate($type);
        $uploads = $errors ? ['image' => null] : $this->handleUploads($type, $errors);

        $removeImage = input('remove_image') === '1';

        if ($errors) {
            $this->discard($uploads);
            $this->form($type, '/admin/posts/' . $id, $data + ['image_name' => $post['image_name']], $errors, $id, 422);
            return;
        }

        $image = ['name' => $post['image_name'], 'mime' => $post['image_mime']];
        $oldImage = null;

        if ($uploads['image'] !== null) {
            $oldImage = $post['image_name'];
            $image    = $uploads['image'];
        } elseif ($removeImage) {
            $oldImage = $post['image_name'];
            $image    = ['name' => null, 'mime' => null];
        }
        Database::execute(
            'UPDATE posts SET title = ?, summary = ?, body = ?, category_id = ?, status = ?,
                    image_name = ?, image_mime = ?, updated_at = ?
              WHERE id = ?',
            [$data['title'], $data['summary'], $data['body'], $data['category_id'], $data['status'],
             $image['name'], $image['mime'], time(), $id]
        );
        Upload::deleteImage($oldImage);

        Audit::log('post.update', $type . ':' . $id);
        Session::flash('success', 'Änderungen gespeichert.');
        redirect('/admin/posts?type=' . $type);
    }

    public function delete(int $id): void
    {
        $post = $this->findManageable($id);
        Database::execute('DELETE FROM posts WHERE id = ?', [$id]);
        Upload::deleteImage($post['image_name']);
        Audit::log('post.delete', $post['type'] . ':' . $id);
        Session::flash('success', 'Eintrag gelöscht.');
        redirect('/admin/posts?type=' . $post['type']);
    }

    private function typeFromQuery(): string
    {
        $type = Http::query('type');
        return Content::valid($type) ? $type : 'news';
    }

    /** Loads a post and enforces "admin or owner". @return array<string,mixed> */
    private function findManageable(int $id): array
    {
        $post = Database::one('SELECT * FROM posts WHERE id = ?', [$id]);
        if ($post === null) {
            Http::abort(404, 'Eintrag nicht gefunden.');
        }
        if (!Auth::canManage($post['owner_id'] !== null ? (int) $post['owner_id'] : null)) {
            Http::abort(403, 'Du kannst nur deine eigenen Einträge ändern.');
        }
        return $post;
    }

    /** @return array{0:array<string,mixed>,1:array<string,string>} */
    private function validate(string $type): array
    {
        $title   = input('title');
        $summary = input('summary');
        $body    = input('body');
        $status  = input('status');
        $catRaw  = input('category_id');

        $errors = [];
        if ($title === '' || str_len($title) > 200) {
            $errors['title'] = 'Titel ist erforderlich (maximal 200 Zeichen).';
        }
        if (str_len($summary) > 300) {
            $errors['summary'] = 'Die Kurzfassung ist zu lang (maximal 300 Zeichen).';
        }
        if (str_len($body) > 20000) {
            $errors['body'] = 'Der Text ist zu lang (maximal 20.000 Zeichen).';
        }
        if (!in_array($status, ['draft', 'published'], true)) {
            $errors['status'] = 'Ungültiger Status.';
            $status = 'draft';
        }

        $categoryId = null;
        if ($catRaw !== '') {
            if (!ctype_digit($catRaw) || Database::one('SELECT id FROM categories WHERE id = ? AND type = ?', [(int) $catRaw, $type]) === null) {
                $errors['category_id'] = 'Unbekannte Kategorie.';
            } else {
                $categoryId = (int) $catRaw;
            }
        }

        return [['title' => $title, 'summary' => $summary, 'body' => $body, 'category_id' => $categoryId, 'status' => $status], $errors];
    }

    /**
     * Saves submitted uploads. On the first error, anything already saved is removed again.
     * @param array<string,string> $errors
     * @return array{image:?array<string,mixed>}
     */
    private function handleUploads(string $type, array &$errors): array
    {
        $result = ['image' => null];

        if (Upload::wasSubmitted('image')) {
            try {
                $result['image'] = Upload::saveImage('image');
            } catch (UploadException $e) {
                $errors['image'] = $e->getMessage();
            }
        }
        if ($errors) {
            $this->discard($result);
            $result = ['image' => null];
        }
        return $result;
    }

    /** @param array{image:?array<string,mixed>} $uploads */
    private function discard(array $uploads): void
    {
        Upload::deleteImage($uploads['image']['name'] ?? null);
    }

    /** @param array<string,mixed> $post @param array<string,string> $errors */
    private function form(string $type, string $action, array $post, array $errors, int $postId, int $status): void
    {
        View::admin('posts/form', [
            'title'      => ($postId > 0 ? 'Bearbeiten: ' : 'Neu: ') . Content::label($type),
            'type'       => $type,
            'action'     => $action,
            'post'       => $post,
            'errors'     => $errors,
            'postId'     => $postId,
            'categories' => Database::all('SELECT id, name FROM categories WHERE type = ? ORDER BY name', [$type]),
        ], $status);
    }
}
