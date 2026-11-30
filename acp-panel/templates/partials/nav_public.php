<?php
use App\Auth;
use App\Http;

$path = Http::path();
$link = static function (string $href, string $label, string $ico = 'star') use ($path): string {
    $active = ($href === '/' ? $path === '/' : str_starts_with($path, $href)) ? ' active' : '';
    return '<a class="navi' . $active . '" href="' . e(url($href)) . '">' . icon($ico) . '<span>' . e($label) . '</span></a>';
};
$me = Auth::user();
?>
<div class="nav-group">
    <h2>Menü</h2>
    <?= $link('/', 'Startseite', 'home') ?>
    <?= $link('/news', 'News', 'news') ?>
    <?= $link('/tutorials', 'Guides', 'book') ?>
</div>

<div class="nav-group">
    <h2>Community</h2>
    <?= $link('/forum', 'Forum', 'forum') ?>
    <?= $link('/mitglieder', 'Mitglieder', 'users') ?>
    <?= $link('/spiele', 'Spiele', 'gamepad') ?>
</div>

<div class="nav-group">
    <h2>Mein Bereich</h2>
    <?php if ($me): ?>
        <?= $link('/bibliothek', 'Meine Bibliothek', 'library') ?>
        <?= $link('/konto', 'Mein Konto', 'user') ?>
        <?php if (Auth::isStaff()): ?><a class="navi" href="<?= e(url('/admin')) ?>"><?= icon('shield') ?><span>Admin-Bereich</span></a><?php endif; ?>
        <form method="post" action="<?= e(url('/logout')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="navi navi-button"><?= icon('logout') ?><span>Abmelden</span></button>
        </form>
    <?php else: ?>
        <?= $link('/login', 'Login', 'login') ?>
        <?= $link('/registrieren', 'Registrieren', 'plus') ?>
    <?php endif; ?>
</div>

<div class="nav-group">
    <h2>Mehr</h2>
    <?= $link('/links', 'Links', 'link') ?>
    <?= $link('/team', 'Team', 'star') ?>
</div>
