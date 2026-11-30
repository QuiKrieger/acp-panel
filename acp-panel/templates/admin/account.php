<h1>Mein Konto</h1>

<h2>Öffentliches Profil</h2>
<p class="muted">Dein Anmeldename bleibt privat. Öffentlich erscheint nur der Anzeigename, z. B. als Autor deiner Beiträge und auf der Teamseite.</p>
<form method="post" action="<?= e(url('/admin/account/profile')) ?>" class="form">
    <?= csrf_field() ?>
    <label>Anzeigename
        <input type="text" name="display_name" value="<?= e($profile['display_name'] ?? '') ?>" maxlength="50">
        <?php if (isset($profileErrors['display_name'])): ?><span class="field-error"><?= e($profileErrors['display_name']) ?></span><?php endif; ?>
    </label>
    <label>Über mich <span class="muted">(kurzer Text für die Teamseite)</span>
        <textarea name="about" rows="3" maxlength="500"><?= e($profile['about'] ?? '') ?></textarea>
        <?php if (isset($profileErrors['about'])): ?><span class="field-error"><?= e($profileErrors['about']) ?></span><?php endif; ?>
    </label>
    <label class="check"><input type="checkbox" name="team_visible" value="1"<?= !empty($profile['team_visible']) ? ' checked' : '' ?>> Auf der Teamseite anzeigen</label>
    <div class="form-actions"><button type="submit" class="btn">Profil speichern</button></div>
</form>

<h2>Passwort ändern</h2>
<form method="post" action="<?= e(url('/admin/account/password')) ?>" class="form" autocomplete="off">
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
