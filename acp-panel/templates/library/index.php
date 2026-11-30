<?php use App\Library; ?>
<h1>Meine Bibliothek</h1>

<form method="post" action="<?= e(url('/bibliothek')) ?>" class="box add-game">
    <?= csrf_field() ?>
    <h3>Spiel hinzufügen</h3>
    <div class="grid-form">
        <label>Spielname
            <input type="text" name="name" value="<?= e($form['name']) ?>" maxlength="<?= e(Library::NAME_MAX) ?>" list="game-suggestions" autocomplete="off" required>
            <datalist id="game-suggestions">
                <?php foreach ($suggest as $n): ?><option value="<?= e($n) ?>"><?php endforeach; ?>
            </datalist>
            <?php if (isset($errors['name'])): ?><span class="field-error"><?= e($errors['name']) ?></span><?php endif; ?>
        </label>
        <label>Plattform
            <select name="platform_id">
                <option value="">– egal –</option>
                <?php foreach ($platforms as $p): ?>
                    <option value="<?= e($p['id']) ?>"<?= (string) $form['platform_id'] === (string) $p['id'] ? ' selected' : '' ?>><?= e($p['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['platform_id'])): ?><span class="field-error"><?= e($errors['platform_id']) ?></span><?php endif; ?>
        </label>
        <label>Status
            <select name="status">
                <?php foreach (Library::STATUSES as $key => $def): ?>
                    <option value="<?= e($key) ?>"<?= $form['status'] === $key ? ' selected' : '' ?>><?= e($def['label']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['status'])): ?><span class="field-error"><?= e($errors['status']) ?></span><?php endif; ?>
        </label>
        <button type="submit" class="btn">Hinzufügen</button>
    </div>
</form>

<nav class="tabs" aria-label="Status">
    <?php foreach (Library::STATUSES as $key => $def): ?>
        <a href="<?= e(url('/bibliothek?status=' . $key)) ?>" class="<?= $filter === $key ? 'on' : '' ?>"><?= e($def['label']) ?> <span class="count"><?= e($counts[$key] ?? 0) ?></span></a>
    <?php endforeach; ?>
</nav>

<?php if (!$entries): ?>
    <p class="muted">Hier ist noch nichts eingetragen.</p>
<?php else: ?>
    <ul class="entries">
        <?php foreach ($entries as $en): ?>
            <li class="entry st-<?= e($en['status']) ?>">
                <div class="entry-title">
                    <a href="<?= e(url('/spiele/' . (int) $en['game_id'])) ?>"><?= e($en['name']) ?></a>
                    <?php if ($en['platform']): ?><span class="chip"><?= e($en['platform']) ?></span><?php endif; ?>
                </div>
                <form method="post" action="<?= e(url('/bibliothek/' . (int) $en['id'])) ?>" class="entry-form">
                    <?= csrf_field() ?>
                    <select name="status" aria-label="Status von <?= e($en['name']) ?>">
                            <?php foreach (Library::STATUSES as $key => $def): ?>
                                <option value="<?= e($key) ?>"<?= $en['status'] === $key ? ' selected' : '' ?>><?= e($def['label']) ?></option>
                            <?php endforeach; ?>
                    </select>
                    <select name="platform_id" aria-label="Plattform von <?= e($en['name']) ?>">
                            <option value="">– egal –</option>
                            <?php foreach ($platforms as $p): ?>
                                <option value="<?= e($p['id']) ?>"<?= (int) $en['platform_id'] === (int) $p['id'] ? ' selected' : '' ?>><?= e($p['name']) ?></option>
                            <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-small">Ändern</button>
                </form>
                <form method="post" action="<?= e(url('/bibliothek/' . (int) $en['id'] . '/entfernen')) ?>" class="inline" data-confirm="„<?= e($en['name']) ?>“ aus deiner Bibliothek entfernen?">
                    <?= csrf_field() ?>
                    <button type="submit" class="link danger">Entfernen</button>
                </form>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
