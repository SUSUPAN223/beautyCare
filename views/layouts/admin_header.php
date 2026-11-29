<?php
require_once BASE_PATH . '/app/helpers/functions.php';
require_admin();
if (str_starts_with($_GET['url'] ?? '', '/head-admin')) {
    require_head_admin();
}

$currentUrl = $_GET['url'] ?? '/';
function isActive($path) {
    global $currentUrl;
    if ($path === '/admin/dashboard') {
        return ($currentUrl === '/admin/dashboard') ? 'active' : '';
    }
    return (strpos($currentUrl, $path) === 0) ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'Admin Panel') ?></title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/admin.css">
</head>
<body>
<div class="admin-layout">
    <aside class="admin-sidebar">
        <h2>Beauty Care</h2>
        <a href="<?= e(BASE_URL) ?>/admin/dashboard" class="<?= isActive('/admin/dashboard') ?>">
            <i class="fa-solid fa-chart-pie"></i>
            <span>Dashboard</span>
        </a>
        <a href="<?= e(BASE_URL) ?>/admin/messages" class="<?= isActive('/admin/messages') ?>"><i class="fa-solid fa-inbox"></i><span>Pesan</span></a>
        <a href="<?= e(BASE_URL) ?>/admin/products" class="<?= isActive('/admin/products') ?>">
            <i class="fa-solid fa-box-open"></i>
            <span>Products</span>
        </a>
        <a href="<?= e(BASE_URL) ?>/admin/brands" class="<?= isActive('/admin/brands') ?>">
            <i class="fa-solid fa-tag"></i>
            <span>Brands</span>
        </a>
        <a href="<?= e(BASE_URL) ?>/admin/categories" class="<?= isActive('/admin/categories') ?>">
            <i class="fa-solid fa-layer-group"></i>
            <span>Categories</span>
        </a>
        <a href="<?= e(BASE_URL) ?>/admin/orders" class="<?= isActive('/admin/orders') ?> <?= isActive('/admin/order-detail') ?>">
            <i class="fa-solid fa-shopping-bag"></i>
            <span>Orders</span>
        </a>
        <a href="<?= e(BASE_URL) ?>/admin/payments" class="<?= isActive('/admin/payments') ?>">
            <i class="fa-solid fa-credit-card"></i>
            <span>Payments</span>
        </a>
        <?php if (is_head_admin()): ?><a href="<?= e(BASE_URL) ?>/head-admin/shipping"><i class="fa-solid fa-truck-fast"></i><span>Shipping</span></a><?php endif; ?>
        <form method="post" action="<?= e(BASE_URL) ?>/logout" class="logout-form"><?= csrf_input() ?><button class="logout-link" type="submit"><i class="fa-solid fa-sign-out-alt"></i><span>Logout</span></button></form>
    </aside>
    <section class="admin-content">
        <?php require BASE_PATH . '/views/layouts/partials/alerts.php'; ?>