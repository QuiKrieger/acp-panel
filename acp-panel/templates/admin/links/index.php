<div class="page-head">
    <h1>Links</h1>
    <a class="btn" href="<?= e(url('/admin/links/new')) ?>">+ Link anlegen</a>
</div>
<?php if (!$links): ?>
    <p class="muted">Noch keine Links.</p>
<?php else: ?>
    <table>
        <thead><tr><th>Name</th><th>Adresse</th><th>Reihenfolge</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($links as $l): ?>
            <tr>
                <td><?= e($l['name']) ?></td>
                <td class="wrap"><?= e($l['url']) ?></td>
                <td><?= e($l['sort_order']) ?></td>
                <td><?= (int) $l['active'] === 1 ? 'sichtbar' : '<span class="muted">ausgeblendet</span>' ?></td>
                <td class="actions">
                    <a href="<?= e(url('/admin/links/' . (int) $l['id'] . '/edit')) ?>">Bearbeiten</a>
                    <form method="post" action="<?= e(url('/admin/links/' . (int) $l['id'] . '/delete')) ?>" class="inline" data-confirm="Diesen Link löschen?">
                        <?= csrf_field() ?>
                        <button type="submit" class="link danger">Löschen</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
