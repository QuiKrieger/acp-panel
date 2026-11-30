<section class="hero-box">
    <p class="eyebrow">Community für Spieler</p>
    <h1>Dein Spielstand. <span class="grad">Deine Crew.</span></h1>
    <p class="lead">Trage deine Konsolen ein, sortiere deinen Backlog, zeig was du durchgespielt hast und finde Mitspieler im Forum.</p>
    <?php if (!$isMember): ?>
        <p class="hero-actions"><a class="btn" href="<?= e(url('/registrieren')) ?>">Kostenlos mitmachen</a> <a class="btn btn-ghost" href="<?= e(url('/login')) ?>">Login</a></p>
    <?php else: ?>
        <p class="hero-actions"><a class="btn" href="<?= e(url('/bibliothek')) ?>">Meine Bibliothek</a> <a class="btn btn-ghost" href="<?= e(url('/forum')) ?>">Zum Forum</a></p>
    <?php endif; ?>
</section>

<div class="cards">
    <div class="card"><span class="num"><?= e($stats['members']) ?></span><span>Mitglieder</span></div>
    <div class="card"><span class="num"><?= e($stats['games']) ?></span><span>Spiele im Katalog</span></div>
    <div class="card"><span class="num"><?= e($stats['playing']) ?></span><span>werden gerade gespielt</span></div>
    <div class="card"><span class="num"><?= e($stats['done']) ?></span><span>durchgespielt</span></div>
</div>

<h2>Neueste News</h2>
<?php if (!$news): ?><p class="muted">Noch keine Beiträge.</p><?php endif; ?>
<div class="news-grid">
    <?php foreach ($news as $p): ?>
        <a class="box news-card" href="<?= e(url('/news/' . (int) $p['id'])) ?>">
            <span class="meta"><?= e(fmt_day((int) $p['created_at'])) ?> &middot; <?= e($p['author']) ?></span>
            <span class="news-title"><?= e($p['title']) ?></span>
            <?php if ($p['summary'] !== ''): ?><span class="news-sum"><?= e($p['summary']) ?></span><?php endif; ?>
        </a>
    <?php endforeach; ?>
</div>
<?php if ($news): ?><p><a href="<?= e(url('/news')) ?>">Alle News &raquo;</a></p><?php endif; ?>

<div class="two-col">
    <section>
        <h2>Aus dem Forum</h2>
        <?php if (!$isMember): ?>
            <p class="muted">Das Forum ist für Mitglieder. <a href="<?= e(url('/registrieren')) ?>">Registriere dich</a>, um mitzureden.</p>
        <?php elseif (!$threads): ?>
            <p class="muted">Noch keine Themen. <a href="<?= e(url('/forum')) ?>">Starte das erste!</a></p>
        <?php else: ?>
            <ul class="plain list-rows">
                <?php foreach ($threads as $t): ?>
                    <li><a href="<?= e(url('/forum/thread/' . (int) $t['id'])) ?>"><?= e($t['title']) ?></a>
                        <span class="meta"><?= e($t['board']) ?> &middot; <?= e($t['author']) ?> &middot; <?= e(fmt_date((int) $t['last_post_at'])) ?></span></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
    <section>
        <h2>Gerade beliebt</h2>
        <?php if (!$isMember): ?>
            <p class="muted">Melde dich an, um zu sehen, was die Community gerade spielt.</p>
        <?php elseif (!$topGames): ?>
            <p class="muted">Noch keine Spiele eingetragen.</p>
        <?php else: ?>
            <ul class="plain list-rows">
                <?php foreach ($topGames as $g): ?>
                    <li><a href="<?= e(url('/spiele/' . (int) $g['id'])) ?>"><?= e($g['name']) ?></a>
                        <span class="meta"><?= e($g['players']) ?> Spieler</span></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<?php if ($guides): ?>
    <h2>Neue Guides</h2>
    <ul class="plain list-rows">
        <?php foreach ($guides as $p): ?>
            <li><a href="<?= e(url('/tutorials/' . (int) $p['id'])) ?>"><?= e($p['title']) ?></a><span class="meta"><?= e(fmt_day((int) $p['created_at'])) ?></span></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
