<?php use App\Content; ?>
<h1>Übersicht</h1>
<div class="cards">
    <?php foreach (Content::TYPES as $key => $def): ?>
        <a class="card" href="<?= e(url('/admin/posts?type=' . $key)) ?>">
            <span class="num"><?= e($stats[$key]['total']) ?></span>
            <span><?= e($def['plural']) ?></span>
            <?php if ($stats[$key]['drafts'] > 0): ?><span class="meta"><?= e($stats[$key]['drafts']) ?> Entwurf/Entwürfe</span><?php endif; ?>
        </a>
    <?php endforeach; ?>
    <a class="card" href="<?= e(url('/admin/users')) ?>"><span class="num"><?= e($users) ?></span><span>Benutzer</span><span class="meta"><?= e($members) ?> Mitglieder</span></a>
    <div class="card"><span class="num"><?= e($games) ?></span><span>Spiele im Katalog</span></div>
    <div class="card"><span class="num"><?= e($threads) ?></span><span>Forenthemen</span></div>
</div>

<h2>Zuletzt bearbeitet</h2>
<?php if (!$recent): ?>
    <p class="muted">Noch keine Einträge. <a href="<?= e(url('/admin/posts/new?type=news')) ?>">Ersten News-Beitrag schreiben</a></p>
<?php else: ?>
    <table>
        <thead><tr><th>Titel</th><th>Typ</th><th>Status</th><th>Autor</th><th>Erstellt</th></tr></thead>
        <tbody>
        <?php foreach ($recent as $row): ?>
            <tr>
                <td><a href="<?= e(url('/admin/posts/' . (int) $row['id'] . '/edit')) ?>"><?= e($row['title']) ?></a></td>
                <td><?= e(Content::label($row['type'])) ?></td>
                <td><span class="badge badge-<?= e($row['status']) ?>"><?= $row['status'] === 'published' ? 'veröffentlicht' : 'Entwurf' ?></span></td>
                <td><?= e($row['owner_name'] ?? '–') ?></td>
                <td><?= e(fmt_date((int) $row['created_at'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
