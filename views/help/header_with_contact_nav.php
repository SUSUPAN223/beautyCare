<?php require_once BASE_PATH . '/app/helpers/functions.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? APP_NAME) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/style.css?v=1.2">
</head>
<body>
<header class="site-header">
    <div class="container topbar clean-navbar">
        <a class="brand" href="<?= e(BASE_URL) ?>/">Beauty Care</a>

        <nav class="nav-center">
            <a href="<?= e(BASE_URL) ?>/">Home</a>
            <a href="<?= e(BASE_URL) ?>/#catalog" class="nav-link">Catalog</a>
            <a href="<?= e(BASE_URL) ?>/contact">Contact Me</a>
            <a href="<?= e(BASE_URL) ?>/cart">Cart (<?= cart_count() ?>)</a>
        </nav>

        <div class="nav-icons">
            <?php if (is_logged_in()): ?>
                <form method="post" action="<?= e(BASE_URL) ?>/logout"><?= csrf_input() ?><button type="submit" title="Logout"><i class="fa-solid fa-right-from-bracket"></i></button></form>
                <a href="<?= e(BASE_URL) ?>/user/dashboard" title="Account"><i class="fa-regular fa-user"></i></a>
                <?php if (is_admin()): ?>
                    <a href="<?= e(BASE_URL) ?>/admin/dashboard">Admin</a>
                <?php endif; ?>
            <?php else: ?>
                <a href="<?= e(BASE_URL) ?>/register" title="Register"><i class="fa-solid fa-user-plus"></i></a>
                <a href="<?= e(BASE_URL) ?>/login" title="Account"><i class="fa-regular fa-user"></i></a>
            <?php endif; ?>
            <a href="<?= e(BASE_URL) ?>/cart" title="Keranjang"><i class="fa-solid fa-bag-shopping"></i></a>
        </div>
    </div>
</header>

<main class="container page-space">
    <?php if ($msg = flash('success')): ?>
        <div class="alert success"><?= e($msg) ?></div>
    <?php endif; ?>
    <?php if ($msg = flash('error')): ?>
        <div class="alert error"><?= e($msg) ?></div>
    <?php endif; ?>
