<?php use App\Library; ?>
<p class="crumbs"><a href="<?= e(url('/mitglieder')) ?>">&laquo; Mitglieder</a></p>
<div class="profile-head">
    <span class="avatar avatar-big <?= e(avatar_class((string) $m['display_name'])) ?>" aria-hidden="true"><?= e(initial((string) $m['display_name'])) ?></span>
    <div>
        <h1><?= e($m['display_name']) ?><?php if ($m['role'] !== 'member'): ?> <span class="badge"><?= $m['role'] === 'admin' ? 'Admin' : 'Team' ?></span><?php endif; ?></h1>
        <p class="meta">Dabei seit <?= e(fmt_day((int) $m['created_at'])) ?></p>
    </div>
</div>
<?php if ($isMe): ?><p><a class="btn btn-small" href="<?= e(url('/konto')) ?>">Profil bearbeiten</a> <a class="btn btn-small btn-ghost" href="<?= e(url('/bibliothek')) ?>">Bibliothek verwalten</a></p><?php endif; ?>

<?php if ($aboutHtml !== ''): ?><div class="prose box"><?= $aboutHtml /* escaped by App\Format */ ?></div><?php endif; ?>

<h2>Konsolen &amp; Plattformen</h2>
<?php if (!$platforms): ?><p class="muted">Noch keine Plattformen eingetragen.</p><?php else: ?>
    <p class="chips"><?php foreach ($platforms as $pl): ?><span class="chip"><?= e($pl) ?></span><?php endforeach; ?></p>
<?php endif; ?>

<?php foreach (Library::STATUSES as $key => $def): ?>
    <h2><?= e($def['label']) ?> <span class="count"><?= e(count($games[$key])) ?></span></h2>
    <?php if (!$games[$key]): ?><p class="muted">–</p><?php else: ?>
        <ul class="game-list">
            <?php foreach ($games[$key] as $g): ?>
                <li><a href="<?= e(url('/spiele/' . (int) $g['id'])) ?>"><?= e($g['name']) ?></a><?php if ($g['platform']): ?> <span class="chip"><?= e($g['platform']) ?></span><?php endif; ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
<?php endforeach; ?>
