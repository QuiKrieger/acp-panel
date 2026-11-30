<h1>Spiele</h1>
<form method="get" action="<?= e(url('/spiele')) ?>" class="filters">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Spiel suchen …" maxlength="40" aria-label="Spiel suchen">
    <button type="submit" class="btn">Suchen</button>
</form>
<?php if (!$games): ?><p class="muted">Keine Spiele gefunden. <a href="<?= e(url('/bibliothek')) ?>">Trage das erste ein!</a></p><?php endif; ?>
<div class="member-grid">
    <?php foreach ($games as $g): ?>
        <a class="member-card" href="<?= e(url('/spiele/' . (int) $g['id'])) ?>">
            <span class="member-name"><?= e($g['name']) ?></span>
            <span class="meta"><?= e($g['total']) ?> in Bibliotheken &middot; <?= e($g['playing']) ?> spielen es gerade &middot; <?= e($g['completed']) ?> durchgespielt</span>
        </a>
    <?php endforeach; ?>
</div>
<?php App\View::partial('pagination', ['pagePath' => '/spiele', 'page' => $page, 'pages' => $pages, 'params' => ['q' => $q]]); ?>
