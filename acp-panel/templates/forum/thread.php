<?php use App\Auth; ?>
<p class="crumbs"><a href="<?= e(url('/forum')) ?>">Forum</a> &raquo; <a href="<?= e(url('/forum/board/' . (int) $thread['board_id'])) ?>"><?= e($thread['board_name']) ?></a></p>
<div class="page-head">
    <h1><?= e($thread['title']) ?> <?php if ((int) $thread['locked'] === 1): ?><span class="badge">geschlossen</span><?php endif; ?></h1>
    <?php if (Auth::isAdmin()): ?>
        <form method="post" action="<?= e(url('/forum/thread/' . (int) $thread['id'] . '/sperren')) ?>" class="inline">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-small btn-ghost"><?= (int) $thread['locked'] === 1 ? 'Öffnen' : 'Schließen' ?></button>
        </form>
    <?php endif; ?>
</div>

<?php foreach ($posts as $p): ?>
    <article class="post" id="beitrag-<?= e($p['id']) ?>">
        <aside class="post-author">
            <span class="avatar <?= e(avatar_class((string) $p['author'])) ?>" aria-hidden="true"><?= e(initial((string) $p['author'])) ?></span>
            <?php if ($p['author_id']): ?>
                <a href="<?= e(url('/mitglieder/' . (int) $p['author_id'])) ?>"><?= e($p['author']) ?></a>
                <?php if ($p['author_role'] !== 'member'): ?><span class="badge"><?= $p['author_role'] === 'admin' ? 'Admin' : 'Team' ?></span><?php endif; ?>
            <?php else: ?>
                <span class="muted"><?= e($p['author']) ?></span>
            <?php endif; ?>
        </aside>
        <div class="post-body">
            <p class="meta"><?= e(fmt_date((int) $p['created_at'])) ?></p>
            <div class="prose"><?= $p['html'] /* escaped by App\Format */ ?></div>
            <?php if (Auth::canManage($p['user_id'] !== null ? (int) $p['user_id'] : null)): ?>
                <form method="post" action="<?= e(url('/forum/post/' . (int) $p['id'] . '/loeschen')) ?>" class="inline" data-confirm="<?= (int) $p['id'] === $firstPostId ? 'Das ganze Thema samt Antworten löschen?' : 'Diesen Beitrag löschen?' ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="link danger">Löschen</button>
                </form>
            <?php endif; ?>
        </div>
    </article>
<?php endforeach; ?>

<?php App\View::partial('pagination', ['pagePath' => '/forum/thread/' . (int) $thread['id'], 'page' => $page, 'pages' => $pages, 'params' => []]); ?>

<?php if ((int) $thread['locked'] === 1): ?>
    <p class="muted">Dieses Thema ist geschlossen.</p>
<?php else: ?>
    <h2>Antworten</h2>
    <form method="post" action="<?= e(url('/forum/thread/' . (int) $thread['id'] . '/antwort')) ?>" class="form wide">
        <?= csrf_field() ?>
        <label>Deine Antwort
            <textarea name="body" rows="5" maxlength="5000" required><?= e($body) ?></textarea>
        </label>
        <?php if (isset($errors['body'])): ?><span class="field-error"><?= e($errors['body']) ?></span><?php endif; ?>
        <div class="form-actions"><button type="submit" class="btn">Antwort senden</button></div>
    </form>
<?php endif; ?>
