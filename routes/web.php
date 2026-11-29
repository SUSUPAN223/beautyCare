<?php
$routes = [
    '/' => ['view' => 'home/index'],
    '/catalog' => ['view' => 'product/catalog'],
    '/products' => ['view' => 'product/catalog'],
    '/blog' => ['view' => 'blog/index'],
    '/product' => ['view' => 'product/detail'],
    '/cart' => ['view' => 'cart/index'],
    '/checkout' => ['view' => 'checkout/index'],
    '/login' => ['view' => 'auth/login'],
    '/register' => ['view' => 'auth/register'],
    '/forgot-password' => ['view' => 'auth/forgot-password'],
    '/reset-password' => ['view' => 'auth/reset_password'],
    '/logout' => ['action' => 'logout'],
    '/contact' => ['view' => 'help/contact'],
    '/user/messages' => ['view' => 'user/messages'],

    '/user/dashboard' => ['view' => 'user/dashboard'],
    '/user/addresses' => ['view' => 'user/addresses'],
    '/user/address-edit' => ['view' => 'user/address_edit'],
    '/user/orders' => ['view' => 'user/orders'],
    '/user/order-detail' => ['view' => 'user/order_detail'],
    '/user/invoice' => ['view' => 'user/invoice'],
    '/user/invoice-pdf' => ['view' => 'user/invoice_pdf'],
    '/order/confirm' => ['action' => 'order_confirm'],

    '/admin/dashboard' => ['view' => 'admin/dashboard'],
    '/admin/products' => ['view' => 'admin/products/index'],
    '/admin/products/create' => ['view' => 'admin/products/create'],
    '/admin/products/edit' => ['view' => 'admin/products/edit'],
    '/admin/products/stock' => ['view' => 'admin/products/stock'],
    '/admin/products/gallery' => ['view' => 'admin/products/gallery'],
    '/admin/brands' => ['view' => 'admin/brands'],
    '/admin/categories' => ['view' => 'admin/categories'],
    '/admin/orders' => ['view' => 'admin/orders'],
    '/admin/order-detail' => ['view' => 'admin/order_detail'],
    '/admin/payments' => ['view' => 'admin/payments'],
    '/admin/shipping' => ['view' => 'admin/shipping'],
    '/admin/messages' => ['view' => 'admin/messages'],
    '/head-admin' => ['view' => 'head_admin/dashboard'],
    '/head-admin/dashboard' => ['view' => 'head_admin/dashboard'],
    '/head-admin/accounts' => ['view' => 'head_admin/accounts'],
    '/head-admin/settings' => ['view' => 'head_admin/settings'],
    '/head-admin/logs' => ['view' => 'head_admin/logs'],
    '/head-admin/shipping' => ['view' => 'head_admin/shipping'],
    '/head-admin/reports' => ['view' => 'head_admin/reports'],
    '/head-admin/order-detail' => ['view' => 'head_admin/order_detail'],
    '/head-admin/stock' => ['view' => 'head_admin/stock'],
];

foreach (array_keys($routes) as $path) {
    if (str_starts_with($path, '/head-admin') || str_starts_with($routes[$path]['view'] ?? '', 'head_admin/')) $routes[$path]['access'] = 'head_admin';
    elseif (str_starts_with($path, '/admin')) $routes[$path]['access'] = 'admin';
    elseif (str_starts_with($path, '/user') || $path === '/order/confirm') $routes[$path]['access'] = 'user';
}