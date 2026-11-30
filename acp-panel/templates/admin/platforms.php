<h1>Plattformen</h1>
<p class="muted">Diese Konsolen und Systeme können Mitglieder in ihrem Profil und in der Bibliothek auswählen.</p>
<form method="post" action="<?= e(url('/admin/platforms')) ?>" class="box">
    <?= csrf_field() ?>
    <div class="grid-form">
        <label>Neue Plattform
            <input type="text" name="name" value="<?= e($name) ?>" maxlength="60" required>
            <?php if ($error): ?><span class="field-error"><?= e($error) ?></span><?php endif; ?>
        </label>
        <button type="submit" class="btn">Anlegen</button>
    </div>
</form>
<table>
    <thead><tr><th>Name</th><th>Besitzer</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($platforms as $p): ?>
        <tr>
            <td><?= e($p['name']) ?></td>
            <td><?= e($p['owners']) ?></td>
            <td class="actions">
                <form method="post" action="<?= e(url('/admin/platforms/' . (int) $p['id'] . '/delete')) ?>" class="inline" data-confirm="„<?= e($p['name']) ?>“ löschen? Sie wird auch bei allen Mitgliedern entfernt.">
                    <?= csrf_field() ?>
                    <button type="submit" class="link danger">Löschen</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
