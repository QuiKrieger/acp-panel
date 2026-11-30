<h1><?= e($title) ?></h1>
<form method="post" action="<?= e(url($action)) ?>" class="form">
    <?= csrf_field() ?>
    <label>Name
        <input type="text" name="name" value="<?= e($link['name']) ?>" maxlength="100" required>
        <?php if (isset($errors['name'])): ?><span class="field-error"><?= e($errors['name']) ?></span><?php endif; ?>
    </label>
    <label>Adresse
        <input type="text" name="url" value="<?= e($link['url']) ?>" maxlength="255" required>
        <?php if (isset($errors['url'])): ?><span class="field-error"><?= e($errors['url']) ?></span><?php endif; ?>
    </label>
    <label>Beschreibung <span class="muted">(optional)</span>
        <input type="text" name="description" value="<?= e($link['description']) ?>" maxlength="300">
        <?php if (isset($errors['description'])): ?><span class="field-error"><?= e($errors['description']) ?></span><?php endif; ?>
    </label>
    <label>Reihenfolge <span class="muted">(kleinere Zahl steht weiter oben)</span>
        <input type="text" name="sort_order" value="<?= e($link['sort_order']) ?>" maxlength="6">
        <?php if (isset($errors['sort_order'])): ?><span class="field-error"><?= e($errors['sort_order']) ?></span><?php endif; ?>
    </label>
    <label class="check"><input type="checkbox" name="active" value="1"<?= (int) $link['active'] === 1 ? ' checked' : '' ?>> Auf der Linkseite anzeigen</label>
    <div class="form-actions">
        <button type="submit" class="btn">Speichern</button>
        <a href="<?= e(url('/admin/links')) ?>">Abbrechen</a>
    </div>
</form>
