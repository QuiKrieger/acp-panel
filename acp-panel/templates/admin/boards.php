<h1>Foren</h1>
<form method="post" action="<?= e(url('/admin/boards')) ?>" class="box">
    <?= csrf_field() ?>
    <h3>Neues Forum</h3>
    <div class="grid-form">
        <label>Name
            <input type="text" name="name" value="<?= e($form['name']) ?>" maxlength="80" required>
            <?php if (isset($errors['name'])): ?><span class="field-error"><?= e($errors['name']) ?></span><?php endif; ?>
        </label>
        <label>Beschreibung <span class="muted">(optional)</span>
            <input type="text" name="description" value="<?= e($form['description']) ?>" maxlength="200">
            <?php if (isset($errors['description'])): ?><span class="field-error"><?= e($errors['description']) ?></span><?php endif; ?>
        </label>
        <label>Reihenfolge
            <input type="text" name="sort_order" value="<?= e($form['sort_order']) ?>" maxlength="6">
            <?php if (isset($errors['sort_order'])): ?><span class="field-error"><?= e($errors['sort_order']) ?></span><?php endif; ?>
        </label>
        <button type="submit" class="btn">Anlegen</button>
    </div>
</form>
<table>
    <thead><tr><th>Name</th><th>Beschreibung</th><th>Themen</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($boards as $b): ?>
        <tr>
            <td><?= e($b['name']) ?></td>
            <td class="wrap"><?= e($b['description']) ?></td>
            <td><?= e($b['threads']) ?></td>
            <td class="actions">
                <form method="post" action="<?= e(url('/admin/boards/' . (int) $b['id'] . '/delete')) ?>" class="inline" data-confirm="Forum „<?= e($b['name']) ?>“ mit allen Themen löschen?">
                    <?= csrf_field() ?>
                    <button type="submit" class="link danger">Löschen</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
