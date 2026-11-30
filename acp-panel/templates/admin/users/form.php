<h1><?= e($title) ?></h1>
<form method="post" action="<?= e(url($action)) ?>" class="form" autocomplete="off">
    <?= csrf_field() ?>

    <label>Benutzername <span class="muted">(nur zum Anmelden, wird nie öffentlich angezeigt)</span>
        <?php if ($editing): ?>
            <input type="text" value="<?= e($user['username']) ?>" disabled>
        <?php else: ?>
            <input type="text" name="username" value="<?= e($user['username']) ?>" maxlength="32" required>
            <?php if (isset($errors['username'])): ?><span class="field-error"><?= e($errors['username']) ?></span><?php endif; ?>
        <?php endif; ?>
    </label>

    <label>E-Mail
        <input type="email" name="email" value="<?= e($user['email']) ?>" maxlength="190" required>
        <?php if (isset($errors['email'])): ?><span class="field-error"><?= e($errors['email']) ?></span><?php endif; ?>
    </label>

    <label>Rolle <span class="muted">(Admin: alles · Editor: eigene Einträge)</span>
        <select name="role">
            <?php foreach ($roles as $r): ?>
                <option value="<?= e($r) ?>"<?= $user['role'] === $r ? ' selected' : '' ?>><?= e($r) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['role'])): ?><span class="field-error"><?= e($errors['role']) ?></span><?php endif; ?>
    </label>

    <?php if ($editing): ?>
        <label class="check"><input type="checkbox" name="active" value="1"<?= (int) $user['active'] === 1 ? ' checked' : '' ?>> Konto aktiv</label>
    <?php endif; ?>

    <label><?= $editing ? 'Neues Passwort' : 'Passwort' ?> <span class="muted"><?= $editing ? '(leer lassen, um es nicht zu ändern)' : '(mindestens ' . App\Auth::PASSWORD_MIN . ' Zeichen)' ?></span>
        <input type="password" name="password" maxlength="200" autocomplete="new-password"<?= $editing ? '' : ' required' ?>>
        <?php if (isset($errors['password'])): ?><span class="field-error"><?= e($errors['password']) ?></span><?php endif; ?>
    </label>

    <div class="form-actions">
        <button type="submit" class="btn">Speichern</button>
        <a href="<?= e(url('/admin/users')) ?>">Abbrechen</a>
    </div>
</form>
