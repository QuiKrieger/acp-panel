<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Content;
use App\Database;
use App\Http;
use App\View;

/** Public list and detail pages for news and guides. Only published posts are visible. */
final class ContentController
{
    private const PER_PAGE = 10;

    public function news(): void      { $this->index('news'); }
    public function newsShow(int $id): void { $this->show('news', $id); }

    public function tutorials(): void { $this->index('tutorial'); }
    public function tutorialsShow(int $id): void { $this->show('tutorial', $id); }


    private function index(string $type): void
    {
        $cat  = ctype_digit(Http::query('kategorie')) ? (int) Http::query('kategorie') : 0;
        $page = ctype_digit(Http::query('seite')) ? max(1, (int) Http::query('seite')) : 1;

        $where  = "p.type = ? AND p.status = 'published'";
        $params = [$type];
        if ($cat > 0) {
            $where   .= ' AND p.category_id = ?';
            $params[] = $cat;
        }

        $total = (int) Database::value("SELECT COUNT(*) FROM posts p WHERE $where", $params);
        $rows  = Database::all(
            "SELECT p.id, p.title, p.summary, p.created_at, p.image_name,
                    c.name AS category_name, COALESCE(NULLIF(u.display_name, ''), 'Redaktion') AS author
               FROM posts p
          LEFT JOIN categories c ON c.id = p.category_id
          LEFT JOIN users u ON u.id = p.owner_id
              WHERE $where
           ORDER BY p.id DESC
              LIMIT " . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE),
            $params
        );

        View::render('public/list', [
            'title'      => Content::plural($type),
            'type'       => $type,
            'posts'      => $rows,
            'categories' => Database::all('SELECT id, name FROM categories WHERE type = ? ORDER BY name', [$type]),
            'cat'        => $cat,
            'page'       => $page,
            'pages'      => max(1, (int) ceil($total / self::PER_PAGE)),
        ]);
    }

    private function show(string $type, int $id): void
    {
        $post = Database::one(
            "SELECT p.*, c.name AS category_name, COALESCE(NULLIF(u.display_name, ''), 'Redaktion') AS author
               FROM posts p
          LEFT JOIN categories c ON c.id = p.category_id
          LEFT JOIN users u ON u.id = p.owner_id
              WHERE p.id = ? AND p.type = ?",
            [$id, $type]
        );
        if ($post === null) {
            Http::abort(404, 'Diese Seite gibt es nicht.');
        }

        // Drafts are only visible (as a preview) to people who may edit them.
        $isPreview = $post['status'] !== 'published';
        if ($isPreview && !Auth::canManage($post['owner_id'] !== null ? (int) $post['owner_id'] : null)) {
            Http::abort(404, 'Diese Seite gibt es nicht.');
        }

        View::render('public/show', ['title' => $post['title'], 'type' => $type, 'post' => $post, 'isPreview' => $isPreview]);
    }
}
