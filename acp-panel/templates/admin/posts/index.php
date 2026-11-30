<?php use App\Auth; use App\Content; ?>
<div class="page-head">
    <h1><?= e(Content::plural($type)) ?> <span class="muted">(<?= e($total) ?>)</span></h1>
    <a class="btn" href="<?= e(url('/admin/posts/new?type=' . $type)) ?>">+ <?= e(Content::label($type)) ?> anlegen</a>
</div>

<?php if (!$posts): ?>
    <p class="muted">Noch keine Einträge.</p>
<?php else: ?>
    <table>
        <thead><tr><th>Titel</th><th>Kategorie</th><th>Status</th><th>Autor</th><th>Geändert</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($posts as $p):
            $can = Auth::canManage($p['owner_id'] !== null ? (int) $p['owner_id'] : null); ?>
            <tr>
                <td><a href="<?= e(url(Content::publicPath($type, (int) $p['id']))) ?>"><?= e($p['title']) ?></a></td>
                <td><?= e($p['category_name'] ?? '–') ?></td>
                <td><span class="badge badge-<?= e($p['status']) ?>"><?= $p['status'] === 'published' ? 'veröffentlicht' : 'Entwurf' ?></span></td>
                <td><?= e($p['owner_name'] ?? '–') ?></td>
                <td><?= e(fmt_date((int) $p['updated_at'])) ?></td>
                <td class="actions">
                    <?php if ($can): ?>
                        <a href="<?= e(url('/admin/posts/' . (int) $p['id'] . '/edit')) ?>">Bearbeiten</a>
                        <form method="post" action="<?= e(url('/admin/posts/' . (int) $p['id'] . '/delete')) ?>" class="inline" data-confirm="Diesen Eintrag endgültig löschen?">
                            <?= csrf_field() ?>
                            <button type="submit" class="link danger">Löschen</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php App\View::partial('pagination', ['pagePath' => '/admin/posts', 'page' => $page, 'pages' => $pages, 'params' => ['type' => $type]]); ?>
<?php endif; ?>
