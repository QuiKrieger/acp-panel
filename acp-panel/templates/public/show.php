<?php use App\Content; use App\Format; ?>
<?php if ($isPreview): ?>
    <div class="alert alert-error" role="status">Vorschau: Dieser Eintrag ist noch ein Entwurf und für Besucher nicht sichtbar.</div>
<?php endif; ?>

<p class="crumbs"><a href="<?= e(url(Content::publicPath($type))) ?>">&laquo; <?= e(Content::plural($type)) ?></a></p>
<h1><?= e($post['title']) ?></h1>
<p class="meta">
    <?= e(fmt_day((int) $post['created_at'])) ?> &middot; <?= e($post['author']) ?>
    <?php if ($post['category_name']): ?> &middot; <?= e($post['category_name']) ?><?php endif; ?>
</p>

<?php if ($post['image_name']): ?>
    <img class="hero" src="<?= e(url('/files/image/' . (int) $post['id'])) ?>" alt="">
<?php endif; ?>
<?php if ($post['summary'] !== ''): ?><p class="lead"><?= e($post['summary']) ?></p><?php endif; ?>

<div class="prose"><?= Format::text($post['body']) /* escapes everything first, see App\Format */ ?></div>
