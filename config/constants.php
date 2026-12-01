<?php

define('BASE_PATH', dirname(__DIR__));

require_once __DIR__ . '/env.php';

env_load(BASE_PATH . '/.env');

define('APP_NAME', env('APP_NAME', 'Glowé'));
$requestBaseUrl = '';
if (isset($_SERVER['SCRIPT_NAME'])) {
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
    $scriptDirectory = str_replace('\\', '/', dirname($scriptName));
    $requestBaseUrl = rtrim($scriptDirectory, '/.');
    if ($requestBaseUrl === '.') $requestBaseUrl = '';

    // With PHP's built-in router SCRIPT_NAME may be the route path rather than
    // /index.php. Only use the script directory when this is the front controller.
    if (basename($scriptName) !== 'index.php') {
        $requestBaseUrl = '';
    }
}
define('BASE_URL', rtrim((string) env('APP_URL', $requestBaseUrl), '/'));
define('UPLOAD_PRODUCT_DIR', BASE_PATH . '/public/uploads/products/');
define('UPLOAD_PAYMENT_DIR', BASE_PATH . '/public/uploads/payments/');
define('WHATSAPP_NUMBER', env('WHATSAPP_NUMBER', '6282233814405'));
define('SESSION_TIMEOUT', (int) env('SESSION_TIMEOUT', 7200));