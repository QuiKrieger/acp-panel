<h1>Mein Konto</h1>

<h2>Öffentliches Profil</h2>
<p class="muted">Dein Anmeldename bleibt privat. Die anderen sehen nur deinen Spielernamen.</p>
<form method="post" action="<?= e(url('/konto/profil')) ?>" class="form">
    <?= csrf_field() ?>
    <label>Spielername
        <input type="text" name="display_name" value="<?= e($profile['display_name'] ?? '') ?>" maxlength="24" required>
        <?php if (isset($profileErrors['display_name'])): ?><span class="field-error"><?= e($profileErrors['display_name']) ?></span><?php endif; ?>
    </label>
    <label>Über mich <span class="muted">(optional)</span>
        <textarea name="about" rows="4" maxlength="500"><?= e($profile['about'] ?? '') ?></textarea>
        <?php if (isset($profileErrors['about'])): ?><span class="field-error"><?= e($profileErrors['about']) ?></span><?php endif; ?>
    </label>
    <fieldset class="check-grid">
        <legend>Meine Konsolen &amp; Plattformen</legend>
        <?php foreach ($platforms as $p): ?>
            <label class="check"><input type="checkbox" name="platforms[]" value="<?= e($p['id']) ?>"<?= in_array((int) $p['id'], $owned, true) ? ' checked' : '' ?>> <?= e($p['name']) ?></label>
        <?php endforeach; ?>
    </fieldset>
    <div class="form-actions"><button type="submit" class="btn">Profil speichern</button></div>
</form>

<h2>Passwort ändern</h2>
<form method="post" action="<?= e(url('/konto/passwort')) ?>" class="form" autocomplete="off">
    <?= csrf_field() ?>
    <label>Aktuelles Passwort
        <input type="password" name="current_password" maxlength="200" autocomplete="current-password" required>
        <?php if (isset($pwErrors['current_password'])): ?><span class="field-error"><?= e($pwErrors['current_password']) ?></span><?php endif; ?>
    </label>
    <label>Neues Passwort <span class="muted">(mindestens <?= e(App\Auth::PASSWORD_MIN) ?> Zeichen)</span>
        <input type="password" name="new_password" maxlength="200" autocomplete="new-password" required>
        <?php if (isset($pwErrors['new_password'])): ?><span class="field-error"><?= e($pwErrors['new_password']) ?></span><?php endif; ?>
    </label>
    <label>Neues Passwort wiederholen
        <input type="password" name="repeat_password" maxlength="200" autocomplete="new-password" required>
        <?php if (isset($pwErrors['repeat_password'])): ?><span class="field-error"><?= e($pwErrors['repeat_password']) ?></span><?php endif; ?>
    </label>
    <div class="form-actions"><button type="submit" class="btn">Passwort ändern</button></div>
</form>

<?php if ($canDelete): ?>
<h2>Konto löschen</h2>
<p class="muted">Löscht dein Profil, deine Konsolen und deine Bibliothek endgültig. Forenbeiträge bleiben anonym erhalten.</p>
<form method="post" action="<?= e(url('/konto/loeschen')) ?>" class="form" data-confirm="Dein Konto wirklich endgültig löschen?">
    <?= csrf_field() ?>
    <label>Passwort zur Bestätigung
        <input type="password" name="password" maxlength="200" autocomplete="current-password" required>
        <?php if ($deleteError): ?><span class="field-error"><?= e($deleteError) ?></span><?php endif; ?>
    </label>
    <div class="form-actions"><button type="submit" class="btn btn-danger">Konto löschen</button></div>
</form>
<?php endif; ?>
