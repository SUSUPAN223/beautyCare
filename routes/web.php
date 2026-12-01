<?php

$routes = [

    // Public routes: available without authentication
    '/' => ['view' => 'home/index'],
    '/catalog' => ['view' => 'product/catalog'],
    '/products' => ['view' => 'product/catalog'],
    '/blog' => ['view' => 'blog/index'],
    '/blogs' => ['view' => 'blog/index'],
    '/product' => ['view' => 'product/detail'],
    '/contact' => ['view' => 'help/contact'],
    '/login' => ['view' => 'auth/login'],
    '/register' => ['view' => 'auth/register'],
    '/forgot-password' => ['view' => 'auth/forgot-password'],
    '/reset-password' => ['view' => 'auth/reset_password'],

    // Customer routes: signed-in customer accounts only
    '/cart' => ['view' => 'cart/index'],
    '/checkout' => ['view' => 'checkout/index'],
    '/logout' => ['action' => 'logout'],
    '/user/messages' => ['view' => 'user/messages', 'access' => 'user'],
    '/user/dashboard' => ['view' => 'user/dashboard', 'access' => 'user'],
    '/user/addresses' => ['view' => 'user/addresses', 'access' => 'user'],
    '/user/address-edit' => ['view' => 'user/address_edit', 'access' => 'user'],
    '/user/orders' => ['view' => 'user/orders', 'access' => 'user'],
    '/user/order-detail' => ['view' => 'user/order_detail', 'access' => 'user'],
    '/user/invoice' => ['view' => 'user/invoice', 'access' => 'user'],
    '/user/invoice-pdf' => ['view' => 'user/invoice_pdf', 'access' => 'user'],
    '/order/confirm' => ['action' => 'order_confirm', 'access' => 'user'],

    // Admin routes: standard Admin and Head Admin
    '/admin/dashboard' => ['view' => 'admin/dashboard', 'access' => 'admin'],
    '/admin/products' => ['view' => 'admin/products/index', 'access' => 'admin'],
    '/admin/products/create' => ['view' => 'admin/products/create', 'access' => 'admin'],
    '/admin/products/edit' => ['view' => 'admin/products/edit', 'access' => 'admin'],
    '/admin/products/stock' => ['view' => 'admin/products/stock', 'access' => 'admin'],
    '/admin/products/gallery' => ['view' => 'admin/products/gallery', 'access' => 'admin'],
    '/admin/orders' => ['view' => 'admin/orders', 'access' => 'admin'],
    '/admin/order-detail' => ['view' => 'admin/order_detail', 'access' => 'admin'],
    '/admin/payments' => ['view' => 'admin/payments', 'access' => 'admin'],
    '/admin/shipping' => ['view' => 'admin/shipping', 'access' => 'admin'],
    '/admin/messages' => ['view' => 'admin/messages', 'access' => 'admin'],
    '/admin/order-action' => ['action' => 'admin_order_action', 'access' => 'admin'],
    '/admin/order-review' => ['view' => 'admin/order_review', 'access' => 'admin'],

    // Head Admin routes: Head Admin only
    '/head-admin' => ['view' => 'head_admin/dashboard', 'access' => 'head_admin'],
    '/head-admin/dashboard' => ['view' => 'head_admin/dashboard', 'access' => 'head_admin'],
    '/head-admin/accounts' => ['view' => 'head_admin/accounts', 'access' => 'head_admin'],
    '/head-admin/settings' => ['view' => 'head_admin/settings', 'access' => 'head_admin'],
    '/head-admin/logs' => ['view' => 'head_admin/logs', 'access' => 'head_admin'],
    '/head-admin/shipping' => ['view' => 'head_admin/shipping', 'access' => 'head_admin'],
    '/head-admin/reports' => ['view' => 'head_admin/reports', 'access' => 'head_admin'],
    '/head-admin/order-detail' => ['view' => 'head_admin/order_detail', 'access' => 'head_admin'],
    '/head-admin/stock' => ['view' => 'head_admin/stock', 'access' => 'head_admin'],
    '/head-admin/brands' => ['view' => 'head_admin/brands', 'access' => 'head_admin'],
    '/head-admin/categories' => ['view' => 'head_admin/categories', 'access' => 'head_admin'],
    '/head-admin/products' => ['view' => 'admin/products/index', 'access' => 'head_admin'],
    '/head-admin/orders' => ['view' => 'admin/orders', 'access' => 'head_admin'],
    '/head-admin/order-detail-admin' => ['view' => 'admin/order_detail', 'access' => 'head_admin'],
    '/head-admin/order-review' => ['view' => 'admin/order_review', 'access' => 'head_admin'],
    '/head-admin/payments' => ['view' => 'admin/payments', 'access' => 'head_admin'],
    '/head-admin/messages' => ['view' => 'admin/messages', 'access' => 'head_admin'],
    '/head-admin/product-create' => ['view' => 'admin/products/create', 'access' => 'head_admin'],
    '/head-admin/product-edit' => ['view' => 'admin/products/edit', 'access' => 'head_admin'],
    '/head-admin/product-stock' => ['view' => 'admin/products/stock', 'access' => 'head_admin'],
    '/head-admin/product-gallery' => ['view' => 'admin/products/gallery', 'access' => 'head_admin'],
    // Head Admin routes: Head Admin only
    '/head-admin' => ['view' => 'head_admin/dashboard', 'access' => 'head_admin'],
    '/head-admin/dashboard' => ['view' => 'head_admin/dashboard', 'access' => 'head_admin'],
    '/head-admin/accounts' => ['view' => 'head_admin/accounts', 'access' => 'head_admin'],
    '/head-admin/settings' => ['view' => 'head_admin/settings', 'access' => 'head_admin'],
    '/head-admin/logs' => ['view' => 'head_admin/logs', 'access' => 'head_admin'],
    '/head-admin/shipping' => ['view' => 'head_admin/shipping', 'access' => 'head_admin'],
    '/head-admin/reports' => ['view' => 'head_admin/reports', 'access' => 'head_admin'],
    '/head-admin/reports-export' => ['view' => 'head_admin/reports_export', 'access' => 'head_admin'], // Tambahkan baris ini

    // Head Admin-only legacy aliases retained for existing admin links.
    '/admin/brands' => ['view' => 'head_admin/brands', 'access' => 'head_admin'],
    '/admin/categories' => ['view' => 'head_admin/categories', 'access' => 'head_admin'],
];