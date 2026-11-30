<h1>Forum</h1>
<?php if (!$boards): ?><p class="muted">Noch keine Foren angelegt.</p><?php endif; ?>
<?php foreach ($boards as $b): ?>
    <a class="box board" href="<?= e(url('/forum/board/' . (int) $b['id'])) ?>">
        <span class="board-name"><?= e($b['name']) ?></span>
        <?php if ($b['description'] !== ''): ?><span class="meta"><?= e($b['description']) ?></span><?php endif; ?>
        <span class="meta"><?= e($b['threads']) ?> Themen<?= $b['last_post_at'] ? ' · zuletzt ' . e(fmt_date((int) $b['last_post_at'])) : '' ?></span>
    </a>
<?php endforeach; ?>
