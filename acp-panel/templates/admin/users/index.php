<div class="page-head">
    <h1>Benutzer</h1>
    <a class="btn" href="<?= e(url('/admin/users/new')) ?>">+ Benutzer anlegen</a>
</div>
<table>
    <thead><tr><th>Benutzername</th><th>E-Mail</th><th>Rolle</th><th>Status</th><th>Einträge</th><th>Letzter Login</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($users as $u): ?>
        <tr>
            <td><?= e($u['username']) ?></td>
            <td class="wrap"><?= e($u['email']) ?></td>
            <td><span class="badge"><?= e($u['role']) ?></span></td>
            <td><?= (int) $u['active'] === 1 ? 'aktiv' : '<span class="muted">gesperrt</span>' ?></td>
            <td><?= e($u['post_count']) ?></td>
            <td><?= e(fmt_date($u['last_login'] !== null ? (int) $u['last_login'] : null)) ?></td>
            <td class="actions">
                <a href="<?= e(url('/admin/users/' . (int) $u['id'] . '/edit')) ?>">Bearbeiten</a>
                <form method="post" action="<?= e(url('/admin/users/' . (int) $u['id'] . '/delete')) ?>" class="inline" data-confirm="Benutzer löschen? Seine Einträge bleiben erhalten, verlieren aber den Autor.">
                    <?= csrf_field() ?>
                    <button type="submit" class="link danger">Löschen</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
