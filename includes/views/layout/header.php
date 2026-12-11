<?php
/**
 * layout/header.php - the top of every page: <head>, the navbar and the flash
 * messages. View::render() includes it before the page template and gives it:
 *   $pageTitle   - the title in the browser tab
 *   $adminArea   - true for the librarian/admin panel (adds the side menu)
 *   $navCounts   - the badges of the panel menu
 *   $currentUser - the logged-in user, or null
 */
$navUser = $currentUser;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="<?= e(APP_FULL_NAME) ?>: search the catalogue, borrow and reserve books, and follow your return dates.">
    <title><?= e($pageTitle ?? APP_NAME) ?> | <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= asset('img/favicon.svg') ?>">
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap/css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/main.css') ?>">
</head>
<body class="<?= $adminArea ? 'admin-area' : 'public-area' ?>" data-base="<?= e(base_url()) ?>">
<a class="sr-only sr-only-focusable skip-link" href="#content">Skip to content</a>

<nav class="navbar navbar-expand-lg navbar-dark navbar-library sticky-top">
    <div class="container<?= $adminArea ? '-fluid px-lg-4' : '' ?>">
        <a class="navbar-brand d-flex align-items-center" href="<?= url('index.php') ?>">
            <img src="<?= asset('img/logo.svg') ?>" alt="" width="32" height="32" class="mr-2">
            <span><?= e(APP_NAME) ?></span>
        </a>
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="Open the menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav mr-auto">
                <li class="nav-item"><a class="nav-link<?= nav_active('index.php') ?>" href="<?= url('index.php') ?>">Home</a></li>
                <li class="nav-item"><a class="nav-link<?= nav_active('list.php', 'details.php', 'borrow.php') ?>" href="<?= url('list.php') ?>">Catalogue</a></li>
                <li class="nav-item"><a class="nav-link<?= nav_active('about.php') ?>" href="<?= url('about.php') ?>">About</a></li>
                <li class="nav-item"><a class="nav-link<?= nav_active('contact.php') ?>" href="<?= url('contact.php') ?>">Contact</a></li>
            </ul>
            <ul class="navbar-nav align-items-lg-center">
                <?php if ($navUser): ?>
                    <?php if (in_array($navUser['role'], ['librarian', 'admin'], true)): ?>
                        <li class="nav-item"><a class="nav-link<?= $adminArea ? ' active' : '' ?>" href="<?= url('admin/index.php') ?>">Library panel</a></li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link<?= nav_active('my.php', 'confirmation.php') ?>" href="<?= url('my.php') ?>">My loans</a></li>
                    <?php endif; ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userMenu" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <span class="avatar-circle mr-1"><?= e(mb_strtoupper(mb_substr($navUser['name'], 0, 1))) ?></span>
                            <?= e($navUser['name']) ?>
                        </a>
                        <div class="dropdown-menu dropdown-menu-right" aria-labelledby="userMenu">
                            <span class="dropdown-item-text small text-muted">Signed in as <?= e(ucfirst($navUser['role'])) ?></span>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item" href="<?= url('my.php') ?>">My account</a>
                            <a class="dropdown-item" href="<?= url('my.php?tab=profile') ?>">Profile &amp; password</a>
                            <div class="dropdown-divider"></div>
                            <form action="<?= url('logout.php') ?>" method="post" class="px-0">
                                <?= Csrf::field() ?>
                                <button type="submit" class="dropdown-item text-danger">Log out</button>
                            </form>
                        </div>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link<?= nav_active('login.php') ?>" href="<?= url('login.php') ?>">Log in</a></li>
                    <li class="nav-item ml-lg-2"><a class="btn btn-accent btn-sm px-3" href="<?= url('register.php') ?>">Create account</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<?php if ($adminArea): ?>
<div class="container-fluid px-lg-4">
    <div class="row">
        <aside class="col-lg-2 col-md-3 admin-sidebar py-4">
            <?php View::partial('admin_nav', ['navCounts' => $navCounts]); ?>
        </aside>
        <main id="content" class="col-lg-10 col-md-9 py-4">
<?php else: ?>
<main id="content" class="py-4">
    <div class="container">
<?php endif; ?>

<?php foreach (Flash::pull() as $flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show<?= $flash['type'] === 'success' ? ' js-autohide' : '' ?>" role="alert">
        <?= e($flash['message']) ?>
        <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
    </div>
<?php endforeach; ?>
