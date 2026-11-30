<p class="crumbs"><a href="<?= e(url('/forum/board/' . (int) $board['id'])) ?>">&laquo; <?= e($board['name']) ?></a></p>
<h1>Neues Thema</h1>
<form method="post" action="<?= e(url('/forum/board/' . (int) $board['id'])) ?>" class="form wide">
    <?= csrf_field() ?>
    <label>Titel
        <input type="text" name="title" value="<?= e($form['title']) ?>" maxlength="100" required autofocus>
        <?php if (isset($errors['title'])): ?><span class="field-error"><?= e($errors['title']) ?></span><?php endif; ?>
    </label>
    <label>Text
        <textarea name="body" rows="9" maxlength="5000" required><?= e($form['body']) ?></textarea>
        <span class="hint">Absätze durch eine Leerzeile, <code>**fett**</code>, <code>*kursiv*</code>, Listen mit <code>-</code>, Links als https://… einfügen.</span>
        <?php if (isset($errors['body'])): ?><span class="field-error"><?= e($errors['body']) ?></span><?php endif; ?>
    </label>
    <div class="form-actions">
        <button type="submit" class="btn">Veröffentlichen</button>
        <a href="<?= e(url('/forum/board/' . (int) $board['id'])) ?>">Abbrechen</a>
    </div>
</form>
