<?php use App\Library; ?>
<p class="crumbs"><a href="<?= e(url('/spiele')) ?>">&laquo; Spiele</a></p>
<h1><?= e($game['name']) ?></h1>
<p><a class="btn btn-small" href="<?= e(url('/bibliothek')) ?>">Zu meiner Bibliothek</a></p>
<?php foreach (Library::STATUSES as $key => $def): ?>
    <h2><?= e($def['label']) ?> <span class="count"><?= e(count($groups[$key])) ?></span></h2>
    <?php if (!$groups[$key]): ?><p class="muted">–</p><?php else: ?>
        <ul class="game-list">
            <?php foreach ($groups[$key] as $u): ?>
                <li><a href="<?= e(url('/mitglieder/' . (int) $u['id'])) ?>"><?= e($u['display_name']) ?></a><?php if ($u['platform']): ?> <span class="chip"><?= e($u['platform']) ?></span><?php endif; ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
<?php endforeach; ?>
