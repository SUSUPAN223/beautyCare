<?php

define('BASE_PATH', dirname(__DIR__));

require_once __DIR__ . '/env.php';

env_load(BASE_PATH . '/.env');

define('APP_NAME', env('APP_NAME', 'Glowé'));
$requestBaseUrl = '';
if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_NAME'])) {
    $scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    $requestBaseUrl = rtrim($scriptDirectory, '/.');
    if ($requestBaseUrl === '.') $requestBaseUrl = '';
}
define('BASE_URL', rtrim((string) env('APP_URL', $requestBaseUrl), '/'));
define('UPLOAD_PRODUCT_DIR', BASE_PATH . '/public/uploads/products/');
define('UPLOAD_PAYMENT_DIR', BASE_PATH . '/public/uploads/payments/');
define('WHATSAPP_NUMBER', env('WHATSAPP_NUMBER', '6282233814405'));
define('SESSION_TIMEOUT', (int) env('SESSION_TIMEOUT', 7200));