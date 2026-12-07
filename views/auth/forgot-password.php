<?php
guest_only();
$title = 'Lupa Password';
$step = (string)($_SESSION['password_recovery']['step'] ?? 'email');
$error = null;
$success = null;
$emailValue = (string)($_SESSION['password_recovery']['email'] ?? '');
$digitsOnly = static fn(string $value): string => preg_replace('/\D+/', '', $value);

$sendRecoveryOtp = static function (string $phone, string $code): bool {
    $method = strtolower((string)env('WA_METHOD', 'webhook'));
    $payload = ['target' => $phone, 'message' => "Kode OTP pemulihan akun Glowé Anda: {$code}. Kode berlaku 60 detik. Jangan bagikan kode ini kepada siapa pun."];
    if ($method === 'fonnte') {
        $token = (string)env('FONNTE_TOKEN', '');
        if ($token === '') return false;
        $url = 'https://api.fonnte.com/send';
        $headers = ['Authorization: ' . $token, 'Content-Type: application/x-www-form-urlencoded'];
        $body = http_build_query($payload);
    } else {
        $url = (string)env('WEBHOOK_URL', '');
        $secret = (string)env('WEBHOOK_SECRET', '');
        if ($url === '' || $secret === '') return false;
        $headers = ['Content-Type: application/json', 'x-api-key: ' . $secret];
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
    if (!function_exists('curl_init')) return false;
    $curl = curl_init($url);
    curl_setopt_array($curl, [CURLOPT_POST => true, CURLOPT_HTTPHEADER => $headers, CURLOPT_POSTFIELDS => $body, CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 12]);
    $response = curl_exec($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $curlError = curl_errno($curl);
    curl_close($curl);
    if ($curlError !== 0 || $status !== 200) return false;
    if ($method === 'fonnte') {
        $decoded = json_decode((string)$response, true);
        return is_array($decoded) && !empty($decoded['status']);
    }
    return true;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? 'request');

    if ($action === 'request') {
        $emailValue = strtolower(trim((string)($_POST['email'] ?? '')));
        if (!filter_var($emailValue, FILTER_VALIDATE_EMAIL) || strlen($emailValue) > 100) {
            $error = 'Masukkan alamat email yang valid.';
        } else {
            $stmt = $pdo->prepare('SELECT id,email,phone FROM users WHERE email=? AND is_active=1 LIMIT 1');
            $stmt->execute([$emailValue]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$user || trim((string)($user['phone'] ?? '')) === '') {
                $error = 'Email tidak ditemukan atau akun tidak memiliki nomor telepon.';
            } else {
                $code = (string)random_int(100000, 999999);
                try {
                    if (!$sendRecoveryOtp((string)$user['phone'], $code)) {
                        $error = 'OTP gagal dikirim. Periksa konfigurasi WhatsApp lalu coba lagi.';
                    } else {
                        session_regenerate_id(true);
                        $_SESSION['password_recovery'] = [
                            'step' => 'otp',
                            'user_id' => (int)$user['id'],
                            'email' => (string)$user['email'],
                            'phone' => (string)$user['phone'],
                            'code_hash' => hash_hmac('sha256', $code, (string)env('APP_KEY', session_id())),
                            'expires_at' => time() + 60,
                            'attempts' => 0,
                        ];
                        $step = 'otp';
                        $emailValue = (string)$user['email'];
                        $success = 'OTP pemulihan berhasil dikirim.';
                    }
                } catch (Throwable $exception) {
                    error_log('Password recovery OTP delivery error: ' . $exception->getMessage());
                    $error = 'OTP gagal dikirim. Periksa konfigurasi WhatsApp lalu coba lagi.';
                }
            }
        }
    } elseif ($action === 'verify' && $step === 'otp') {
        $recovery = $_SESSION['password_recovery'];
        if ((int)$recovery['expires_at'] <= time()) {
            unset($_SESSION['password_recovery']);
            $step = 'email';
            $emailValue = (string)$recovery['email'];
            $error = 'OTP sudah kedaluwarsa. Minta kode baru untuk melanjutkan.';
        } elseif ((int)$recovery['attempts'] >= 5) {
            unset($_SESSION['password_recovery']);
            $step = 'email';
            $emailValue = (string)$recovery['email'];
            $error = 'Batas percobaan OTP tercapai. Minta kode baru untuk melanjutkan.';
        } else {
            $code = $digitsOnly((string)($_POST['otp'] ?? ''));
            $expected = hash_hmac('sha256', $code, (string)env('APP_KEY', session_id()));
            if (!preg_match('/^[0-9]{6}$/', $code) || !hash_equals((string)$recovery['code_hash'], $expected)) {
                $_SESSION['password_recovery']['attempts'] = (int)$recovery['attempts'] + 1;
                $error = 'Kode OTP tidak sesuai.';
            } else {
                $_SESSION['password_recovery']['step'] = 'password';
                $step = 'password';
            }
        }
    } elseif ($action === 'save-password' && $step === 'password') {
        $recovery = $_SESSION['password_recovery'];
        $password = (string)($_POST['password'] ?? '');
        $confirmation = (string)($_POST['password_confirmation'] ?? '');
        if ((int)$recovery['expires_at'] <= time()) {
            unset($_SESSION['password_recovery']);
            $step = 'email';
            $emailValue = (string)$recovery['email'];
            $error = 'Sesi verifikasi sudah kedaluwarsa. Minta OTP baru.';
        } elseif (strlen($password) < 8 || strlen($password) > 4096) {
            $error = 'Password baru minimal 8 karakter.';
        } elseif ($password !== $confirmation) {
            $error = 'Konfirmasi password tidak sesuai.';
        } else {
            $update = $pdo->prepare('UPDATE users SET password=?,reset_token=NULL,reset_expires_at=NULL WHERE id=? AND email=? AND phone=? AND is_active=1 LIMIT 1');
            $update->execute([password_hash($password, PASSWORD_DEFAULT), (int)$recovery['user_id'], $recovery['email'], $recovery['phone']]);
            if ($update->rowCount() === 1) {
                unset($_SESSION['password_recovery']);
                flash('success', 'Password berhasil diubah. Silakan login dengan password baru.');
                redirect('/login');
            }
            unset($_SESSION['password_recovery']);
            $step = 'email';
            $emailValue = (string)$recovery['email'];
            $error = 'Akun tidak dapat diperbarui. Minta OTP baru dan coba kembali.';
        }
    } elseif ($action === 'resend' && $step === 'otp') {
        $recovery = $_SESSION['password_recovery'];
        if ((int)$recovery['expires_at'] > time()) {
            $error = 'Tunggu hingga OTP saat ini kedaluwarsa sebelum meminta kode baru.';
        } else {
            $code = (string)random_int(100000, 999999);
            try {
                if ($sendRecoveryOtp((string)$recovery['phone'], $code)) {
                    $_SESSION['password_recovery']['code_hash'] = hash_hmac('sha256', $code, (string)env('APP_KEY', session_id()));
                    $_SESSION['password_recovery']['expires_at'] = time() + 60;
                    $_SESSION['password_recovery']['attempts'] = 0;
                    $success = 'OTP baru berhasil dikirim.';
                } else {
                    $error = 'OTP gagal dikirim. Periksa konfigurasi WhatsApp lalu coba lagi.';
                }
            } catch (Throwable $exception) {
                error_log('Password recovery OTP resend error: ' . $exception->getMessage());
                $error = 'OTP gagal dikirim. Periksa konfigurasi WhatsApp lalu coba lagi.';
            }
        }
    }
    $step = (string)($_SESSION['password_recovery']['step'] ?? $step);
}

$phoneDisplay = '';
$remaining = 0;
if (isset($_SESSION['password_recovery']['phone'])) {
    $phone = (string)$_SESSION['password_recovery']['phone'];
    $phoneDisplay = '+' . substr($phone, 0, 2) . str_repeat('•', max(0, strlen($phone) - 5)) . substr($phone, -3);
    $remaining = max(0, (int)$_SESSION['password_recovery']['expires_at'] - time());
}

require BASE_PATH . '/views/layouts/header.php';
?>
<h1>Lupa Password</h1>
<?php if ($error): ?><p class="card" role="alert" style="color:#c62828;font-size:.85rem"><?= e($error) ?></p><?php endif; ?>
<?php if ($success): ?><p class="card" role="status"><?= e($success) ?></p><?php endif; ?>
<section class="card form-grid">
<?php if ($step === 'otp'): ?>
    <p>Kode OTP pemulihan dikirim ke nomor <strong><?= e($phoneDisplay) ?></strong>.</p>
    <p>Kode berlaku <strong><span id="recovery-timer" data-seconds="<?= $remaining ?>"><?= $remaining ?></span> detik</strong>.</p>
    <form method="post" class="form-grid" id="recovery-otp-form">
        <?= csrf_input() ?><input type="hidden" name="action" value="verify"><input type="hidden" name="otp" id="recovery-otp-value">
        <label>Kode OTP (6 digit)<div style="display:flex;gap:.5rem;align-items:center;max-width:260px"><input id="recovery-otp-a" inputmode="numeric" autocomplete="one-time-code" maxlength="3" aria-label="Tiga digit pertama" required><span>-</span><input id="recovery-otp-b" inputmode="numeric" maxlength="3" aria-label="Tiga digit terakhir" required></div></label>
        <button class="btn">Verifikasi OTP</button>
    </form>
    <form method="post"><?= csrf_input() ?><input type="hidden" name="action" value="resend"><button class="btn" id="recovery-resend" disabled>Kirim ulang OTP</button></form>
    <script>
    (()=>{const a=document.getElementById('recovery-otp-a'),b=document.getElementById('recovery-otp-b'),v=document.getElementById('recovery-otp-value');const sync=()=>v.value=a.value+b.value;a.addEventListener('input',()=>{a.value=a.value.replace(/\D/g,'').slice(0,3);sync();if(a.value.length===3)b.focus()});b.addEventListener('input',()=>{b.value=b.value.replace(/\D/g,'').slice(0,3);sync()});const t=document.getElementById('recovery-timer'),r=document.getElementById('recovery-resend');let s=Number(t.dataset.seconds)||0;const tick=()=>{t.textContent=s;r.disabled=s>0;if(s-->0)setTimeout(tick,1000)};tick()})();
    </script>
<?php elseif ($step === 'password'): ?>
    <p>Verifikasi berhasil. Buat password baru untuk akun <strong><?= e($emailValue) ?></strong>.</p>
    <form method="post" class="form-grid" id="recovery-password-form">
        <?= csrf_input() ?><input type="hidden" name="action" value="save-password">
        <label>Password baru<span class="recovery-password"><input type="password" name="password" autocomplete="new-password" required><button type="button" class="recovery-eye" aria-label="Tampilkan password"><i class="fa-regular fa-eye" aria-hidden="true"></i></button></span></label>
        <label>Konfirmasi password<span class="recovery-password"><input type="password" name="password_confirmation" autocomplete="new-password" required><button type="button" class="recovery-eye" aria-label="Tampilkan password"><i class="fa-regular fa-eye" aria-hidden="true"></i></button></span></label>
        <button class="btn">Simpan password baru</button>
    </form>
    <style>.recovery-password{display:flex;position:relative}.recovery-password input{width:100%;padding-right:3rem}.recovery-eye{position:absolute;right:.5rem;top:50%;transform:translateY(-50%);background:transparent;border:0;cursor:pointer;color:#64748b}</style>
    <script>document.querySelectorAll('.recovery-eye').forEach(b=>b.addEventListener('click',()=>{const i=b.parentElement.querySelector('input'),show=i.type==='password';i.type=show?'text':'password';b.innerHTML=`<i class="fa-regular ${show?'fa-eye-slash':'fa-eye'}" aria-hidden="true"></i>`;b.setAttribute('aria-label',show?'Sembunyikan password':'Tampilkan password')}));</script>
<?php else: ?>
    <p>Masukkan email akun. Jika terdaftar, kode verifikasi dikirim ke nomor WhatsApp yang terkait.</p>
    <form method="post" class="form-grid">
        <?= csrf_input() ?><input type="hidden" name="action" value="request">
        <label>Email<input type="email" name="email" autocomplete="email" value="<?= e($emailValue) ?>" required></label>
        <button class="btn">Kirim OTP ke WhatsApp</button>
    </form>
<?php endif; ?>
</section>
<?php require BASE_PATH . '/views/layouts/footer.php'; ?>