<?php

declare(strict_types=1);

namespace App;

/**
 * Safe image uploads (teaser pictures): JPEG, PNG, GIF, WebP.
 * Stored OUTSIDE the web root (storage/uploads/) and served by a controller.
 *
 * Rules: the type is derived from the real file content, never trusted from the client;
 * the stored name is random; nothing that a server could execute or a browser could
 * run as a page (php, html, svg, js …) is accepted.
 */
final class Upload
{
    private const IMAGE_TYPES = [
        IMAGETYPE_JPEG => ['image/jpeg', 'jpg'],
        IMAGETYPE_PNG  => ['image/png', 'png'],
        IMAGETYPE_GIF  => ['image/gif', 'gif'],
        IMAGETYPE_WEBP => ['image/webp', 'webp'],
    ];

    private const MAX_PIXELS_PER_SIDE = 8000;
    private const IMAGE_PATTERN       = '/^[a-f0-9]{32}\.(jpg|png|gif|webp)$/';

    public static function wasSubmitted(string $field): bool
    {
        return isset($_FILES[$field]['error']) && $_FILES[$field]['error'] !== UPLOAD_ERR_NO_FILE;
    }

    /** @return array{name:string,mime:string} */
    public static function saveImage(string $field): array
    {
        $file = self::checkedUpload($field, Config::int('UPLOAD_MAX_MB', 5));

        $info = @getimagesize($file['tmp_name']);
        if ($info === false || !isset(self::IMAGE_TYPES[$info[2]])) {
            throw new UploadException('Es sind nur Bilder im Format JPEG, PNG, GIF oder WebP erlaubt.');
        }
        if ($info[0] > self::MAX_PIXELS_PER_SIDE || $info[1] > self::MAX_PIXELS_PER_SIDE) {
            throw new UploadException('Das Bild ist zu groß (Breite/Höhe).');
        }

        [$mime, $ext] = self::IMAGE_TYPES[$info[2]];
        $name = bin2hex(random_bytes(16)) . '.' . $ext;
        self::store($file['tmp_name'], self::dir('uploads') . '/' . $name);

        return ['name' => $name, 'mime' => $mime];
    }

    public static function imagePath(?string $name): ?string
    {
        return $name !== null && preg_match(self::IMAGE_PATTERN, $name) ? self::dir('uploads', false) . '/' . $name : null;
    }

    public static function deleteImage(?string $name): void
    {
        self::remove(self::imagePath($name));
    }

    /** @return array{tmp_name:string,size:int} */
    private static function checkedUpload(string $field, int $maxMb): array
    {
        $file = $_FILES[$field] ?? null;
        if (!is_array($file) || !is_int($file['error'] ?? null) || !is_string($file['tmp_name'] ?? null) || !is_int($file['size'] ?? null)) {
            throw new UploadException('Ungültiger Upload.');
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new UploadException(match ($file['error']) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Die Datei ist zu groß.',
                UPLOAD_ERR_PARTIAL                        => 'Der Upload wurde unterbrochen. Bitte erneut versuchen.',
                default                                   => 'Der Upload ist fehlgeschlagen.',
            });
        }
        if ($file['size'] > $maxMb * 1024 * 1024) {
            throw new UploadException('Die Datei ist zu groß (maximal ' . $maxMb . ' MB).');
        }
        if (!is_uploaded_file($file['tmp_name'])) {
            throw new UploadException('Ungültiger Upload.');
        }
        return ['tmp_name' => $file['tmp_name'], 'size' => $file['size']];
    }

    private static function dir(string $sub, bool $create = true): string
    {
        $dir = ROOT . '/storage/' . $sub;
        if ($create && !is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new UploadException('Das Upload-Verzeichnis ist nicht verfügbar.');
        }
        return $dir;
    }

    private static function store(string $tmp, string $destination): void
    {
        if (!move_uploaded_file($tmp, $destination)) {
            throw new UploadException('Die Datei konnte nicht gespeichert werden.');
        }
        @chmod($destination, 0640);
    }

    private static function remove(?string $path): void
    {
        if ($path !== null && is_file($path)) {
            @unlink($path);
        }
    }
}
