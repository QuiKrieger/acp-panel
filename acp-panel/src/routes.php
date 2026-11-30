<?php

declare(strict_types=1);

use App\Controllers\Admin;
use App\Controllers\AuthController;
use App\Controllers\ContentController;
use App\Controllers\FileController;
use App\Controllers\ForumController;
use App\Controllers\GameController;
use App\Controllers\HomeController;
use App\Controllers\LibraryController;
use App\Controllers\LinkController;
use App\Controllers\MemberController;
use App\Controllers\TeamController;
use App\Router;

/*
 * Every route declares its access level: 'public' | 'auth' (any member) | 'staff' | 'admin'.
 * State-changing actions are POST only (CSRF-verified centrally in the Router).
 */
$r = new Router();

// ---- Public site -----------------------------------------------------------
$r->get('/',                 [HomeController::class, 'index'],              'public');
$r->get('/news',             [ContentController::class, 'news'],            'public');
$r->get('/news/{id}',        [ContentController::class, 'newsShow'],        'public');
$r->get('/tutorials',        [ContentController::class, 'tutorials'],       'public');
$r->get('/tutorials/{id}',   [ContentController::class, 'tutorialsShow'],   'public');
$r->get('/links',            [LinkController::class, 'index'],              'public');
$r->get('/team',             [TeamController::class, 'index'],              'public');
$r->get('/files/image/{id}',    [FileController::class, 'image'],           'public');

$r->get('/login',   [AuthController::class, 'showLogin'], 'public');
$r->post('/login',  [AuthController::class, 'login'],     'public');
$r->post('/logout', [AuthController::class, 'logout'],    'auth');
$r->get('/registrieren',  [AuthController::class, 'showRegister'], 'public');
$r->post('/registrieren', [AuthController::class, 'register'],     'public');

// ---- Community (members only) ----------------------------------------------
$r->get('/mitglieder',          [MemberController::class, 'index'], 'auth');
$r->get('/mitglieder/{id}',     [MemberController::class, 'show'],  'auth');
$r->get('/spiele',              [GameController::class, 'index'],   'auth');
$r->get('/spiele/{id}',         [GameController::class, 'show'],    'auth');

$r->get('/bibliothek',               [LibraryController::class, 'index'],  'auth');
$r->post('/bibliothek',              [LibraryController::class, 'add'],    'auth');
$r->post('/bibliothek/{id}',         [LibraryController::class, 'update'], 'auth');
$r->post('/bibliothek/{id}/entfernen', [LibraryController::class, 'remove'], 'auth');

$r->get('/konto',                [MemberController::class, 'account'],        'auth');
$r->post('/konto/profil',        [MemberController::class, 'updateProfile'],  'auth');
$r->post('/konto/passwort',      [MemberController::class, 'changePassword'], 'auth');
$r->post('/konto/loeschen',      [MemberController::class, 'deleteAccount'],  'auth');

$r->get('/forum',                        [ForumController::class, 'index'],        'auth');
$r->get('/forum/board/{id}',             [ForumController::class, 'board'],        'auth');
$r->get('/forum/board/{id}/neu',         [ForumController::class, 'newThread'],    'auth');
$r->post('/forum/board/{id}',            [ForumController::class, 'createThread'], 'auth');
$r->get('/forum/thread/{id}',            [ForumController::class, 'thread'],       'auth');
$r->post('/forum/thread/{id}/antwort',   [ForumController::class, 'reply'],        'auth');
$r->post('/forum/thread/{id}/loeschen',  [ForumController::class, 'deleteThread'], 'auth');
$r->post('/forum/thread/{id}/sperren',   [ForumController::class, 'toggleLock'],   'admin');
$r->post('/forum/post/{id}/loeschen',    [ForumController::class, 'deletePost'],   'auth');

// ---- Admin area: admins and editors ----------------------------------------
$r->get('/admin',                     [Admin\DashboardController::class, 'index'],  'staff');
$r->get('/admin/posts',               [Admin\PostController::class, 'index'],       'staff');
$r->get('/admin/posts/new',           [Admin\PostController::class, 'create'],      'staff');
$r->post('/admin/posts',              [Admin\PostController::class, 'store'],       'staff');
$r->get('/admin/posts/{id}/edit',     [Admin\PostController::class, 'edit'],        'staff');
$r->post('/admin/posts/{id}',         [Admin\PostController::class, 'update'],      'staff');
$r->post('/admin/posts/{id}/delete',  [Admin\PostController::class, 'delete'],      'staff');

$r->get('/admin/account',            [Admin\AccountController::class, 'show'],           'staff');
$r->post('/admin/account/profile',   [Admin\AccountController::class, 'updateProfile'],  'staff');
$r->post('/admin/account/password',  [Admin\AccountController::class, 'changePassword'], 'staff');

// ---- Admin area: administrators only ---------------------------------------
$r->get('/admin/categories',               [Admin\CategoryController::class, 'index'],  'admin');
$r->post('/admin/categories',              [Admin\CategoryController::class, 'store'],  'admin');
$r->get('/admin/categories/{id}/edit',     [Admin\CategoryController::class, 'edit'],   'admin');
$r->post('/admin/categories/{id}',         [Admin\CategoryController::class, 'update'], 'admin');
$r->post('/admin/categories/{id}/delete',  [Admin\CategoryController::class, 'delete'], 'admin');

$r->get('/admin/links',               [Admin\LinkController::class, 'index'],  'admin');
$r->get('/admin/links/new',           [Admin\LinkController::class, 'create'], 'admin');
$r->post('/admin/links',              [Admin\LinkController::class, 'store'],  'admin');
$r->get('/admin/links/{id}/edit',     [Admin\LinkController::class, 'edit'],   'admin');
$r->post('/admin/links/{id}',         [Admin\LinkController::class, 'update'], 'admin');
$r->post('/admin/links/{id}/delete',  [Admin\LinkController::class, 'delete'], 'admin');

$r->get('/admin/users',               [Admin\UserController::class, 'index'],  'admin');
$r->get('/admin/users/new',           [Admin\UserController::class, 'create'], 'admin');
$r->post('/admin/users',              [Admin\UserController::class, 'store'],  'admin');
$r->get('/admin/users/{id}/edit',     [Admin\UserController::class, 'edit'],   'admin');
$r->post('/admin/users/{id}',         [Admin\UserController::class, 'update'], 'admin');
$r->post('/admin/users/{id}/delete',  [Admin\UserController::class, 'delete'], 'admin');

$r->get('/admin/boards',               [Admin\BoardController::class, 'index'],  'admin');
$r->post('/admin/boards',              [Admin\BoardController::class, 'store'],  'admin');
$r->post('/admin/boards/{id}/delete',  [Admin\BoardController::class, 'delete'], 'admin');

$r->get('/admin/platforms',               [Admin\PlatformController::class, 'index'],  'admin');
$r->post('/admin/platforms',              [Admin\PlatformController::class, 'store'],  'admin');
$r->post('/admin/platforms/{id}/delete',  [Admin\PlatformController::class, 'delete'], 'admin');

$r->get('/admin/audit', [Admin\AuditController::class, 'index'], 'admin');

return $r;
