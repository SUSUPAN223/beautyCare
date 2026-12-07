<?php
$title = 'Register';
require_once BASE_PATH . '/app/helpers/functions.php';

if (is_logged_in()) {
    redirect('/user/dashboard');
}

if (!isset($_SESSION['registration_pending']) || !is_array($_SESSION['registration_pending'])) {
    $_SESSION['registration_pending'] = null;
}
$pending = $_SESSION['registration_pending'];
$now = time();
$errorMessage = null;
$successMessage = null;
$fieldErrors = [];
$formValues = ['name' => '', 'email' => '', 'phone' => '', 'address_line' => '', 'kode_wilayah' => '', 'notes' => ''];
$regionOptions = [];
$regionsReady = false;
try {
    $regionRows = $pdo->query("SELECT w.kode,w.nama,wp.kodepos FROM wilayah w LEFT JOIN wilayah_kodepos wp ON wp.kode=w.kode ORDER BY w.kode")->fetchAll(PDO::FETCH_ASSOC);
    $regionNames = [];
    foreach ($regionRows as $regionRow) $regionNames[(string)$regionRow['kode']] = (string)$regionRow['nama'];
    foreach ($regionRows as $regionRow) {
        $parts = explode('.', (string)$regionRow['kode']);
        if (count($parts) !== 4 || !preg_match('/^\d{2}\.\d{2}\.\d{2}\.\d{4}$/', (string)$regionRow['kode'])) continue;
        [$provinceCode, $cityCode, $districtCode] = array_slice($parts, 0, 3);
        $provinceName = $regionNames[$provinceCode] ?? '';
        $cityKey = $provinceCode . '.' . $cityCode;
        $districtKey = $cityKey . '.' . $districtCode;
        $cityName = $regionNames[$cityKey] ?? '';
        $districtName = $regionNames[$districtKey] ?? '';
        if ($provinceName === '' || $cityName === '' || $districtName === '') continue;
        $cityType = str_starts_with(strtolower($cityName), 'kota ') ? 'Kota' : 'Kabupaten';
        $cityLabel = preg_replace('/^(Kabupaten|Kota)\s+/i', '', $cityName);
        $cityName = $cityType . ' ' . $cityLabel;
        if (!isset($regionOptions[$provinceCode])) $regionOptions[$provinceCode] = ['name' => $provinceName, 'cities' => []];
        if (!isset($regionOptions[$provinceCode]['cities'][$cityCode])) $regionOptions[$provinceCode]['cities'][$cityCode] = ['name' => $cityName, 'districts' => []];
        if (!isset($regionOptions[$provinceCode]['cities'][$cityCode]['districts'][$districtCode])) $regionOptions[$provinceCode]['cities'][$cityCode]['districts'][$districtCode] = ['name' => $districtName, 'villages' => []];
        $regionOptions[$provinceCode]['cities'][$cityCode]['districts'][$districtCode]['villages'][] = ['code' => $regionRow['kode'], 'name' => $regionRow['nama'], 'postal' => $regionRow['kodepos'] ?? ''];
    }
    $sortByName = static function (array &$items): void {
        uasort($items, static fn(array $left, array $right): int => strnatcasecmp((string)$left['name'], (string)$right['name']));
    };
    $sortByName($regionOptions);
    foreach ($regionOptions as &$provinceOption) {
        $sortByName($provinceOption['cities']);
        foreach ($provinceOption['cities'] as &$cityOption) {
            $sortByName($cityOption['districts']);
            foreach ($cityOption['districts'] as &$districtOption) {
                usort($districtOption['villages'], static fn(array $left, array $right): int => strnatcasecmp((string)$left['name'], (string)$right['name']));
            }
            unset($districtOption);
        }
        unset($cityOption);
    }
    unset($provinceOption);
    $regionsReady = !empty($regionOptions);
} catch (Throwable $exception) {
    error_log('Registration region data unavailable: ' . $exception->getMessage());
}

$sendOtp = static function (string $phone, string $code): bool {
    $method = strtolower((string)env('WA_METHOD', 'webhook'));
    $url = '';
    $headers = ['Content-Type: application/json'];
    $payload = ['target' => $phone, 'message' => "Kode OTP pendaftaran Glowé Anda: {$code}. Kode berlaku 60 detik. Jangan bagikan kode ini kepada siapa pun."];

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
        $headers[] = 'x-api-key: ' . $secret;
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    if (!function_exists('curl_init')) return false;
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 12,
    ]);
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

$normalizePhone = static function (string $input): ?string {
    $digits = preg_replace('/\D+/', '', $input);
    if (str_starts_with($digits, '0')) $digits = '62' . substr($digits, 1);
    if (str_starts_with($digits, '8')) $digits = '62' . $digits;
    return preg_match('/^62[0-9]{8,13}$/', $digits) ? $digits : null;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? 'start');

    if ($action === 'start') {
        $name = trim((string)($_POST['name'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $phoneInput = trim((string)($_POST['phone'] ?? ''));
        $phone = $normalizePhone($phoneInput);
        $password = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['password_confirmation'] ?? '');
        $addressLine = trim((string)($_POST['address_line'] ?? ''));
        $regionCode = trim((string)($_POST['kode_wilayah'] ?? ''));
        $notes = trim((string)($_POST['notes'] ?? ''));
        $formValues = ['name' => $name, 'email' => $email, 'phone' => $phoneInput, 'address_line' => $addressLine, 'kode_wilayah' => $regionCode, 'notes' => $notes];

        $selectedRegion = null;
        foreach ($regionOptions as $provinceCode => $provinceOption) {
            foreach ($provinceOption['cities'] as $cityOption) {
                foreach ($cityOption['districts'] as $districtOption) {
                    foreach ($districtOption['villages'] as $villageOption) {
                        if (hash_equals((string)$villageOption['code'], $regionCode)) {
                            $selectedRegion = ['province' => $provinceOption['name'], 'city' => $cityOption['name'], 'postal_code' => (string)$villageOption['postal']];
                            break 4;
                        }
                    }
                }
            }
        }

        if (!preg_match("/^[\p{L}][\p{L} '\u{2019}-]*$/u", $name) || mb_strlen(preg_replace('/[^\p{L}]/u', '', $name)) < 4 || mb_strlen($name) > 100) $fieldErrors['name'] = 'Nama minimal 4 huruf dan hanya boleh berisi huruf, spasi, tanda petik, atau tanda hubung.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) $fieldErrors['email'] = 'Format email tidak valid.';
        $phoneDigits = preg_replace('/\D+/', '', $phoneInput);
        if (!$phone || strlen($phoneDigits) < 10 || strlen($phoneDigits) > 14) $fieldErrors['phone'] = 'Nomor telepon harus terdiri dari 10 sampai 14 angka.';
        if (strlen($password) < 8 || strlen($password) > 4096) $fieldErrors['password'] = 'Password minimal 8 karakter.';
        if ($confirm === '' || $password !== $confirm) $fieldErrors['password_confirmation'] = 'Password yang Anda masukkan tidak sesuai.';
        if ($addressLine === '' || mb_strlen($addressLine) > 2000) $fieldErrors['address_line'] = 'Alamat harus diisi dan maksimal 2.000 karakter.';
        if (!$selectedRegion) $fieldErrors['kode_wilayah'] = 'Pilih provinsi, kabupaten/kota, kecamatan, dan kelurahan/desa.';
        elseif (!preg_match('/^[0-9]{5}$/', $selectedRegion['postal_code'])) $fieldErrors['kode_wilayah'] = 'Kode pos untuk kelurahan/desa yang dipilih tidak tersedia.';
        if (mb_strlen($notes) > 255) $fieldErrors['notes'] = 'Catatan alamat maksimal 255 karakter.';

        if ($fieldErrors) {
            // Keep all non-secret values available for redisplay; passwords are intentionally cleared.
        } else {
            $emailCheck = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $emailCheck->execute([$email]);
            $phoneCheck = $pdo->prepare('SELECT id FROM users WHERE phone = ? LIMIT 1');
            $phoneCheck->execute([$phone]);
            if ($emailCheck->fetch()) {
                $fieldErrors['email'] = 'Email sudah digunakan. Gunakan email lain.';
            } elseif ($phoneCheck->fetch()) {
                $fieldErrors['phone'] = 'Nomor HP sudah digunakan. Gunakan nomor lain.';
            } else {
                $code = (string)random_int(100000, 999999);
                try {
                    if (!$sendOtp($phone, $code)) {
                        $errorMessage = 'OTP gagal dikirim. Periksa konfigurasi WhatsApp lalu coba lagi.';
                    } else {
                        $_SESSION['registration_pending'] = [
                            'name' => $name,
                            'email' => $email,
                            'phone' => $phone,
                            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                            'address_line' => $addressLine,
                            'city' => $selectedRegion['city'],
                            'province' => $selectedRegion['province'],
                            'postal_code' => $selectedRegion['postal_code'],
                            'kode_wilayah' => $regionCode,
                            'notes' => $notes,
                            'code_hash' => hash_hmac('sha256', $code, (string)env('APP_KEY', session_id())),
                            'expires_at' => time() + 60,
                            'attempts' => 0,
                        ];
                        $pending = $_SESSION['registration_pending'];
                        $successMessage = 'OTP berhasil dikirim melalui WhatsApp.';
                    }
                } catch (Throwable $exception) {
                    error_log('Registration OTP delivery error: ' . $exception->getMessage());
                    $errorMessage = 'OTP gagal dikirim. Periksa konfigurasi WhatsApp lalu coba lagi.';
                }
            }
        }
    } elseif ($action === 'verify' && is_array($pending)) {
        $now = time();
        if ((int)($pending['expires_at'] ?? 0) <= $now) {
            unset($_SESSION['registration_pending']);
            $pending = null;
            $errorMessage = 'OTP sudah kedaluwarsa. Silakan isi ulang formulir pendaftaran.';
        } elseif ((int)($pending['attempts'] ?? 0) >= 5) {
            unset($_SESSION['registration_pending']);
            $pending = null;
            $errorMessage = 'Batas percobaan OTP tercapai. Silakan isi ulang formulir pendaftaran.';
        } else {
            $code = preg_replace('/\D+/', '', (string)($_POST['otp'] ?? ''));
            $expected = hash_hmac('sha256', $code, (string)env('APP_KEY', session_id()));
            if (!preg_match('/^[0-9]{6}$/', $code) || !hash_equals((string)$pending['code_hash'], $expected)) {
                $_SESSION['registration_pending']['attempts'] = (int)$pending['attempts'] + 1;
                $pending = $_SESSION['registration_pending'];
                $errorMessage = 'Kode OTP tidak sesuai.';
            } else {
                try {
                    $pdo->beginTransaction();
                    $emailCheck = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
                    $emailCheck->execute([$pending['email']]);
                    $phoneCheck = $pdo->prepare('SELECT id FROM users WHERE phone = ? LIMIT 1');
                    $phoneCheck->execute([$pending['phone']]);
                    if ($emailCheck->fetch() || $phoneCheck->fetch()) {
                        throw new RuntimeException('Email atau nomor HP sudah digunakan.');
                    }
                    $insertUser = $pdo->prepare("INSERT INTO users(name,email,phone,phone_verified_at,password,role) VALUES(?,?,?,NOW(),?,'user')");
                    $insertUser->execute([$pending['name'], $pending['email'], $pending['phone'], $pending['password_hash']]);
                    $userId = (int)$pdo->lastInsertId();
                    $insertAddress = $pdo->prepare('INSERT INTO addresses(user_id,kode_wilayah,recipient_name,phone,address_line,city,province,postal_code,notes,is_default) VALUES(?,?,?,?,?,?,?,?,?,1)');
                    $insertAddress->execute([$userId, $pending['kode_wilayah'], $pending['name'], $pending['phone'], $pending['address_line'], $pending['city'], $pending['province'], $pending['postal_code'], $pending['notes'] !== '' ? $pending['notes'] : null]);
                    $insertCart = $pdo->prepare('INSERT INTO carts(user_id) VALUES(?)');
                    $insertCart->execute([$userId]);
                    $pdo->commit();
                    unset($_SESSION['registration_pending']);
                    flash('success', 'Registrasi dan verifikasi nomor HP berhasil. Silakan login.');
                    redirect('/login');
                } catch (Throwable $exception) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    error_log('Registration completion error: ' . $exception->getMessage());
                    $errorMessage = $exception instanceof RuntimeException ? $exception->getMessage() : 'Pendaftaran gagal disimpan. Silakan coba lagi.';
                }
            }
        }
    } elseif ($action === 'resend' && is_array($pending)) {
        $remaining = (int)($pending['expires_at'] ?? 0) - time();
        if ($remaining > 0) {
            $errorMessage = 'Tunggu hingga OTP saat ini kedaluwarsa sebelum meminta kode baru.';
        } else {
            $code = (string)random_int(100000, 999999);
            try {
                if (!$sendOtp((string)$pending['phone'], $code)) {
                    $errorMessage = 'OTP gagal dikirim. Periksa konfigurasi WhatsApp lalu coba lagi.';
                } else {
                    $_SESSION['registration_pending']['code_hash'] = hash_hmac('sha256', $code, (string)env('APP_KEY', session_id()));
                    $_SESSION['registration_pending']['expires_at'] = time() + 60;
                    $_SESSION['registration_pending']['attempts'] = 0;
                    $pending = $_SESSION['registration_pending'];
                    $successMessage = 'OTP baru berhasil dikirim.';
                }
            } catch (Throwable $exception) {
                error_log('Registration OTP resend error: ' . $exception->getMessage());
                $errorMessage = 'OTP gagal dikirim. Periksa konfigurasi WhatsApp lalu coba lagi.';
            }
        }
    } else {
        $errorMessage = 'Sesi pendaftaran tidak ditemukan. Silakan isi formulir kembali.';
    }
}

$phoneDisplay = '';
if (is_array($pending)) {
    $phoneDisplay = '+' . substr((string)$pending['phone'], 0, 2) . str_repeat('•', max(0, strlen((string)$pending['phone']) - 5)) . substr((string)$pending['phone'], -3);
    $remainingSeconds = max(0, (int)$pending['expires_at'] - time());
}

require BASE_PATH . '/views/layouts/header.php';
?>
<h1><?= is_array($pending) ? 'Fase 2: Verifikasi nomor HP' : 'Fase 1: Data diri dan alamat' ?></h1>
<?php if ($errorMessage): ?><p class="card" role="alert"><?= e($errorMessage) ?></p><?php endif; ?>
<?php if ($successMessage): ?><p class="card" role="status"><?= e($successMessage) ?></p><?php endif; ?>

<?php if (is_array($pending)): ?>
    <section class="card form-grid">
        <p>Kode OTP telah dikirim pada nomor <strong><?= e($phoneDisplay) ?></strong>.</p>
        <p>Kode berlaku selama <strong><span id="otp-timer" data-seconds="<?= (int)$remainingSeconds ?>"><?= (int)$remainingSeconds ?></span> detik</strong>.</p>
        <form method="post" class="form-grid">
            <?= csrf_input() ?>
            <input type="hidden" name="action" value="verify">
            <label>Kode OTP (6 digit)
                <div style="display:flex;align-items:center;gap:.5rem;max-width:260px">
                    <input type="text" inputmode="numeric" autocomplete="one-time-code" name="otp_first" id="otp-first" maxlength="3" pattern="[0-9]{3}" aria-label="Tiga digit pertama" required style="text-align:center;letter-spacing:.25em">
                    <span aria-hidden="true">-</span>
                    <input type="text" inputmode="numeric" name="otp_second" id="otp-second" maxlength="3" pattern="[0-9]{3}" aria-label="Tiga digit terakhir" required style="text-align:center;letter-spacing:.25em">
                </div>
                <input type="hidden" name="otp" id="otp-combined">
            </label>
            <button class="btn">Verifikasi dan buat akun</button>
        </form>
        <form method="post">
            <?= csrf_input() ?>
            <input type="hidden" name="action" value="resend">
            <button class="btn" id="resend-otp" disabled>Kirim ulang OTP</button>
        </form>
    </section>
    <script>
    (() => {
        const first = document.getElementById('otp-first');
        const second = document.getElementById('otp-second');
        const combined = document.getElementById('otp-combined');
        const timer = document.getElementById('otp-timer');
        const resend = document.getElementById('resend-otp');
        const updateCode = () => { combined.value = first.value.replace(/\D/g, '').slice(0, 3) + second.value.replace(/\D/g, '').slice(0, 3); };
        first.addEventListener('input', () => { first.value = first.value.replace(/\D/g, '').slice(0, 3); updateCode(); if (first.value.length === 3) second.focus(); });
        second.addEventListener('input', () => { second.value = second.value.replace(/\D/g, '').slice(0, 3); updateCode(); });
        let remaining = Number(timer.dataset.seconds) || 0;
        resend.disabled = remaining > 0;
        const tick = () => {
            timer.textContent = String(remaining);
            resend.disabled = remaining > 0;
            if (remaining > 0) { remaining--; window.setTimeout(tick, 1000); }
        };
        tick();
    })();
    </script>
<?php else: ?>
    <form method="post" class="card form-grid">
        <?= csrf_input() ?>
        <input type="hidden" name="action" value="start">
        <label>Nama lengkap<input type="text" name="name" maxlength="100" autocomplete="name" value="<?= e($formValues['name']) ?>" aria-invalid="<?= isset($fieldErrors['name']) ? 'true' : 'false' ?>" aria-describedby="error-name"><small class="registration-error" id="error-name"><?= e($fieldErrors['name'] ?? '') ?></small></label>
        <label>Email<input type="text" inputmode="email" name="email" maxlength="100" autocomplete="email" value="<?= e($formValues['email']) ?>" aria-invalid="<?= isset($fieldErrors['email']) ? 'true' : 'false' ?>" aria-describedby="error-email"><small class="registration-error" id="error-email"><?= e($fieldErrors['email'] ?? '') ?></small></label>
        <label>Nomor WhatsApp<input type="tel" name="phone" autocomplete="tel" placeholder="08xxxxxxxxxx atau 628xxxxxxxxxx" value="<?= e($formValues['phone']) ?>" aria-invalid="<?= isset($fieldErrors['phone']) ? 'true' : 'false' ?>" aria-describedby="error-phone"><small class="registration-error" id="error-phone"><?= e($fieldErrors['phone'] ?? '') ?></small></label>
        <label>Password<span class="registration-password"><input type="password" name="password" autocomplete="new-password" aria-invalid="<?= isset($fieldErrors['password']) ? 'true' : 'false' ?>" aria-describedby="error-password"><button type="button" class="password-toggle" aria-label="Tampilkan password" aria-pressed="false"><i class="fa-regular fa-eye" aria-hidden="true"></i></button></span><small class="registration-error" id="error-password"><?= e($fieldErrors['password'] ?? '') ?></small></label>
        <label>Konfirmasi password<span class="registration-password"><input type="password" name="password_confirmation" autocomplete="new-password" aria-invalid="<?= isset($fieldErrors['password_confirmation']) ? 'true' : 'false' ?>" aria-describedby="error-password-confirmation"><button type="button" class="password-toggle" aria-label="Tampilkan password" aria-pressed="false"><i class="fa-regular fa-eye" aria-hidden="true"></i></button></span><small class="registration-error" id="error-password-confirmation"><?= e($fieldErrors['password_confirmation'] ?? '') ?></small></label>
        <h2>Alamat lengkap</h2>
        <label>Alamat jalan, nomor rumah, RT/RW<input type="text" name="address_line" maxlength="2000" autocomplete="street-address" value="<?= e($formValues['address_line']) ?>" aria-invalid="<?= isset($fieldErrors['address_line']) ? 'true' : 'false' ?>" aria-describedby="error-address"><small class="registration-error" id="error-address"><?= e($fieldErrors['address_line'] ?? '') ?></small></label>
        <?php if (!$regionsReady): ?><p role="alert">Data wilayah belum tersedia. Pastikan dump referensi wilayah sudah diimpor sebelum pendaftaran.</p><?php endif; ?>
        <label>Provinsi<select id="region-province" <?= !$regionsReady ? 'disabled' : '' ?>><option value="">Pilih provinsi</option><?php foreach ($regionOptions as $code => $province): ?><option value="<?= e($code) ?>"><?= e($province['name']) ?></option><?php endforeach; ?></select></label>
        <label>Kabupaten/Kota<select id="region-city" disabled><option value="">Pilih kabupaten/kota</option></select></label>
        <label>Kecamatan<select id="region-district" disabled><option value="">Pilih kecamatan</option></select></label>
        <label>Kelurahan/Desa<select id="region-village" name="kode_wilayah" disabled aria-invalid="<?= isset($fieldErrors['kode_wilayah']) ? 'true' : 'false' ?>" aria-describedby="error-region"><option value="">Pilih kelurahan/desa</option></select><small class="registration-error" id="error-region"><?= e($fieldErrors['kode_wilayah'] ?? '') ?></small></label>
        <label>Kode pos<input type="text" id="region-postal" readonly placeholder="Terisi otomatis dari kelurahan/desa"></label>
        <label>Catatan alamat (opsional)<input type="text" name="notes" maxlength="255" value="<?= e($formValues['notes']) ?>" aria-invalid="<?= isset($fieldErrors['notes']) ? 'true' : 'false' ?>" aria-describedby="error-notes"><small class="registration-error" id="error-notes"><?= e($fieldErrors['notes'] ?? '') ?></small></label>
        <p>Data belum disimpan sebagai akun sampai nomor HP berhasil diverifikasi.</p>
        <button class="btn" <?= !$regionsReady ? 'disabled' : '' ?>>Lanjutkan ke verifikasi OTP</button>
    </form>
    <style>
        .registration-error { display:block; min-height:0; margin-top:.25rem; color:#c62828; font-size:.75rem; line-height:1.35; font-weight:400; }
        .registration-error:empty { display:none; }
        .registration-password { display:flex; align-items:stretch; position:relative; }
        .registration-password input { flex:1; min-width:0; padding-right:3rem; }
        .password-toggle { position:absolute; right:.5rem; top:50%; transform:translateY(-50%); border:0; background:transparent; color:#64748b; cursor:pointer; padding:.4rem; }
        .password-toggle:focus-visible { outline:2px solid #0f766e; border-radius:4px; }
        [aria-invalid="true"] { border-color:#c62828 !important; }
    </style>
    <?php if ($regionsReady): ?><script>
    (() => {
        const data = <?= json_encode($regionOptions, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
        const province = document.getElementById('region-province');
        const city = document.getElementById('region-city');
        const district = document.getElementById('region-district');
        const village = document.getElementById('region-village');
        const postal = document.getElementById('region-postal');
        const wantedCode = <?= json_encode($formValues['kode_wilayah'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
        const reset = (select, placeholder) => { select.replaceChildren(new Option(placeholder, '')); select.disabled = true; };
        const options = (select, items, placeholder, valueOf, labelOf) => {
            reset(select, placeholder);
            Object.entries(items).forEach(([key, item]) => select.add(new Option(labelOf(item), valueOf(key, item))));
            select.disabled = false;
        };
        province.addEventListener('change', () => {
            reset(city, 'Pilih kabupaten/kota'); reset(district, 'Pilih kecamatan'); reset(village, 'Pilih kelurahan/desa'); postal.value = '';
            if (province.value) options(city, data[province.value].cities, 'Pilih kabupaten/kota', key => key, item => item.name);
        });
        city.addEventListener('change', () => {
            reset(district, 'Pilih kecamatan'); reset(village, 'Pilih kelurahan/desa'); postal.value = '';
            if (city.value) options(district, data[province.value].cities[city.value].districts, 'Pilih kecamatan', key => key, item => item.name);
        });
        district.addEventListener('change', () => {
            reset(village, 'Pilih kelurahan/desa'); postal.value = '';
            if (district.value) options(village, data[province.value].cities[city.value].districts[district.value].villages, 'Pilih kelurahan/desa', (_, item) => item.code, item => item.name);
        });
        village.addEventListener('change', () => {
            const selected = data[province.value].cities[city.value].districts[district.value].villages.find(item => item.code === village.value);
            postal.value = selected ? selected.postal : '';
        });
        if (wantedCode) {
            for (const [provinceCode, provinceItem] of Object.entries(data)) {
                for (const [cityCode, cityItem] of Object.entries(provinceItem.cities)) {
                    for (const [districtCode, districtItem] of Object.entries(cityItem.districts)) {
                        if (districtItem.villages.some(item => item.code === wantedCode)) {
                            province.value = provinceCode; province.dispatchEvent(new Event('change'));
                            city.value = cityCode; city.dispatchEvent(new Event('change'));
                            district.value = districtCode; district.dispatchEvent(new Event('change'));
                            village.value = wantedCode; village.dispatchEvent(new Event('change'));
                            break;
                        }
                    }
                }
            }
        }
    })();
    </script><?php endif; ?>
    <script>
    (() => {
        const form = document.querySelector('form input[name="action"][value="start"]')?.form;
        if (!form) return;
        const field = name => form.elements.namedItem(name);
        const showError = (name, message) => {
            const input = field(name);
            const error = document.getElementById(({password_confirmation:'error-password-confirmation',address_line:'error-address',kode_wilayah:'error-region',notes:'error-notes'})[name] || `error-${name}`);
            if (input && error) { input.setAttribute('aria-invalid', message ? 'true' : 'false'); error.textContent = message; }
        };
        const validators = {
            name: value => /^[\p{L}][\p{L} '\u2019-]*$/u.test(value.trim()) && (value.match(/\p{L}/gu) || []).length >= 4 ? '' : 'Nama minimal 4 huruf; angka tidak diperbolehkan.',
            email: value => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value.trim()) ? '' : 'Masukkan alamat email yang valid.',
            phone: value => { const digits = value.replace(/\D/g, ''); return digits.length >= 10 && digits.length <= 14 ? '' : 'Nomor telepon harus terdiri dari 10 sampai 14 angka.'; },
            password: value => value.length >= 8 ? '' : 'Password minimal 8 karakter.',
            password_confirmation: value => value && value === field('password').value ? '' : 'Password yang Anda masukkan tidak sesuai.',
            address_line: value => value.trim() && value.length <= 2000 ? '' : 'Alamat harus diisi.',
            kode_wilayah: value => value ? '' : 'Pilih kelurahan/desa dari daftar.',
            notes: value => value.length <= 255 ? '' : 'Catatan alamat maksimal 255 karakter.'
        };
        Object.entries(validators).forEach(([name, validate]) => {
            const input = field(name);
            if (!input) return;
            input.addEventListener('blur', () => showError(name, validate(input.value)));
            input.addEventListener('input', () => { if (input.getAttribute('aria-invalid') === 'true') showError(name, validate(input.value)); });
            input.addEventListener('change', () => showError(name, validate(input.value)));
        });
        field('password').addEventListener('input', () => {
            if (field('password_confirmation').value) showError('password_confirmation', validators.password_confirmation(field('password_confirmation').value));
        });
        form.querySelectorAll('.password-toggle').forEach(button => button.addEventListener('click', () => {
            const input = button.parentElement.querySelector('input');
            const visible = input.type === 'password';
            input.type = visible ? 'text' : 'password';
            button.setAttribute('aria-pressed', visible ? 'true' : 'false');
            button.setAttribute('aria-label', visible ? 'Sembunyikan password' : 'Tampilkan password');
            button.innerHTML = `<i class="fa-regular ${visible ? 'fa-eye-slash' : 'fa-eye'}" aria-hidden="true"></i>`;
        }));
        form.addEventListener('submit', event => {
            let firstInvalid = null;
            Object.entries(validators).forEach(([name, validate]) => {
                const input = field(name);
                if (!input) return;
                const message = validate(input.value);
                showError(name, message);
                if (message && !firstInvalid) firstInvalid = input;
            });
            if (firstInvalid) { event.preventDefault(); firstInvalid.focus(); }
        });
    })();
    </script>
<?php endif; ?>
<?php require BASE_PATH . '/views/layouts/footer.php'; ?>