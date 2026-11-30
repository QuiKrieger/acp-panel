<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Database;
use App\Http;
use App\Upload;

/**
 * Serves teaser images from storage/ (outside the web root).
 * Files of unpublished posts are only available to people who may edit the post.
 */
final class FileController
{
    public function image(int $id): void
    {
        $post = $this->visiblePost($id, 'image_name, image_mime');
        $path = Upload::imagePath($post['image_name']);
        if ($path === null || !is_file($path)) {
            Http::abort(404, 'Datei nicht gefunden.');
        }

        header('Content-Type: ' . $post['image_mime']);
        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');
        header("Content-Security-Policy: default-src 'none'; sandbox");
        header('Cache-Control: private, max-age=3600');
        readfile($path);
    }

    /** @return array<string,mixed> */
    private function visiblePost(int $id, string $columns): array
    {
        // $columns is a fixed string from this class, never user input.
        $post = Database::one("SELECT $columns, status, owner_id FROM posts WHERE id = ?", [$id]);
        if ($post === null) {
            Http::abort(404, 'Datei nicht gefunden.');
        }
        if ($post['status'] !== 'published' && !Auth::canManage($post['owner_id'] !== null ? (int) $post['owner_id'] : null)) {
            Http::abort(404, 'Datei nicht gefunden.');
        }
        return $post;
    }
}
