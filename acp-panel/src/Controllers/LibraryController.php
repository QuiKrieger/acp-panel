<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Audit;
use App\Auth;
use App\Database;
use App\Http;
use App\Library;
use App\Session;
use App\View;

/** The logged-in member's own game library. */
final class LibraryController
{
    public function index(): void
    {
        $this->render('', [], ['name' => '', 'platform_id' => '', 'status' => 'playing']);
    }

    public function add(): void
    {
        $uid      = (int) Auth::user()['id'];
        $name     = Library::cleanName(input('name'));
        $status   = input('status');
        $platform = $this->platformInput();

        $errors = [];
        if (($e = Library::nameError($name)) !== null) {
            $errors['name'] = $e;
        }
        if (!Library::validStatus($status)) {
            $errors['status'] = 'Bitte wähle einen Status.';
        }
        if ($platform === false) {
            $errors['platform_id'] = 'Ungültige Plattform.';
        }
        if (!$errors && (int) Database::value('SELECT COUNT(*) FROM user_games WHERE user_id = ?', [$uid]) >= Library::MAX_PER_USER) {
            $errors['name'] = 'Deine Bibliothek ist voll (maximal ' . Library::MAX_PER_USER . ' Spiele).';
        }
        if (!$errors) {
            $gameId = Library::gameId($name);
            if (Database::one('SELECT id FROM user_games WHERE user_id = ? AND game_id = ?', [$uid, $gameId]) !== null) {
                $errors['name'] = 'Dieses Spiel ist schon in deiner Bibliothek. Ändere dort einfach den Status.';
            }
        }
        if ($errors) {
            $this->render('', $errors, ['name' => $name, 'platform_id' => (string) ($platform ?: ''), 'status' => $status], 422);
            return;
        }

        $now = time();
        Database::execute(
            'INSERT INTO user_games (user_id, game_id, platform_id, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)',
            [$uid, $gameId, $platform ?: null, $status, $now, $now]
        );
        Session::flash('success', '„' . $name . '“ wurde zu deiner Bibliothek hinzugefügt.');
        redirect('/bibliothek?status=' . $status);
    }

    public function update(int $id): void
    {
        $entry    = $this->own($id);
        $status   = input('status');
        $platform = $this->platformInput();
        if (!Library::validStatus($status) || $platform === false) {
            Http::abort(422, 'Ungültige Eingabe.');
        }
        Database::execute(
            'UPDATE user_games SET status = ?, platform_id = ?, updated_at = ? WHERE id = ?',
            [$status, $platform ?: null, time(), $entry['id']]
        );
        Session::flash('success', 'Gespeichert.');
        redirect('/bibliothek?status=' . $status);
    }

    public function remove(int $id): void
    {
        $entry = $this->own($id);
        Database::execute('DELETE FROM user_games WHERE id = ?', [$entry['id']]);
        Library::pruneGame((int) $entry['game_id']);
        Session::flash('success', 'Spiel entfernt.');
        redirect('/bibliothek?status=' . $entry['status']);
    }

    /** Library entry that belongs to the current user (404 otherwise, so ids can't be probed). @return array<string,mixed> */
    private function own(int $id): array
    {
        $entry = Database::one('SELECT id, game_id, status FROM user_games WHERE id = ? AND user_id = ?', [$id, Auth::user()['id']]);
        if ($entry === null) {
            Http::abort(404, 'Eintrag nicht gefunden.');
        }
        return $entry;
    }

    /** @return int|false|null id, 0 for "none", false for invalid */
    private function platformInput(): int|false
    {
        $v = input('platform_id');
        if ($v === '') {
            return 0;
        }
        if (!ctype_digit($v) || Database::one('SELECT id FROM platforms WHERE id = ?', [(int) $v]) === null) {
            return false;
        }
        return (int) $v;
    }

    /** @param array<string,string> $errors @param array<string,string> $form */
    private function render(string $unused, array $errors, array $form, int $status = 200): void
    {
        $uid    = (int) Auth::user()['id'];
        $filter = Http::query('status');
        if (!Library::validStatus($filter)) {
            $filter = isset($form['status']) && Library::validStatus($form['status']) && $errors ? $form['status'] : 'playing';
        }

        $counts = [];
        foreach (Database::all('SELECT status, COUNT(*) AS c FROM user_games WHERE user_id = ? GROUP BY status', [$uid]) as $row) {
            $counts[$row['status']] = (int) $row['c'];
        }
        $entries = Database::all(
            'SELECT ug.id, ug.status, ug.platform_id, g.id AS game_id, g.name, p.name AS platform
               FROM user_games ug JOIN games g ON g.id = ug.game_id LEFT JOIN platforms p ON p.id = ug.platform_id
              WHERE ug.user_id = ? AND ug.status = ? ORDER BY ug.updated_at DESC, ug.id DESC',
            [$uid, $filter]
        );

        View::render('library/index', [
            'title'     => 'Meine Bibliothek',
            'filter'    => $filter,
            'counts'    => $counts,
            'entries'   => $entries,
            'platforms' => Database::all('SELECT id, name FROM platforms ORDER BY sort_order, name'),
            'suggest'   => array_column(Database::all('SELECT name FROM games ORDER BY (SELECT COUNT(*) FROM user_games ug WHERE ug.game_id = games.id) DESC, name LIMIT 200'), 'name'),
            'errors'    => $errors,
            'form'      => $form,
        ], $status);
    }
}
