<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Database;
use App\Http;
use App\Library;
use App\View;

/** Game catalog: which games exist in the community and who plays them. */
final class GameController
{
    private const PER_PAGE = 24;

    public function index(): void
    {
        $q      = str_cut(trim(Http::query('q')), 40);
        $page   = max(1, (int) Http::query('seite'));
        $where  = '1 = 1';
        $params = [];
        if ($q !== '') {
            $where   .= " AND g.name LIKE ? ESCAPE '!'";
            $params[] = '%' . Database::likeEscape($q) . '%';
        }
        $total = (int) Database::value("SELECT COUNT(*) FROM games g WHERE $where", $params);
        $rows  = Database::all(
            "SELECT g.id, g.name,
                    (SELECT COUNT(*) FROM user_games ug WHERE ug.game_id = g.id) AS total,
                    (SELECT COUNT(*) FROM user_games ug WHERE ug.game_id = g.id AND ug.status = 'playing') AS playing,
                    (SELECT COUNT(*) FROM user_games ug WHERE ug.game_id = g.id AND ug.status = 'completed') AS completed
               FROM games g WHERE $where
           ORDER BY total DESC, LOWER(g.name) LIMIT " . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE),
            $params
        );
        View::render('games/index', [
            'title' => 'Spiele', 'games' => $rows, 'q' => $q, 'total' => $total,
            'page' => $page, 'pages' => max(1, (int) ceil($total / self::PER_PAGE)),
        ]);
    }

    public function show(int $id): void
    {
        $game = Database::one('SELECT id, name FROM games WHERE id = ?', [$id]);
        if ($game === null) {
            Http::abort(404, 'Dieses Spiel gibt es nicht.');
        }
        $groups = [];
        foreach (array_keys(Library::STATUSES) as $status) {
            $groups[$status] = Database::all(
                "SELECT u.id, u.display_name, p.name AS platform
                   FROM user_games ug JOIN users u ON u.id = ug.user_id LEFT JOIN platforms p ON p.id = ug.platform_id
                  WHERE ug.game_id = ? AND ug.status = ? AND u.active = 1 AND u.display_name <> ''
               ORDER BY LOWER(u.display_name) LIMIT 100",
                [$id, $status]
            );
        }
        View::render('games/show', ['title' => (string) $game['name'], 'game' => $game, 'groups' => $groups]);
    }
}
