<?php require_once BASE_PATH . '/app/helpers/functions.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? APP_NAME) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=Playfair+Display:wght@600;700;700;800&display=swap" rel="stylesheet">
    <?php if (!str_starts_with($_GET['url'] ?? '', '/head-admin')): ?><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/style.css?v=1.2">
</head>
<body>
<?php require BASE_PATH . '/views/layouts/partials/alerts.php'; ?>
<header class="site-header">
    <div class="container topbar clean-navbar">
        <a class="brand" href="<?= e(BASE_URL) ?>/">Beauty Care</a>

        <nav class="nav-center">
            <a href="<?= e(BASE_URL) ?>/">Home</a>
            <a href="<?= e(BASE_URL) ?>/products" class="nav-link">product</a>
            <a href="<?= e(BASE_URL) ?>/blog" class="nav-link">Blog</a>
            <a href="<?= e(BASE_URL) ?>/contact" class="nav-link">Help</a>
        </nav>

        <div class="nav-icons">
            <?php if (is_logged_in()): ?>
                <form method="post" action="<?= e(BASE_URL) ?>/logout" class="logout-form"><?= csrf_input() ?><button type="submit" title="Logout"><i class="fa-solid fa-right-from-bracket"></i></button></form>
                <a href="<?= e(BASE_URL) ?>/user/dashboard" title="Account"><i class="fa-regular fa-user"></i></a>
                <a href="<?= e(BASE_URL) ?>/user/messages" title="Pesan bantuan">Pesan</a>
                <?php if (is_admin()): ?>
                    <a href="<?= e(BASE_URL) ?>/<?= is_head_admin() ? 'head-admin/dashboard' : 'admin/dashboard' ?>">Admin</a>
                <?php endif; ?>
            <?php else: ?>
                <a href="<?= e(BASE_URL) ?>/register"><i class="fa-solid fa-user-plus"></i></a>
                <a href="<?= e(BASE_URL) ?>/login" title="Account" ><i class="fa-regular fa-user"></i></a>
            <?php endif; ?>
            <a href="<?= e(BASE_URL) ?>/cart" title="Keranjang"><i class="fa-solid fa-bag-shopping"></i> (<?= cart_count() ?>)</a>
        </div>
    </div>
</header>

<main class="container page-space">
 