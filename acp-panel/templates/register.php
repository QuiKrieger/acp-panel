<h1>Registrieren</h1>
<p>Mit einem Konto kannst du deine Konsolen und Spiele eintragen, Mitglieder finden und im Forum mitreden.
Eine E-Mail-Adresse brauchst du nicht.</p>
<?php if (isset($errors['form'])): ?><div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
<form method="post" action="<?= e(url('/registrieren')) ?>" class="form" autocomplete="off">
    <?= csrf_field() ?>
    <label>Benutzername <span class="muted">(zum Anmelden, bleibt privat)</span>
        <input type="text" name="username" value="<?= e($values['username']) ?>" maxlength="24" autocomplete="username" required>
        <?php if (isset($errors['username'])): ?><span class="field-error"><?= e($errors['username']) ?></span><?php endif; ?>
    </label>
    <label>Spielername <span class="muted">(so sehen dich die anderen)</span>
        <input type="text" name="display_name" value="<?= e($values['display_name']) ?>" maxlength="24" required>
        <?php if (isset($errors['display_name'])): ?><span class="field-error"><?= e($errors['display_name']) ?></span><?php endif; ?>
    </label>
    <label>Passwort <span class="muted">(mindestens <?= e(App\Auth::PASSWORD_MIN) ?> Zeichen)</span>
        <input type="password" name="password" maxlength="200" autocomplete="new-password" required>
        <?php if (isset($errors['password'])): ?><span class="field-error"><?= e($errors['password']) ?></span><?php endif; ?>
    </label>
    <label>Passwort wiederholen
        <input type="password" name="repeat_password" maxlength="200" autocomplete="new-password" required>
        <?php if (isset($errors['repeat_password'])): ?><span class="field-error"><?= e($errors['repeat_password']) ?></span><?php endif; ?>
    </label>
    <button type="submit" class="btn">Konto erstellen</button>
</form>
<p class="muted">Schon dabei? <a href="<?= e(url('/login')) ?>">Zum Login</a></p>
