<h1>Audit-Log</h1>
<p class="muted">Wer hat wann was getan: Anmeldungen, fehlgeschlagene Anmeldungen und jede Änderung. Nur Admins sehen diese Seite.</p>
<?php if (!$rows): ?>
    <p class="muted">Noch keine Einträge.</p>
<?php else: ?>
    <table>
        <thead><tr><th>Zeit</th><th>Benutzer</th><th>Aktion</th><th>Objekt</th><th>IP</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= e(fmt_date((int) $r['created_at'])) ?></td>
                <td><?= e($r['username'] !== '' ? $r['username'] : '–') ?></td>
                <td><code><?= e($r['action']) ?></code></td>
                <td class="wrap"><?= e($r['target'] ?? '') ?></td>
                <td><?= e($r['ip']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php App\View::partial('pagination', ['pagePath' => '/admin/audit', 'page' => $page, 'pages' => $pages, 'params' => []]); ?>
<?php endif; ?>
