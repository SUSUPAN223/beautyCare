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

$url = $_GET['url'] ?? parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
$scriptDirectory = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/.');
if ($scriptDirectory !== '' && $scriptDirectory !== '/' && str_starts_with($url, $scriptDirectory . '/')) {
    $url = substr($url, strlen($scriptDirectory));
} elseif ($scriptDirectory !== '' && $url === $scriptDirectory) {
    $url = '/';
}
$url = '/' . trim($url, '/');
if ($url === '') $url = '/';
$route = $routes[$url] ?? null;

if (!$route) {
    http_response_code(404);
    $title = '404 Not Found';
    require BASE_PATH . '/views/errors/404.php';
    exit;
}

authorize_route($route);

if (($route['action'] ?? '') === 'payment_verify') {
    http_response_code(404);
    exit('Not found.');
}

if (($route['action'] ?? '') === 'logout') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method not allowed.'); }
    verify_csrf();
    \App\Services\AuthService::logout();
    header('Location: ' . BASE_URL . '/login');
    exit;
}

if (($route['action'] ?? '') === 'admin_order_action') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method not allowed.'); }
    verify_csrf();
    $id = (int)($_POST['order_id'] ?? 0);
    $decision = $_POST['decision'] ?? '';
    $nextStatus = ['accept' => 'processed', 'reject' => 'cancelled'][$decision] ?? null;
    if ($id < 1 || $nextStatus === null) { http_response_code(400); exit('Keputusan pesanan tidak valid.'); }
    $stmt = $pdo->prepare("UPDATE orders SET order_status=? WHERE id=? AND order_status='new' AND (?='cancelled' OR payment_status='paid' OR payment_method='cod')");
    $stmt->execute([$nextStatus, $id, $nextStatus]);
    if ($stmt->rowCount() !== 1) {
        flash('error', 'Pesanan tidak dapat diterima sebelum pembayaran lunas, atau statusnya sudah berubah.');
    } else {
        admin_log($decision === 'accept' ? 'Menerima pesanan baru' : 'Menolak pesanan baru', ['order_id' => $id]);
        flash('success', $decision === 'accept' ? 'Pesanan diterima dan masuk proses.' : 'Pesanan ditolak.');
    }
    redirect(is_head_admin() ? '/head-admin/dashboard' : '/admin/dashboard');
}

if (($route['action'] ?? '') === 'order_confirm') {
    $controller = new \App\Controllers\OrderController($pdo);
    $controller->confirm();
    exit;
}

$view = BASE_PATH . '/views/' . $route['view'] . '.php';
if (!file_exists($view)) {
    http_response_code(500);
    echo 'View tidak ditemukan.';
    exit;
}

require $view;