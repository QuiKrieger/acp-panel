<?php
use App\Http;
use App\Session;

$flash   = Session::takeFlashes();
$path    = Http::path();
$noindex = ($noindex ?? false) || str_starts_with($path, '/admin') || $path === '/login';
?><!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php if ($noindex): ?><meta name="robots" content="noindex, nofollow"><?php endif; ?>
    <title><?= e($title ?? '') ?> · <?= e(site_name()) ?></title>
    <link rel="stylesheet" href="<?= e(url('/assets/style.css')) ?>">
    <script src="<?= e(url('/assets/app.js')) ?>" defer></script>
</head>
<body>
<header id="header">
    <div class="bar">
        <a class="brand" href="<?= e(url('/')) ?>">
            <span class="logo" aria-hidden="true"><?= icon('gamepad') ?></span>
            <span class="brand-text"><span class="site-name"><?= e(site_name()) ?></span><span class="tagline"><?= e(site_tagline()) ?></span></span>
        </a>
        <div class="bar-user">
            <?php $barUser = App\Auth::user(); if ($barUser): ?>
                <a class="bar-me" href="<?= e(url('/konto')) ?>">
                    <span class="avatar avatar-sm <?= e(avatar_class((string) ($barUser['display_name'] ?: $barUser['username']))) ?>" aria-hidden="true"><?= e(initial((string) ($barUser['display_name'] ?: $barUser['username']))) ?></span>
                    <span class="bar-name"><?= e($barUser['display_name'] ?: 'Mein Konto') ?></span>
                </a>
            <?php else: ?>
                <a class="btn btn-ghost btn-small" href="<?= e(url('/login')) ?>">Login</a>
                <a class="btn btn-small" href="<?= e(url('/registrieren')) ?>">Registrieren</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<div id="container">
    <div id="wrap">
        <nav id="navigation" aria-label="Navigation">
            <?php App\View::partial($navPartial); ?>
        </nav>

        <main id="content">
            <?php foreach ($flash as $f): ?>
                <div class="alert alert-<?= e($f['type']) ?>" role="status"><?= e($f['message']) ?></div>
            <?php endforeach; ?>
            <?= $content ?>
        </main>
    </div>

</div>
<footer id="footer">
    <?= e(site_name()) ?> &middot; <a href="<?= e(url('/team')) ?>">Team</a> &middot; <a href="<?= e(url('/links')) ?>">Links</a>
</footer>
</body>
</html>
