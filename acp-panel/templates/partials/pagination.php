<?php if ($pages > 1):
    $href = static function (int $p) use ($pagePath, $params): string {
        $q = $params + ['seite' => $p > 1 ? $p : null];
        $q = array_filter($q, static fn ($v) => $v !== null && $v !== '' && $v !== 0);
        return url($pagePath) . ($q ? '?' . http_build_query($q) : '');
    };
    ?>
    <nav class="pagination" aria-label="Seiten">
        <?php if ($page > 1): ?><a href="<?= e($href($page - 1)) ?>">&laquo; Zurück</a><?php endif; ?>
        <span>Seite <?= e($page) ?> von <?= e($pages) ?></span>
        <?php if ($page < $pages): ?><a href="<?= e($href($page + 1)) ?>">Weiter &raquo;</a><?php endif; ?>
    </nav>
<?php endif; ?>
