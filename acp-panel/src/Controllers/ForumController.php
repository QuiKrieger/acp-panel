<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Audit;
use App\Auth;
use App\Database;
use App\Format;
use App\Http;
use App\Session;
use App\View;

/** Members-only forum: boards, threads and replies. */
final class ForumController
{
    private const THREADS_PER_PAGE = 20;
    private const POSTS_PER_PAGE   = 15;
    private const FLOOD_SECONDS    = 15;

    public function index(): void
    {
        $boards = Database::all(
            'SELECT b.id, b.name, b.description,
                    (SELECT COUNT(*) FROM forum_threads t WHERE t.board_id = b.id) AS threads,
                    (SELECT MAX(t.last_post_at) FROM forum_threads t WHERE t.board_id = b.id) AS last_post_at
               FROM forum_boards b ORDER BY b.sort_order, b.name'
        );
        View::render('forum/index', ['title' => 'Forum', 'boards' => $boards]);
    }

    public function board(int $id): void
    {
        $board = $this->board_($id);
        $page  = max(1, (int) Http::query('seite'));
        $total = (int) Database::value('SELECT COUNT(*) FROM forum_threads WHERE board_id = ?', [$id]);
        $rows  = Database::all(
            "SELECT t.id, t.title, t.locked, t.created_at, t.last_post_at,
                    COALESCE(NULLIF(u.display_name, ''), 'Gelöschtes Mitglied') AS author,
                    (SELECT COUNT(*) FROM forum_posts p WHERE p.thread_id = t.id) - 1 AS replies
               FROM forum_threads t LEFT JOIN users u ON u.id = t.user_id
              WHERE t.board_id = ? ORDER BY t.last_post_at DESC, t.id DESC
              LIMIT " . self::THREADS_PER_PAGE . ' OFFSET ' . (($page - 1) * self::THREADS_PER_PAGE),
            [$id]
        );
        View::render('forum/board', [
            'title' => (string) $board['name'], 'board' => $board, 'threads' => $rows,
            'page' => $page, 'pages' => max(1, (int) ceil($total / self::THREADS_PER_PAGE)),
        ]);
    }

    public function newThread(int $boardId): void
    {
        $board = $this->board_($boardId);
        $this->renderNew($board, ['title' => '', 'body' => ''], []);
    }

    public function createThread(int $boardId): void
    {
        $board = $this->board_($boardId);
        $title = preg_replace('/\s+/u', ' ', input('title')) ?? '';
        $body  = input('body');

        $errors = $this->validate($title, $body);
        if ($errors) {
            $this->renderNew($board, ['title' => $title, 'body' => $body], $errors, 422);
            return;
        }
        $uid = $this->postingUser();

        $now = time();
        Database::execute('INSERT INTO forum_threads (board_id, user_id, title, locked, created_at, last_post_at) VALUES (?, ?, ?, 0, ?, ?)', [$boardId, $uid, $title, $now, $now]);
        $threadId = Database::lastId();
        Database::execute('INSERT INTO forum_posts (thread_id, user_id, body, created_at) VALUES (?, ?, ?, ?)', [$threadId, $uid, $body, $now]);
        redirect('/forum/thread/' . $threadId);
    }

    public function thread(int $id): void
    {
        $thread = $this->thread_($id);
        $page   = max(1, (int) Http::query('seite'));
        $total  = (int) Database::value('SELECT COUNT(*) FROM forum_posts WHERE thread_id = ?', [$id]);
        $pages  = max(1, (int) ceil($total / self::POSTS_PER_PAGE));
        if (Http::query('seite') === 'letzte') {
            $page = $pages;
        }
        $page  = min($page, $pages);
        $posts = Database::all(
            "SELECT p.id, p.user_id, p.body, p.created_at, u.id AS author_id,
                    COALESCE(NULLIF(u.display_name, ''), 'Gelöschtes Mitglied') AS author, u.role AS author_role
               FROM forum_posts p LEFT JOIN users u ON u.id = p.user_id
              WHERE p.thread_id = ? ORDER BY p.id
              LIMIT " . self::POSTS_PER_PAGE . ' OFFSET ' . (($page - 1) * self::POSTS_PER_PAGE),
            [$id]
        );
        foreach ($posts as &$p) {
            $p['html'] = Format::text((string) $p['body']);
        }
        unset($p);

        View::render('forum/thread', [
            'title' => (string) $thread['title'], 'thread' => $thread, 'posts' => $posts,
            'page' => $page, 'pages' => $pages, 'errors' => [], 'body' => '',
            'firstPostId' => (int) Database::value('SELECT MIN(id) FROM forum_posts WHERE thread_id = ?', [$id]),
        ]);
    }

    public function reply(int $id): void
    {
        $thread = $this->thread_($id);
        if ((int) $thread['locked'] === 1) {
            Http::abort(403, 'Dieses Thema ist geschlossen.');
        }
        $body   = input('body');
        $errors = $this->validate(null, $body);
        if ($errors) {
            $posts = Database::all(
                "SELECT p.id, p.user_id, p.body, p.created_at, u.id AS author_id,
                        COALESCE(NULLIF(u.display_name, ''), 'Gelöschtes Mitglied') AS author, u.role AS author_role
                   FROM forum_posts p LEFT JOIN users u ON u.id = p.user_id WHERE p.thread_id = ? ORDER BY p.id LIMIT " . self::POSTS_PER_PAGE,
                [$id]
            );
            foreach ($posts as &$p) {
                $p['html'] = Format::text((string) $p['body']);
            }
            unset($p);
            View::render('forum/thread', [
                'title' => (string) $thread['title'], 'thread' => $thread, 'posts' => $posts, 'page' => 1,
                'pages' => 1, 'errors' => $errors, 'body' => $body,
                'firstPostId' => (int) Database::value('SELECT MIN(id) FROM forum_posts WHERE thread_id = ?', [$id]),
            ], 422);
            return;
        }
        $uid = $this->postingUser();
        $now = time();
        Database::execute('INSERT INTO forum_posts (thread_id, user_id, body, created_at) VALUES (?, ?, ?, ?)', [$id, $uid, $body, $now]);
        Database::execute('UPDATE forum_threads SET last_post_at = ? WHERE id = ?', [$now, $id]);
        redirect('/forum/thread/' . $id . '?seite=letzte');
    }

    public function deletePost(int $id): void
    {
        $post = Database::one('SELECT id, thread_id, user_id FROM forum_posts WHERE id = ?', [$id]);
        if ($post === null) {
            Http::abort(404, 'Beitrag nicht gefunden.');
        }
        if (!Auth::canManage($post['user_id'] !== null ? (int) $post['user_id'] : null)) {
            Http::abort(403, 'Das darfst du nicht.');
        }
        $first = (int) Database::value('SELECT MIN(id) FROM forum_posts WHERE thread_id = ?', [$post['thread_id']]);
        if ($first === (int) $post['id']) {
            // Deleting the opening post removes the whole thread.
            $this->deleteThread((int) $post['thread_id']);
            return;
        }
        Database::execute('DELETE FROM forum_posts WHERE id = ?', [$id]);
        if (Auth::isAdmin() && (int) $post['user_id'] !== (int) Auth::user()['id']) {
            Audit::log('forum.post_delete', 'post:' . $id);
        }
        Session::flash('success', 'Beitrag gelöscht.');
        redirect('/forum/thread/' . $post['thread_id']);
    }

    public function deleteThread(int $id): void
    {
        $thread = $this->thread_($id);
        if (!Auth::canManage($thread['user_id'] !== null ? (int) $thread['user_id'] : null)) {
            Http::abort(403, 'Das darfst du nicht.');
        }
        Database::execute('DELETE FROM forum_posts WHERE thread_id = ?', [$id]);
        Database::execute('DELETE FROM forum_threads WHERE id = ?', [$id]);
        if (Auth::isAdmin() && (int) $thread['user_id'] !== (int) Auth::user()['id']) {
            Audit::log('forum.thread_delete', 'thread:' . $id);
        }
        Session::flash('success', 'Thema gelöscht.');
        redirect('/forum/board/' . $thread['board_id']);
    }

    public function toggleLock(int $id): void
    {
        $thread = $this->thread_($id);
        $new    = (int) $thread['locked'] === 1 ? 0 : 1;
        Database::execute('UPDATE forum_threads SET locked = ? WHERE id = ?', [$new, $id]);
        Audit::log($new === 1 ? 'forum.thread_lock' : 'forum.thread_unlock', 'thread:' . $id);
        Session::flash('success', $new === 1 ? 'Thema geschlossen.' : 'Thema wieder geöffnet.');
        redirect('/forum/thread/' . $id);
    }

    // ---- helpers ---------------------------------------------------------

    /** @return array<string,mixed> */
    private function board_(int $id): array
    {
        $b = Database::one('SELECT id, name, description FROM forum_boards WHERE id = ?', [$id]);
        if ($b === null) {
            Http::abort(404, 'Dieses Forum gibt es nicht.');
        }
        return $b;
    }

    /** @return array<string,mixed> */
    private function thread_(int $id): array
    {
        $t = Database::one(
            "SELECT t.id, t.board_id, t.user_id, t.title, t.locked, t.created_at, b.name AS board_name
               FROM forum_threads t JOIN forum_boards b ON b.id = t.board_id WHERE t.id = ?",
            [$id]
        );
        if ($t === null) {
            Http::abort(404, 'Dieses Thema gibt es nicht.');
        }
        return $t;
    }

    /** @return array<string,string> */
    private function validate(?string $title, string $body): array
    {
        $errors = [];
        if ($title !== null && (str_len($title) < 3 || str_len($title) > 100)) {
            $errors['title'] = 'Der Titel muss 3 bis 100 Zeichen lang sein.';
        }
        if (str_len($body) < 2 || str_len($body) > 5000) {
            $errors['body'] = 'Der Text muss 2 bis 5000 Zeichen lang sein.';
        }
        return $errors;
    }

    /** The posting user's id. Needs a public player name and respects a short flood delay. */
    private function postingUser(): int
    {
        $user = Auth::user();
        if (trim((string) $user['display_name']) === '') {
            Session::flash('error', 'Lege zuerst einen Spielernamen fest, dann kannst du im Forum schreiben.');
            redirect('/konto');
        }
        $last = (int) Database::value('SELECT MAX(created_at) FROM forum_posts WHERE user_id = ?', [$user['id']]);
        if ($last > time() - self::FLOOD_SECONDS) {
            Http::abort(429, 'Bitte warte einen Moment, bevor du erneut schreibst.');
        }
        return (int) $user['id'];
    }

    /** @param array<string,mixed> $board @param array<string,string> $form @param array<string,string> $errors */
    private function renderNew(array $board, array $form, array $errors, int $status = 200): void
    {
        View::render('forum/new', ['title' => 'Neues Thema', 'board' => $board, 'form' => $form, 'errors' => $errors], $status);
    }
}
