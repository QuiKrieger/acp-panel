<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Database;
use App\Http;
use App\View;

final class AuditController
{
    private const PER_PAGE = 50;

    public function index(): void
    {
        $page  = ctype_digit(Http::query('seite')) ? max(1, (int) Http::query('seite')) : 1;
        $total = (int) Database::value('SELECT COUNT(*) FROM audit_log');

        View::admin('audit', [
            'title' => 'Audit-Log',
            'rows'  => Database::all(
                'SELECT username, action, target, ip, created_at FROM audit_log
                  ORDER BY id DESC LIMIT ' . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE)
            ),
            'page'  => $page,
            'pages' => max(1, (int) ceil($total / self::PER_PAGE)),
        ]);
    }
}
