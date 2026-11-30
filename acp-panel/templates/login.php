<h1>Login</h1>
<?php if ($error): ?>
    <div class="alert alert-error" role="alert"><?= e($error) ?></div>
<?php endif; ?>
<form method="post" action="<?= e(url('/login')) ?>" class="form" autocomplete="on">
    <?= csrf_field() ?>
    <label>Benutzername
        <input type="text" name="username" value="<?= e($username) ?>" maxlength="64" autocomplete="username" required autofocus>
    </label>
    <label>Passwort
        <input type="password" name="password" maxlength="200" autocomplete="current-password" required>
    </label>
    <button type="submit" class="btn">Anmelden</button>
</form>
<p class="muted">Noch kein Konto? <a href="<?= e(url('/registrieren')) ?>">Jetzt registrieren</a> – es dauert eine halbe Minute.</p>
