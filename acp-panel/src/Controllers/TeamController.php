<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Database;
use App\View;

/**
 * Public team page. Shows ONLY the free-form display name and the short text of members
 * who opted in; login names and e-mail addresses are never public (they would help
 * attackers guessing accounts).
 */
final class TeamController
{
    public function index(): void
    {
        View::render('public/team', [
            'title'   => 'Team',
            'members' => Database::all(
                "SELECT display_name, about, role FROM users
                  WHERE active = 1 AND team_visible = 1 AND display_name <> ''
                  ORDER BY display_name"
            ),
        ]);
    }
}
