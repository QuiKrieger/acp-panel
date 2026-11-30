<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Content;
use App\Database;
use App\View;

final class DashboardController
{
    public function index(): void
    {
        $stats = [];
        foreach (array_keys(Content::TYPES) as $type) {
            $stats[$type] = [
                'total'  => (int) Database::value('SELECT COUNT(*) FROM posts WHERE type = ?', [$type]),
                'drafts' => (int) Database::value("SELECT COUNT(*) FROM posts WHERE type = ? AND status = 'draft'", [$type]),
            ];
        }

        View::admin('dashboard', [
            'title'  => 'Übersicht',
            'stats'  => $stats,
            'users'  => (int) Database::value('SELECT COUNT(*) FROM users'),
            'members' => (int) Database::value("SELECT COUNT(*) FROM users WHERE role = 'member'"),
            'threads' => (int) Database::value('SELECT COUNT(*) FROM forum_threads'),
            'games'  => (int) Database::value('SELECT COUNT(*) FROM games'),
            'recent' => Database::all(
                'SELECT p.id, p.type, p.title, p.status, p.created_at, u.username AS owner_name
                   FROM posts p LEFT JOIN users u ON u.id = p.owner_id
                  ORDER BY p.id DESC LIMIT 8'
            ),
        ]);
    }
}
