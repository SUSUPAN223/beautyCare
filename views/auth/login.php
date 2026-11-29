<?php
use App\Controllers\AuthController;

guest_only();
$title = 'Login';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $attempts = login_rate_limit_state($email, true);
    if ((int)$attempts['count'] >= 10) {
        http_response_code(429);
        flash('error', 'Terlalu banyak percobaan login. Coba kembali dalam 15 menit.');
        redirect('/login');
    }

    $auth = new AuthController($pdo);
    if ($auth->attemptLogin($email, $password)) {
        login_rate_limit_state($email, false, true);
        flash('success', 'Login berhasil.');
        redirect(is_head_admin() ? '/head-admin/dashboard' : (is_admin() ? '/admin/dashboard' : '/user/dashboard'));
    }

    flash('error', 'Email atau password salah.');
    redirect('/login');
}

require BASE_PATH . '/views/layouts/header.php';
?>
<h1>Login</h1>
<form method="post" class="card form-grid">
    <?= csrf_input() ?>
    <label>Email
        <input type="email" name="email" required>
    </label>
    <label>Password
        <input type="password" name="password" required>
    </label>
    <p style="margin:0">
        <a href="<?= e(BASE_URL) ?>/forgot-password">Lupa Password?</a>
    </p>
    <button class="btn">Login</button>
</form>
<span style='display:block; text-align:center; margin-top:1rem;'>
    Belum punya akun? <a style="color:blue;" href="<?= e(BASE_URL) ?>/register">Daftar</a>
</span>
<?php require BASE_PATH . '/views/layouts/footer.php'; ?>