<?php
use App\Controllers\AuthController;

guest_only();
$loginAudience = ($loginAudience ?? 'user') === 'admin' ? 'admin' : 'user';
$allowedRoles = $loginAudience === 'admin' ? ['admin', 'head_admin'] : ['user'];
$title = $loginAudience === 'admin' ? 'Akses Internal' : 'Login';
$email = '';
$loginError = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim((string)($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $attempts = login_rate_limit_state($email);
    if ((int)$attempts['count'] >= 10) {
        http_response_code(429);
        $loginError = 'Terlalu banyak percobaan login. Coba kembali dalam 15 menit.';
    } else {
        $auth = new AuthController($pdo);
        if ($auth->attemptLogin($email, $password, $allowedRoles)) {
            login_rate_limit_state($email, false, true);
            flash('success', 'Login berhasil.');
            redirect(is_head_admin() ? '/head-admin/dashboard' : (is_admin() ? '/admin/dashboard' : '/user/dashboard'));
        }
        login_rate_limit_state($email, true);
        $loginError = 'Email atau password salah.';
    }
}

require BASE_PATH . '/views/layouts/header.php';
?>
<section class="<?= $loginAudience === 'admin' ? 'internal-login' : 'customer-login' ?>">
<?php if ($loginAudience === 'admin'): ?>
    <h1>Masuk ke akun</h1>
<?php else: ?>
    <h1>Login</h1>
<?php endif; ?>
<form method="post" class="card form-grid">
    <?= csrf_input() ?>
    <label>Email
        <input type="email" name="email" value="<?= e($email) ?>" autocomplete="email" required>
    </label>
    <label>Password
        <span class="login-password"><input type="password" name="password" autocomplete="current-password" required><button type="button" class="login-password-toggle" aria-label="Tampilkan password" aria-pressed="false"><i class="fa-regular fa-eye" aria-hidden="true"></i></button></span>
        <?php if ($loginError): ?><small class="login-field-error" role="alert"><?= e($loginError) ?></small><?php endif; ?>
    </label>
    <?php if ($loginAudience === 'user'): ?>
        <p class="login-forgot-password">
            <a href="<?= e(BASE_URL) ?>/forgot-password">Lupa password?</a>
        </p>
    <?php endif; ?>
    <button class="btn">Login</button>
</form>
<style>
.login-field-error{display:block;color:#c62828;font-size:.75rem;line-height:1.35;margin-top:.25rem}
.login-forgot-password{margin:0;text-align:right;font-size:.9rem}
.login-forgot-password a{color:#0f766e;text-decoration:underline;text-underline-offset:3px;font-weight:600}
.login-forgot-password a:hover{color:#115e59}
.login-password{display:flex;position:relative;align-items:center}
.login-password input{width:100%;padding-right:3rem}
.login-password-toggle{position:absolute;right:.5rem;border:0;background:transparent;color:#64748b;padding:.4rem;cursor:pointer}
.internal-login{max-width:520px;margin:2rem auto;padding:1.5rem;border-top:4px solid #0f766e;background:linear-gradient(180deg,#f0fdfa 0,transparent 150px)}
.internal-login-label{margin:0 0 .35rem;color:#0f766e;font-size:.72rem;font-weight:700;letter-spacing:.16em}
.internal-login h1{margin-top:0}
</style>
<script>
document.querySelector('.login-password-toggle')?.addEventListener('click', event => {
    const button = event.currentTarget;
    const input = button.parentElement.querySelector('input');
    const visible = input.type === 'password';
    input.type = visible ? 'text' : 'password';
    button.setAttribute('aria-pressed', visible ? 'true' : 'false');
    button.setAttribute('aria-label', visible ? 'Sembunyikan password' : 'Tampilkan password');
    button.innerHTML = `<i class="fa-regular ${visible ? 'fa-eye-slash' : 'fa-eye'}" aria-hidden="true"></i>`;
});
</script>
 </section>
<?php if ($loginAudience === 'user'): ?>
    <span style='display:block; text-align:center; margin-top:1rem;'>
    Belum punya akun? <a style="color:blue;" href="<?= e(BASE_URL) ?>/register">Daftar</a>
</span>
    <p style="text-align:center;margin-top:.75rem"><a href="<?= e(BASE_URL) ?>/admin/login">Login Admin</a></p>
<?php endif; ?>
<?php require BASE_PATH . '/views/layouts/footer.php'; ?>