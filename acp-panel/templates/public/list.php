<?php use App\Content; ?>
<h1><?= e(Content::plural($type)) ?></h1>

<?php if ($categories): ?>
    <p class="cats">
        <a href="<?= e(url(Content::publicPath($type))) ?>"<?= $cat === 0 ? ' class="on"' : '' ?>>Alle</a>
        <?php foreach ($categories as $c): ?>
            <a href="<?= e(url(Content::publicPath($type) . '?kategorie=' . (int) $c['id'])) ?>"<?= $cat === (int) $c['id'] ? ' class="on"' : '' ?>><?= e($c['name']) ?></a>
        <?php endforeach; ?>
    </p>
<?php endif; ?>

<?php if (!$posts): ?>
    <p class="muted">Hier gibt es noch nichts zu sehen.</p>
<?php endif; ?>

<?php foreach ($posts as $p): ?>
    <article class="box media">
        <?php if ($p['image_name']): ?>
            <a href="<?= e(url(Content::publicPath($type, (int) $p['id']))) ?>"><img class="teaser" src="<?= e(url('/files/image/' . (int) $p['id'])) ?>" alt="" loading="lazy"></a>
        <?php endif; ?>
        <div>
            <h3><a href="<?= e(url(Content::publicPath($type, (int) $p['id']))) ?>"><?= e($p['title']) ?></a></h3>
            <p class="meta">
                <?= e(fmt_day((int) $p['created_at'])) ?> &middot; <?= e($p['author']) ?>
                <?php if ($p['category_name']): ?> &middot; <?= e($p['category_name']) ?><?php endif; ?>
            </p>
            <?php if ($p['summary'] !== ''): ?><p><?= e($p['summary']) ?></p><?php endif; ?>
        </div>
    </article>
<?php endforeach; ?>

<?php App\View::partial('pagination', ['pagePath' => Content::publicPath($type), 'page' => $page, 'pages' => $pages, 'params' => ['kategorie' => $cat]]); ?>
