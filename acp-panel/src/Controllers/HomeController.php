<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Database;
use App\View;

final class HomeController
{
    public function index(): void
    {
        $member = Auth::user() !== null;
        View::render('public/home', [
            'title'    => 'Startseite',
            'news'     => $this->latest('news', 4),
            'guides'   => $this->latest('tutorial', 4),
            'stats'    => [
                'members' => (int) Database::value("SELECT COUNT(*) FROM users WHERE active = 1 AND display_name <> ''"),
                'games'   => (int) Database::value('SELECT COUNT(*) FROM games'),
                'playing' => (int) Database::value("SELECT COUNT(*) FROM user_games WHERE status = 'playing'"),
                'done'    => (int) Database::value("SELECT COUNT(*) FROM user_games WHERE status = 'completed'"),
            ],
            // Community details are for logged-in members only.
            'threads'  => $member ? Database::all(
                "SELECT t.id, t.title, t.last_post_at, b.name AS board,
                        COALESCE(NULLIF(u.display_name, ''), 'Gelöschtes Mitglied') AS author
                   FROM forum_threads t JOIN forum_boards b ON b.id = t.board_id LEFT JOIN users u ON u.id = t.user_id
               ORDER BY t.last_post_at DESC LIMIT 5"
            ) : [],
            'topGames' => $member ? Database::all(
                "SELECT g.id, g.name, COUNT(*) AS players FROM user_games ug JOIN games g ON g.id = ug.game_id
                  WHERE ug.status = 'playing' GROUP BY g.id, g.name ORDER BY players DESC, g.name LIMIT 5"
            ) : [],
            'isMember' => $member,
        ]);
    }

    /** @return list<array<string,mixed>> */
    private function latest(string $type, int $limit): array
    {
        return Database::all(
            "SELECT p.id, p.type, p.title, p.summary, p.created_at, p.image_name,
                    COALESCE(NULLIF(u.display_name, ''), 'Redaktion') AS author
               FROM posts p LEFT JOIN users u ON u.id = p.owner_id
              WHERE p.type = ? AND p.status = 'published'
              ORDER BY p.id DESC LIMIT " . (int) $limit,
            [$type]
        );
    }
}
