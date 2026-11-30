<?php

declare(strict_types=1);

namespace App;

/**
 * Safe text formatting for user-written content. Replaces BBCode.
 *
 * ALL input is HTML-escaped FIRST; afterwards only a fixed set of tags that this
 * class writes itself is added, so user input can never introduce markup:
 *   blank line = paragraph, line break = <br>, "- " lines = list,
 *   **bold**, *italic*, `code`, and http(s) links (rel="nofollow noopener ugc").
 */
final class Format
{
    public static function text(string $raw): string
    {
        $raw = str_replace(["\r\n", "\r"], "\n", trim($raw));
        if ($raw === '') {
            return '';
        }

        $out = '';
        foreach (preg_split('/\n{2,}/', $raw) ?: [] as $block) {
            $lines  = explode("\n", $block);
            $isList = count(array_filter($lines, static fn (string $l): bool => str_starts_with($l, '- '))) === count($lines);

            if ($isList) {
                $out .= '<ul>';
                foreach ($lines as $l) {
                    $out .= '<li>' . self::inline(substr($l, 2)) . '</li>';
                }
                $out .= '</ul>';
            } else {
                $out .= '<p>' . implode('<br>', array_map([self::class, 'inline'], $lines)) . '</p>';
            }
        }
        return $out;
    }

    private static function inline(string $line): string
    {
        $s = e($line); // everything user-supplied is escaped here, before any tag is added

        $s = preg_replace('/`([^`]+)`/', '<code>$1</code>', $s) ?? $s;
        $s = preg_replace('/\*\*(?=\S)(.+?)(?<=\S)\*\*/', '<strong>$1</strong>', $s) ?? $s;
        $s = preg_replace('/(?<![*\w])\*(?=\S)([^*]+?)(?<=\S)\*(?![*\w])/', '<em>$1</em>', $s) ?? $s;

        // http(s) links only. The URL is already escaped; it stops at whitespace, '<' or a quote entity.
        $s = preg_replace_callback(
            '#\bhttps?://[^\s<]+#i',
            static function (array $m): string {
                $url   = $m[0];
                $trail = '';
                while ($url !== '' && str_contains('.,;:!?)', substr($url, -1))) {
                    $trail = substr($url, -1) . $trail;
                    $url   = substr($url, 0, -1);
                }
                if (str_contains($url, '&quot;') || str_contains($url, '&#039;')) {
                    return $m[0]; // do not link anything that contained quotes
                }
                return '<a href="' . $url . '" rel="nofollow noopener noreferrer ugc" target="_blank">' . $url . '</a>' . $trail;
            },
            $s
        ) ?? $s;

        return $s;
    }
}
