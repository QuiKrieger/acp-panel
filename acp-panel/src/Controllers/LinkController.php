<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Database;
use App\View;

final class LinkController
{
    public function index(): void
    {
        View::render('public/links', [
            'title' => 'Links',
            'links' => Database::all('SELECT name, url, description FROM links WHERE active = 1 ORDER BY sort_order, name'),
        ]);
    }
}
