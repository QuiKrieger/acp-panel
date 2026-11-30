<?php
use App\Auth;
use App\Content;
use App\Http;

$path = Http::path();
$type = Http::query('type');
$link = static function (string $href, string $label, bool $active, string $ico = 'star'): string {
    return '<a class="navi' . ($active ? ' active' : '') . '" href="' . e(url($href)) . '">' . icon($ico) . '<span>' . e($label) . '</span></a>';
};
$me = Auth::user();
?>
<h2>Übersicht</h2>
<?= $link('/admin', 'Dashboard', $path === '/admin', 'grid') ?>

<h2>Inhalte</h2>
<?php foreach (Content::TYPES as $key => $def):
    $active = str_starts_with($path, '/admin/posts') && ($type === $key || ($type === '' && $key === 'news' && $path === '/admin/posts')); ?>
    <?= $link('/admin/posts?type=' . $key, $def['plural'], $active, $key === 'news' ? 'news' : 'book') ?>
<?php endforeach; ?>

<?php if (Auth::isAdmin()): ?>
    <h2>Verwaltung</h2>
    <?= $link('/admin/categories', 'Kategorien', str_starts_with($path, '/admin/categories'), 'tag') ?>
    <?= $link('/admin/links', 'Links', str_starts_with($path, '/admin/links'), 'link') ?>
    <?= $link('/admin/boards', 'Foren', str_starts_with($path, '/admin/boards'), 'forum') ?>
    <?= $link('/admin/platforms', 'Plattformen', str_starts_with($path, '/admin/platforms'), 'desktop') ?>
    <?= $link('/admin/users', 'Benutzer', str_starts_with($path, '/admin/users'), 'users') ?>
    <?= $link('/admin/audit', 'Audit-Log', $path === '/admin/audit', 'list') ?>
<?php endif; ?>

<h2>Konto</h2>
<?= $link('/admin/account', 'Mein Konto', $path === '/admin/account', 'user') ?>
<a class="navi" href="<?= e(url('/forum')) ?>"><?= icon('forum') ?><span>Community</span></a>
<a class="navi" href="<?= e(url('/')) ?>"><?= icon('globe') ?><span>Zur Website</span></a>
<form method="post" action="<?= e(url('/logout')) ?>">
    <?= csrf_field() ?>
    <button type="submit" class="navi navi-button"><?= icon('logout') ?><span>Abmelden</span></button>
</form>
<p class="whoami">Angemeldet als <strong><?= e($me['username'] ?? '') ?></strong> (<?= e($me['role'] ?? '') ?>)</p>
