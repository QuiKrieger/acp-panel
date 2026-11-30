<?php use App\Content; ?>
<h1><?= e($title) ?></h1>
<form method="post" action="<?= e(url($action)) ?>" enctype="multipart/form-data" class="form">
    <?= csrf_field() ?>
    <input type="hidden" name="type" value="<?= e($type) ?>">

    <label>Titel
        <input type="text" name="title" value="<?= e($post['title']) ?>" maxlength="200" required>
        <?php if (isset($errors['title'])): ?><span class="field-error"><?= e($errors['title']) ?></span><?php endif; ?>
    </label>

    <label>Kurzfassung <span class="muted">(erscheint in Listen, optional)</span>
        <input type="text" name="summary" value="<?= e($post['summary']) ?>" maxlength="300">
        <?php if (isset($errors['summary'])): ?><span class="field-error"><?= e($errors['summary']) ?></span><?php endif; ?>
    </label>

    <label>Text
        <textarea name="body" rows="12" maxlength="20000"><?= e($post['body']) ?></textarea>
        <span class="hint">Absätze durch eine Leerzeile, <code>**fett**</code>, <code>*kursiv*</code>, <code>`Code`</code>, Listen mit <code>- </code>, Links als https://… einfügen.</span>
        <?php if (isset($errors['body'])): ?><span class="field-error"><?= e($errors['body']) ?></span><?php endif; ?>
    </label>

    <label>Kategorie
        <select name="category_id">
            <option value="">– keine –</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= e($c['id']) ?>"<?= (int) ($post['category_id'] ?? 0) === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['category_id'])): ?><span class="field-error"><?= e($errors['category_id']) ?></span><?php endif; ?>
    </label>

    <label>Status
        <select name="status">
            <option value="draft"<?= $post['status'] === 'draft' ? ' selected' : '' ?>>Entwurf (nicht öffentlich)</option>
            <option value="published"<?= $post['status'] === 'published' ? ' selected' : '' ?>>Veröffentlicht</option>
        </select>
        <?php if (isset($errors['status'])): ?><span class="field-error"><?= e($errors['status']) ?></span><?php endif; ?>
    </label>

    <label>Vorschaubild <span class="muted">(optional; JPEG, PNG, GIF oder WebP)</span>
        <?php if (!empty($post['image_name']) && $postId > 0): ?>
            <img class="preview" src="<?= e(url('/files/image/' . $postId)) ?>" alt="Aktuelles Bild">
            <span class="check"><input type="checkbox" name="remove_image" value="1"> Aktuelles Bild entfernen</span>
        <?php endif; ?>
        <input type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp">
        <?php if (isset($errors['image'])): ?><span class="field-error"><?= e($errors['image']) ?></span><?php endif; ?>
    </label>

    <div class="form-actions">
        <button type="submit" class="btn">Speichern</button>
        <a href="<?= e(url('/admin/posts?type=' . $type)) ?>">Abbrechen</a>
    </div>
</form>
