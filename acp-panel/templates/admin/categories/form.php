<h1>Kategorie umbenennen</h1>
<form method="post" action="<?= e(url('/admin/categories/' . (int) $cat['id'])) ?>" class="form">
    <?= csrf_field() ?>
    <label>Name
        <input type="text" name="name" value="<?= e($cat['name']) ?>" maxlength="100" required>
        <?php if ($error): ?><span class="field-error"><?= e($error) ?></span><?php endif; ?>
    </label>
    <div class="form-actions">
        <button type="submit" class="btn">Speichern</button>
        <a href="<?= e(url('/admin/categories?type=' . $cat['type'])) ?>">Abbrechen</a>
    </div>
</form>
