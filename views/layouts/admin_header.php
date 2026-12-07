<?php
require_once BASE_PATH . '/app/helpers/functions.php';
require_admin();
if (str_starts_with($_GET['url'] ?? '', '/head-admin')) {
    require_head_admin();
}

$currentUrl = $_GET['url'] ?? '/';
// Head Admin must retain the Head Admin sidebar even when a shared Admin view
// is reached through a legacy /admin/* alias or a link that lost its prefix.
$isHeadWorkspace = is_head_admin();
$adminBase = $isHeadWorkspace ? '/head-admin' : '/admin';
$productCreatePath = $isHeadWorkspace ? '/head-admin/product-create' : '/admin/products/create';
$productEditPath = $isHeadWorkspace ? '/head-admin/product-edit' : '/admin/products/edit';
$productStockPath = $isHeadWorkspace ? '/head-admin/product-stock' : '/admin/products/stock';
$productGalleryPath = $isHeadWorkspace ? '/head-admin/product-gallery' : '/admin/products/gallery';
$orderDetailPath = $isHeadWorkspace ? '/head-admin/order-detail-admin' : '/admin/order-detail';
function isActive($path) {
    global $currentUrl, $isHeadWorkspace, $productCreatePath, $productEditPath, $productStockPath, $productGalleryPath, $orderDetailPath;
    $pathMap = [
        '/admin/dashboard' => ['/admin/dashboard'],
        '/admin/messages' => ['/admin/messages', '/head-admin/messages'],
        '/admin/products' => ['/admin/products', '/head-admin/products', '/head-admin/product-create', '/head-admin/product-edit', '/head-admin/product-stock', '/head-admin/product-gallery'],
        '/admin/orders' => ['/admin/orders', '/head-admin/orders', '/head-admin/order-detail-admin'],
        '/admin/payments' => ['/admin/payments', '/head-admin/payments'],
    ];
    $paths = $pathMap[$path] ?? [$path];
    if ($isHeadWorkspace && str_starts_with($path, '/admin/')) {
        $paths = array_merge($paths, [
            $path === '/admin/products' ? $productCreatePath : '',
            $path === '/admin/products' ? $productEditPath : '',
            $path === '/admin/products' ? $productStockPath : '',
            $path === '/admin/products' ? $productGalleryPath : '',
            $path === '/admin/orders' ? $orderDetailPath : '',
        ]);
    }
    foreach (array_filter($paths) as $activePath) {
        if ($currentUrl === $activePath || str_starts_with($currentUrl, $activePath . '/')) {
            return 'active';
        }
    }
    return '';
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
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/admin.css?v=admin-theme-20261206-1">
</head>
<body>
<div class="admin-layout">
    <aside class="admin-sidebar">
        <h2>Skinny Care</h2>
        <?php if (!$isHeadWorkspace): ?><a href="<?= e(BASE_URL) ?>/admin/dashboard" class="<?= isActive('/admin/dashboard') ?>">
            <i class="fa-solid fa-chart-pie"></i>
            <span>Dashboard</span>
        </a><?php endif; ?>
        <?php if ($isHeadWorkspace): ?>
        <p class="head-nav-label">MENU HEAD ADMIN</p>
        <a href="<?= e(BASE_URL) ?>/head-admin/dashboard" class="<?= $currentUrl === '/head-admin' || $currentUrl === '/head-admin/dashboard' ? 'active' : '' ?>"><i class="fa-solid fa-chart-pie"></i><span>Dashboard Head</span></a>
        <a href="<?= e(BASE_URL) ?>/head-admin/accounts" class="<?= $currentUrl === '/head-admin/accounts' ? 'active' : '' ?>"><i class="fa-solid fa-user-gear"></i><span>Manajemen Admin</span></a>
        <a href="<?= e(BASE_URL) ?>/head-admin/brands" class="<?= $currentUrl === '/head-admin/brands' ? 'active' : '' ?>"><i class="fa-solid fa-tag"></i><span>Brand</span></a>
        <a href="<?= e(BASE_URL) ?>/head-admin/categories" class="<?= $currentUrl === '/head-admin/categories' ? 'active' : '' ?>"><i class="fa-solid fa-layer-group"></i><span>Kategori</span></a>
        <a href="<?= e(BASE_URL) ?>/head-admin/settings" class="<?= $currentUrl === '/head-admin/settings' ? 'active' : '' ?>"><i class="fa-solid fa-sliders"></i><span>Pengaturan</span></a>
        <a href="<?= e(BASE_URL) ?>/head-admin/shipping" class="<?= $currentUrl === '/head-admin/shipping' ? 'active' : '' ?>"><i class="fa-solid fa-truck-fast"></i><span>Tarif Ongkir</span></a>
        <a href="<?= e(BASE_URL) ?>/head-admin/logs" class="<?= $currentUrl === '/head-admin/logs' ? 'active' : '' ?>"><i class="fa-solid fa-clipboard-list"></i><span>Log Admin</span></a>
        <p class="head-nav-label">MENU ADMIN</p>
        <?php endif; ?>
        <a href="<?= e(BASE_URL) ?>/<?= $adminBase ?>/messages" class="<?= isActive('/admin/messages') ?>"><i class="fa-solid fa-inbox"></i><span>Pesan</span></a>
        <a href="<?= e(BASE_URL) ?>/<?= $adminBase ?>/products" class="<?= isActive('/admin/products') ?>">
            <i class="fa-solid fa-box-open"></i>
            <span>Products</span>
        </a>
        <a href="<?= e(BASE_URL) ?>/<?= $adminBase ?>/orders" class="<?= isActive('/admin/orders') ?> <?= isActive('/admin/order-detail') ?>">
            <i class="fa-solid fa-shopping-bag"></i>
            <span>Riwayat Pembelian</span>
        </a>
        <a href="<?= e(BASE_URL) ?>/<?= $adminBase ?>/payments" class="<?= isActive('/admin/payments') ?>">
            <i class="fa-solid fa-credit-card"></i>
            <span>Riwayat Pembayaran</span>
        </a>
        <?php if (is_head_admin() && !$isHeadWorkspace): ?><a href="<?= e(BASE_URL) ?>/head-admin/dashboard"><i class="fa-solid fa-user-shield"></i><span>Area Head Admin</span></a><?php endif; ?>
        <form method="post" action="<?= e(BASE_URL) ?>/logout" class="logout-form"><?= csrf_input() ?><button class="logout-link" type="submit"><i class="fa-solid fa-sign-out-alt"></i><span>Logout</span></button></form>
    </aside>
    <section class="admin-content">
        <?php require BASE_PATH . '/views/layouts/partials/alerts.php'; ?>