<?php
require_once BASE_PATH . '/app/helpers/security.php';
require_once BASE_PATH . '/app/helpers/formatter.php';
require_once BASE_PATH . '/app/helpers/middleware.php';

function redirect(string $path): void
{
    if ($path === '' || $path[0] !== '/' || str_starts_with($path, '//') || str_contains($path, "\r") || str_contains($path, "\n")) {
        $path = '/';
    }
    header('Location: ' . BASE_URL . $path);
    exit;
}

function is_logged_in(): bool
{
    return !empty($_SESSION['user']) && (int)($_SESSION['user']['is_active'] ?? 1) === 1;
}

function is_admin(): bool
{
    return is_logged_in() && in_array(($_SESSION['user']['role'] ?? ''), ['head_admin', 'admin'], true);
}

function is_head_admin(): bool
{
    return is_logged_in() && (($_SESSION['user']['role'] ?? '') === 'head_admin');
}

function require_login(): void
{
    if (!is_logged_in()) {
        redirect('/login');
    }
}

function require_user(): void
{
    require_login();
    if (is_admin()) {
        http_response_code(403);
        exit('Akses khusus pelanggan.');
    }
    global $pdo;
    if ($pdo instanceof PDO) {
        $stmt = $pdo->prepare('SELECT role,is_active FROM users WHERE id=? LIMIT 1');
        $stmt->execute([current_user_id()]);
        $account = $stmt->fetch();
        if (!$account || $account['role'] !== 'user' || (int)$account['is_active'] !== 1) {
            $_SESSION = [];
            session_regenerate_id(true);
            http_response_code(403);
            exit('Akun tidak diizinkan mengakses area pelanggan.');
        }
    }
}

function require_admin(): void
{
    if (!is_admin()) {
        redirect('/login');
    }
}

function require_head_admin(): void
{
    if (!is_head_admin()) {
        http_response_code(403);
        exit('Akses khusus Head Admin.');
    }
}

function authorize_route(array $route): void
{
    $access = $route['access'] ?? null;
    if ($access === null) return;
    global $pdo;
    $userId = current_user_id();
    if ($userId && $pdo instanceof PDO) {
        $stmt = $pdo->prepare('SELECT role,is_active FROM users WHERE id=? LIMIT 1');
        $stmt->execute([$userId]);
        $account = $stmt->fetch();
        if (!$account || (int)$account['is_active'] !== 1) {
            $_SESSION = [];
            session_regenerate_id(true);
            http_response_code(403);
            exit('Akun tidak aktif atau tidak ditemukan.');
        }
        $_SESSION['user']['role'] = $account['role'];
        $_SESSION['user']['is_active'] = (int)$account['is_active'];
    }
    if ($access === 'head_admin') { require_head_admin(); return; }
    if ($access === 'admin') {
        require_admin();
        if (!is_head_admin() && ($_SESSION['user']['role'] ?? '') !== 'admin') {
            http_response_code(403);
            exit('Akses admin tidak diizinkan.');
        }
        return;
    }
    if ($access === 'user') { require_user(); return; }
    http_response_code(403);
    exit('Akses tidak diizinkan.');
}

function login_rate_limit_state(string $email, bool $recordFailure = false, bool $clear = false): array
{
    $storage = BASE_PATH . '/storage/security';
    if (!is_dir($storage) && !mkdir($storage, 0700, true) && !is_dir($storage)) {
        throw new RuntimeException('Rate limiter storage unavailable.');
    }
    $fingerprint = 'ip|' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $path = $storage . '/' . hash('sha256', $fingerprint) . '.json';
    $handle = fopen($path, 'c+');
    if ($handle === false) throw new RuntimeException('Rate limiter storage unavailable.');
    try {
        if (!flock($handle, LOCK_EX)) throw new RuntimeException('Rate limiter unavailable.');
        $state = json_decode(stream_get_contents($handle) ?: '', true);
        if (!is_array($state) || time() - (int)($state['start'] ?? 0) >= 900) $state = ['start'=>time(),'count'=>0];
        if ($clear) $state = ['start'=>time(),'count'=>0];
        elseif ($recordFailure) $state['count'] = (int)$state['count'] + 1;
        ftruncate($handle, 0);
        rewind($handle);
        fwrite($handle, json_encode($state));
        fflush($handle);
        flock($handle, LOCK_UN);
        return $state;
    } finally {
        fclose($handle);
    }
}

function pagination_links(int $page, int $pages, string $path, array $query = [], string $pageKey = 'page'): void
{
    $pageKey = preg_match('/^[a-z][a-z0-9_]*$/i', $pageKey) ? $pageKey : 'page';
    $pages = max(1, $pages);
    $page = max(1, min($page, $pages));
    if ($pages <= 1) return;
    $query[$pageKey] = 1;
    $base = BASE_URL . $path;
    $separator = str_contains($base, '?') ? '&' : '?';
    $build = static function (int $number) use ($base, $separator, $query, $pageKey): string {
        $params = $query;
        $params[$pageKey] = $number;
        return $base . $separator . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    };
    $start = max(1, $page - 2);
    $end = min($pages, $page + 2);
    echo '<nav class="pagination" aria-label="Pagination">';
    if ($page > 1) echo '<a class="page-link" rel="prev" href="' . e($build($page - 1)) . '">‹</a>';
    if ($start > 1) echo '<a class="page-link" href="' . e($build(1)) . '">1</a>';
    for ($i = $start; $i <= $end; $i++) {
        echo '<a class="page-link' . ($i === $page ? ' active' : '') . '" href="' . e($build($i)) . '"' . ($i === $page ? ' aria-current="page"' : '') . '>' . $i . '</a>';
    }
    if ($end < $pages) echo '<a class="page-link" href="' . e($build($pages)) . '">' . $pages . '</a>';
    if ($page < $pages) echo '<a class="page-link" rel="next" href="' . e($build($page + 1)) . '">›</a>';
    echo '</nav>';
}

function current_user_id(): ?int
{
    return $_SESSION['user']['id'] ?? null;
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function flash(string $key, ?string $value = null)
{
    if ($value !== null) {
        $_SESSION['flash'][$key] = $value;
        return null;
    }

    $message = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $message;
}

function slugify(string $text): string
{
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $converted = @iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    if ($converted !== false) {
        $text = $converted;
    }
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    return strtolower($text ?: 'item');
}

function cart_count(): int
{
    global $pdo;
    return \App\Services\CartService::count($pdo ?? null, current_user_id());
}

function cart_subtotal(): float
{
    global $pdo;
    return \App\Services\CartService::subtotal($pdo ?? null, current_user_id());
}

function whatsapp_order_url(string $orderCode, float $total): string
{
    $message = rawurlencode("Halo admin Glowé, saya ingin konfirmasi order $orderCode dengan total " . rupiah($total));
    return 'https://wa.me/' . WHATSAPP_NUMBER . '?text=' . $message;
}

function delete_file_if_exists(string $path): void
{
    if ($path && file_exists($path) && is_file($path)) {
        @unlink($path);
    }
}

function order_status_badge(string $status): string
{
    $map = [
        'new' => 'badge badge-gray',
        'processed' => 'badge badge-blue',
        'shipped' => 'badge badge-purple',
        'completed' => 'badge badge-green',
        'cancelled' => 'badge badge-red',
        'pending' => 'badge badge-yellow',
        'waiting_verification' => 'badge badge-yellow',
        'paid' => 'badge badge-green',
        'rejected' => 'badge badge-red',
        'verified' => 'badge badge-green',
        'inactive' => 'badge badge-red',
        'active' => 'badge badge-green',
    ];

    $class = $map[$status] ?? 'badge badge-gray';
    return '<span class="' . $class . '">' . e(ucwords(str_replace('_', ' ', $status))) . '</span>';
}

function admin_log(string $activity, array $context = []): void
{
    global $pdo;

    if (!is_admin() || !current_user_id() || !($pdo instanceof PDO)) {
        return;
    }

    $stmt = $pdo->prepare('INSERT INTO admin_logs(admin_id, activity, context) VALUES(?,?,?)');
    $stmt->execute([
        current_user_id(),
        $activity,
        !empty($context) ? json_encode($context, JSON_UNESCAPED_UNICODE) : null
    ]);
}