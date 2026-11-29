<?php
require_once __DIR__ . '/../config/app.php';
ini_set('display_errors', env('APP_ENV', 'production') === 'local' ? '1' : '0');
ini_set('log_errors', '1');
$errorLog = env('APP_ERROR_LOG', BASE_PATH . '/storage/logs/php-error.log');
if (!is_dir(dirname($errorLog))) @mkdir(dirname($errorLog), 0700, true);
ini_set('error_log', $errorLog);
require_once __DIR__ . '/../app/helpers/functions.php';
require_once __DIR__ . '/../routes/web.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

$url = $_GET['url'] ?? '/';
$route = $routes[$url] ?? null;

if (!$route) {
    http_response_code(404);
    $title = '404 Not Found';
    require BASE_PATH . '/views/errors/404.php';
    exit;
}

authorize_route($route);

if (($route['action'] ?? '') === 'logout') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method not allowed.'); }
    verify_csrf();
    \App\Services\AuthService::logout();
    header('Location: ' . BASE_URL . '/login');
    exit;
}

if (($route['action'] ?? '') === 'order_confirm') {
    $controller = new \App\Controllers\OrderController($pdo);
    $controller->confirm();
    exit;
}

if (($route['action'] ?? '') === 'payment_verify') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method not allowed.'); }
    verify_csrf();
    $controller = new \App\Controllers\PaymentController();
    $action = $_POST['action'] ?? '';
    if (!in_array($action, ['verify', 'reject'], true)) { http_response_code(400); exit('Aksi tidak valid.'); }
    $controller->$action($pdo, (int)($_POST['payment_id'] ?? 0), (int)current_user_id(), trim($_POST['admin_notes'] ?? ''));
    admin_log($action === 'verify' ? 'Verifikasi pembayaran' : 'Menolak pembayaran', ['payment_id'=>(int)($_POST['payment_id'] ?? 0)]);
    exit;
}

$view = BASE_PATH . '/views/' . $route['view'] . '.php';

if (!file_exists($view)) {
    http_response_code(500);
    echo 'View tidak ditemukan.';
    exit;
}

require $view;