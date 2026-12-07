<?php
require_once BASE_PATH . '/app/helpers/functions.php';
require_head_admin();
$title = $title ?? 'Head Admin';
$currentUrl = $_GET['url'] ?? '/';
$headAdminActive = static function (string $path) use ($currentUrl): string {
    return $currentUrl === $path || str_starts_with($currentUrl, $path . '/') ? 'active' : '';
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> · Glowé</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/admin.css?v=admin-theme-20261206-1">
    <?php require BASE_PATH . '/views/layouts/partials/head_admin_styles.php'; ?>
</head>
<body>
<div class="admin-layout head-admin-layout">
    <aside class="admin-sidebar head-admin-sidebar">
        <h2>Skinny Care</h2>
        <p class="head-nav-label">MENU HEAD ADMIN</p>
        <a href="<?= e(BASE_URL) ?>/head-admin/dashboard" class="<?= $headAdminActive('/head-admin/dashboard') ?>"><i class="fa-solid fa-chart-pie"></i><span>Dashboard</span></a>
        <a href="<?= e(BASE_URL) ?>/head-admin/accounts" class="<?= $headAdminActive('/head-admin/accounts') ?>"><i class="fa-solid fa-user-gear"></i><span>Manajemen Admin</span></a>
        <a href="<?= e(BASE_URL) ?>/head-admin/brands" class="<?= $headAdminActive('/head-admin/brands') ?>"><i class="fa-solid fa-tag"></i><span>Brand</span></a>
        <a href="<?= e(BASE_URL) ?>/head-admin/categories" class="<?= $headAdminActive('/head-admin/categories') ?>"><i class="fa-solid fa-layer-group"></i><span>Kategori</span></a>
        <a href="<?= e(BASE_URL) ?>/head-admin/settings" class="<?= $headAdminActive('/head-admin/settings') ?>"><i class="fa-solid fa-sliders"></i><span>Pengaturan</span></a>
        <a href="<?= e(BASE_URL) ?>/head-admin/shipping" class="<?= $headAdminActive('/head-admin/shipping') ?>"><i class="fa-solid fa-truck-fast"></i><span>Tarif Ongkir</span></a>
        <a href="<?= e(BASE_URL) ?>/head-admin/logs" class="<?= $headAdminActive('/head-admin/logs') ?>"><i class="fa-solid fa-clipboard-list"></i><span>Log Admin</span></a>
        <p class="head-nav-label">MENU ADMIN</p>
        <a href="<?= e(BASE_URL) ?>/head-admin/products" class="<?= $headAdminActive('/head-admin/products') ?>"><i class="fa-solid fa-box-open"></i><span>Produk</span></a>
        <a href="<?= e(BASE_URL) ?>/head-admin/orders" class="<?= $headAdminActive('/head-admin/orders') ?>"><i class="fa-solid fa-bag-shopping"></i><span>Riwayat Pesanan</span></a>
        <a href="<?= e(BASE_URL) ?>/head-admin/payments" class="<?= $headAdminActive('/head-admin/payments') ?>"><i class="fa-solid fa-credit-card"></i><span>Riwayat Pembayaran</span></a>
        <a href="<?= e(BASE_URL) ?>/head-admin/messages" class="<?= $headAdminActive('/head-admin/messages') ?>"><i class="fa-solid fa-inbox"></i><span>Pesan</span></a>
        <a href="<?= e(BASE_URL) ?>/head-admin/reports" class="<?= $headAdminActive('/head-admin/reports') ?>"><i class="fa-solid fa-chart-line"></i><span>Riwayat Penjualan</span></a>
        <a href="<?= e(BASE_URL) ?>/head-admin/stock" class="<?= $headAdminActive('/head-admin/stock') ?>"><i class="fa-solid fa-boxes-stacked"></i><span>Mutasi Stok</span></a>
        <a href="<?= e(BASE_URL) ?>/head-admin/product-requests" class="<?= $headAdminActive('/head-admin/product-requests') ?>"><i class="fa-solid fa-clipboard-check"></i><span>Persetujuan Perubahan</span></a>
        <div class="head-admin-sidebar-bottom">
            <div class="head-admin-current-user"><span class="head-admin-avatar"><?= e(mb_strtoupper(mb_substr((string)(current_user()['name'] ?? 'H'),0,1))) ?></span><span><strong><?= e(current_user()['name'] ?? 'Head Admin') ?></strong><small>Head Admin</small></span></div>
            <form method="post" action="<?= e(BASE_URL) ?>/logout" class="head-admin-logout-form"><?= csrf_input() ?><button type="submit" class="head-admin-logout"><i class="fa-solid fa-arrow-right-from-bracket"></i><span>Keluar</span></button></form>
        </div>
    </aside>
    <main class="admin-content head-admin-content">
        <?php require BASE_PATH . '/views/layouts/partials/alerts.php'; ?>