<p class="crumbs"><a href="<?= e(url('/forum')) ?>">&laquo; Forum</a></p>
<div class="page-head">
    <h1><?= e($board['name']) ?></h1>
    <a class="btn" href="<?= e(url('/forum/board/' . (int) $board['id'] . '/neu')) ?>">+ Neues Thema</a>
</div>
<?php if ($board['description'] !== ''): ?><p class="muted"><?= e($board['description']) ?></p><?php endif; ?>
<?php if (!$threads): ?>
    <p class="muted">Hier ist noch nichts los. Schreib das erste Thema!</p>
<?php else: ?>
    <ul class="threads">
        <?php foreach ($threads as $t): ?>
            <li>
                <a class="thread-title" href="<?= e(url('/forum/thread/' . (int) $t['id'])) ?>"><?= e($t['title']) ?></a>
                <?php if ((int) $t['locked'] === 1): ?><span class="badge">geschlossen</span><?php endif; ?>
                <span class="meta"><?= e($t['author']) ?> &middot; <?= e(fmt_day((int) $t['created_at'])) ?></span>
                <span class="meta thread-stats"><?= e($t['replies']) ?> Antworten &middot; zuletzt <?= e(fmt_date((int) $t['last_post_at'])) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
<?php App\View::partial('pagination', ['pagePath' => '/forum/board/' . (int) $board['id'], 'page' => $page, 'pages' => $pages, 'params' => []]); ?>
