<h1>Mitglieder</h1>
<form method="get" action="<?= e(url('/mitglieder')) ?>" class="filters">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Spielername suchen …" maxlength="40" aria-label="Spielername suchen">
    <button type="submit" class="btn">Suchen</button>
</form>
<?php if (!$members): ?><p class="muted">Keine Mitglieder gefunden.</p><?php endif; ?>
<div class="member-grid">
    <?php foreach ($members as $m): ?>
        <a class="member-card" href="<?= e(url('/mitglieder/' . (int) $m['id'])) ?>">
            <span class="avatar <?= e(avatar_class((string) $m['display_name'])) ?>" aria-hidden="true"><?= e(initial((string) $m['display_name'])) ?></span>
            <span class="member-name"><?= e($m['display_name']) ?><?php if ($m['role'] !== 'member'): ?> <span class="badge"><?= $m['role'] === 'admin' ? 'Admin' : 'Team' ?></span><?php endif; ?></span>
            <span class="meta"><?= e($m['playing']) ?> spielt &middot; <?= e($m['backlog']) ?> Backlog &middot; <?= e($m['completed']) ?> geschafft</span>
            <?php if ($m['platforms']): ?><span class="chips"><?php foreach ($m['platforms'] as $pl): ?><span class="chip"><?= e($pl) ?></span><?php endforeach; ?></span><?php endif; ?>
        </a>
    <?php endforeach; ?>
</div>
<?php App\View::partial('pagination', ['pagePath' => '/mitglieder', 'page' => $page, 'pages' => $pages, 'params' => ['q' => $q]]); ?>
