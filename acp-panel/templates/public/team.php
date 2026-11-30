<h1>Team</h1>
<?php if (!$members): ?><p class="muted">Noch keine Teammitglieder eingetragen.</p><?php endif; ?>
<?php foreach ($members as $m): ?>
    <div class="box">
        <h3><?= e($m['display_name']) ?> <span class="badge"><?= $m['role'] === 'admin' ? 'Admin' : 'Redaktion' ?></span></h3>
        <?php if ($m['about'] !== ''): ?><p><?= e($m['about']) ?></p><?php endif; ?>
    </div>
<?php endforeach; ?>
