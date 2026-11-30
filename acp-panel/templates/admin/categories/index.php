<?php use App\Content; ?>
<h1>Kategorien</h1>

<p class="cats">
    <?php foreach (Content::TYPES as $key => $def): ?>
        <a href="<?= e(url('/admin/categories?type=' . $key)) ?>"<?= $type === $key ? ' class="on"' : '' ?>><?= e($def['plural']) ?></a>
    <?php endforeach; ?>
</p>

<form method="post" action="<?= e(url('/admin/categories')) ?>" class="filters">
    <?= csrf_field() ?>
    <input type="hidden" name="type" value="<?= e($type) ?>">
    <input type="text" name="name" value="<?= e($name) ?>" placeholder="Neue Kategorie für <?= e(Content::plural($type)) ?>" maxlength="100" required>
    <button type="submit" class="btn">Hinzufügen</button>
</form>
<?php if ($error): ?><p class="field-error"><?= e($error) ?></p><?php endif; ?>

<?php if (!$categories): ?>
    <p class="muted">Noch keine Kategorien für <?= e(Content::plural($type)) ?>.</p>
<?php else: ?>
    <table>
        <thead><tr><th>Name</th><th>Einträge</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($categories as $c): ?>
            <tr>
                <td><?= e($c['name']) ?></td>
                <td><?= e($c['post_count']) ?></td>
                <td class="actions">
                    <a href="<?= e(url('/admin/categories/' . (int) $c['id'] . '/edit')) ?>">Umbenennen</a>
                    <form method="post" action="<?= e(url('/admin/categories/' . (int) $c['id'] . '/delete')) ?>" class="inline" data-confirm="Kategorie löschen? Die Einträge bleiben erhalten.">
                        <?= csrf_field() ?>
                        <button type="submit" class="link danger">Löschen</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
