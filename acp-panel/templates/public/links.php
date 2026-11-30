<h1>Links</h1>
<p>Seiten und Projekte, die wir empfehlen.</p>
<?php if (!$links): ?><p class="muted">Noch keine Links eingetragen.</p><?php endif; ?>
<?php foreach ($links as $l): ?>
    <div class="box">
        <h3><a href="<?= e($l['url']) ?>" rel="nofollow noopener noreferrer" target="_blank"><?= e($l['name']) ?></a></h3>
        <?php if ($l['description'] !== ''): ?><p><?= e($l['description']) ?></p><?php endif; ?>
    </div>
<?php endforeach; ?>
