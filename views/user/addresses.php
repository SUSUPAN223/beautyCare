<?php
$title = 'Alamat Saya';
require_login();
require_user();
$userId = (int)current_user_id();
$errors = [];
$values = ['recipient_name' => '', 'phone' => '', 'address_line' => '', 'kode_wilayah' => '', 'notes' => ''];
$showAddModal = false;
$successMessage = null;
$errorMessage = null;

$normalizePhone = static function (string $input): ?string {
    $digits = preg_replace('/\D+/', '', $input);
    if (str_starts_with($digits, '0')) $digits = '62' . substr($digits, 1);
    if (str_starts_with($digits, '8')) $digits = '62' . $digits;
    return preg_match('/^62[0-9]{8,13}$/', $digits) ? $digits : null;
};
$sendAddressOtp = static function (string $phone, string $code): bool {
    $method = strtolower((string)env('WA_METHOD', 'webhook'));
    $payload = ['target' => $phone, 'message' => "Kode OTP konfirmasi perubahan alamat Glowé: {$code}. Kode berlaku 60 detik. Jangan bagikan kode ini kepada siapa pun."];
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

$regionOptions = [];
try {
    $rows = $pdo->query('SELECT w.kode,w.nama,wp.kodepos FROM wilayah w LEFT JOIN wilayah_kodepos wp ON wp.kode=w.kode ORDER BY w.kode')->fetchAll(PDO::FETCH_ASSOC);
    $names = [];
    foreach ($rows as $row) $names[(string)$row['kode']] = (string)$row['nama'];
    foreach ($rows as $row) {
        $parts = explode('.', (string)$row['kode']);
        if (count($parts) !== 4 || !preg_match('/^\d{2}\.\d{2}\.\d{2}\.\d{4}$/', (string)$row['kode'])) continue;
        [$provinceCode, $cityCode, $districtCode] = array_slice($parts, 0, 3);
        $provinceName = $names[$provinceCode] ?? '';
        $cityName = $names[$provinceCode . '.' . $cityCode] ?? '';
        $districtName = $names[$provinceCode . '.' . $cityCode . '.' . $districtCode] ?? '';
        if ($provinceName === '' || $cityName === '' || $districtName === '') continue;
        $cityPrefix = str_starts_with(strtolower($cityName), 'kota ') ? 'Kota' : 'Kabupaten';
        $cityName = $cityPrefix . ' ' . preg_replace('/^(Kabupaten|Kota)\s+/i', '', $cityName);
        $regionOptions[$provinceCode] ??= ['name' => $provinceName, 'cities' => []];
        $regionOptions[$provinceCode]['cities'][$cityCode] ??= ['name' => $cityName, 'districts' => []];
        $regionOptions[$provinceCode]['cities'][$cityCode]['districts'][$districtCode] ??= ['name' => $districtName, 'villages' => []];
        $regionOptions[$provinceCode]['cities'][$cityCode]['districts'][$districtCode]['villages'][] = ['code' => $row['kode'], 'name' => $row['nama'], 'postal' => $row['kodepos'] ?? ''];
    }
    $sortNamed = static function (array &$items): void { uasort($items, static fn($a, $b) => strnatcasecmp((string)$a['name'], (string)$b['name'])); };
    $sortNamed($regionOptions);
    foreach ($regionOptions as &$province) {
        $sortNamed($province['cities']);
        foreach ($province['cities'] as &$city) {
            $sortNamed($city['districts']);
            foreach ($city['districts'] as &$district) usort($district['villages'], static fn($a, $b) => strnatcasecmp((string)$a['name'], (string)$b['name']));
            unset($district);
        }
        unset($city);
    }
    unset($province);
} catch (Throwable $exception) {
    error_log('Address region list failed: ' . $exception->getMessage());
}

$findRegion = static function (string $code) use (&$regionOptions): ?array {
    foreach ($regionOptions as $province) foreach ($province['cities'] as $city) foreach ($city['districts'] as $district) foreach ($district['villages'] as $village) {
        if (hash_equals((string)$village['code'], $code)) return ['province' => $province['name'], 'city' => $city['name'], 'postal_code' => (string)$village['postal'], 'kode_wilayah' => (string)$village['code']];
    }
    return null;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update-nondefault') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $recipient = trim((string)($_POST['recipient_name'] ?? ''));
    $phoneInput = trim((string)($_POST['phone'] ?? ''));
    $phone = $normalizePhone($phoneInput);
    $addressLine = trim((string)($_POST['address_line'] ?? ''));
    $region = $findRegion(trim((string)($_POST['kode_wilayah'] ?? '')));
    $notes = trim((string)($_POST['notes'] ?? ''));
    $editErrors = [];
    if (!preg_match("/^[\p{L}][\p{L} '\u{2019}-]*$/u", $recipient) || mb_strlen(preg_replace('/[^\p{L}]/u', '', $recipient)) < 4 || mb_strlen($recipient) > 100) $editErrors['recipient_name'] = 'Nama minimal 4 huruf dan tidak boleh mengandung angka.';
    if (!$phone || strlen(preg_replace('/\D+/', '', $phoneInput)) < 10 || strlen(preg_replace('/\D+/', '', $phoneInput)) > 14) $editErrors['phone'] = 'Nomor telepon harus terdiri dari 10 sampai 14 angka.';
    if ($addressLine === '' || mb_strlen($addressLine) > 2000) $editErrors['address_line'] = 'Alamat wajib diisi.';
    if (!$region) $editErrors['kode_wilayah'] = 'Pilih wilayah hingga kelurahan/desa.';
    elseif (!preg_match('/^[0-9]{5}$/', $region['postal_code'])) $editErrors['kode_wilayah'] = 'Kode pos wilayah belum tersedia.';
    if (mb_strlen($notes) > 255) $editErrors['notes'] = 'Catatan maksimal 255 karakter.';
    if (!$editErrors) {
        $update = $pdo->prepare('UPDATE addresses SET kode_wilayah=?,recipient_name=?,phone=?,address_line=?,city=?,province=?,postal_code=?,notes=? WHERE id=? AND user_id=? AND is_default=0');
        $update->execute([$region['kode_wilayah'], $recipient, $phone, $addressLine, $region['city'], $region['province'], $region['postal_code'], $notes !== '' ? $notes : null, $id, $userId]);
        unset($_SESSION['address_edit_form']);
        $successMessage = 'Alamat berhasil diperbarui.';
    } else {
        $_SESSION['address_edit_form'] = ['id' => $id, 'values' => ['recipient_name' => $recipient, 'phone' => $phoneInput, 'address_line' => $addressLine, 'kode_wilayah' => (string)($_POST['kode_wilayah'] ?? ''), 'notes' => $notes], 'errors' => $editErrors];
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $delete = $pdo->prepare('DELETE FROM addresses WHERE id=? AND user_id=? AND is_default=0');
        $delete->execute([$id, $userId]);
        if ($delete->rowCount() !== 1) $errorMessage = 'Alamat default tidak dapat dihapus.';
        else $successMessage = 'Alamat berhasil dihapus.';
    } elseif ($action === 'select-default') {
        $errorMessage = 'Alamat default pendaftaran tidak dapat diganti.';
    } elseif ($action === 'create') {
        $showAddModal = true;
        foreach ($values as $key => $_) $values[$key] = trim((string)($_POST[$key] ?? ''));
        $phone = $normalizePhone($values['phone']);
        $region = $findRegion($values['kode_wilayah']);
        if (!preg_match("/^[\p{L}][\p{L} '\u{2019}-]*$/u", $values['recipient_name']) || mb_strlen(preg_replace('/[^\p{L}]/u', '', $values['recipient_name'])) < 4 || mb_strlen($values['recipient_name']) > 100) $errors['recipient_name'] = 'Nama minimal 4 huruf dan tidak boleh mengandung angka.';
        if (!$phone || strlen(preg_replace('/\D+/', '', $values['phone'])) < 10 || strlen(preg_replace('/\D+/', '', $values['phone'])) > 14) $errors['phone'] = 'Nomor telepon harus terdiri dari 10 sampai 14 angka.';
        if ($values['address_line'] === '' || mb_strlen($values['address_line']) > 2000) $errors['address_line'] = 'Alamat wajib diisi dan maksimal 2.000 karakter.';
        if (!$region) $errors['kode_wilayah'] = 'Pilih wilayah hingga kelurahan/desa.';
        elseif (!preg_match('/^[0-9]{5}$/', $region['postal_code'])) $errors['kode_wilayah'] = 'Kode pos kelurahan/desa tidak tersedia.';
        if (mb_strlen($values['notes']) > 255) $errors['notes'] = 'Catatan maksimal 255 karakter.';
        if (!$errors) {
            $insert = $pdo->prepare('INSERT INTO addresses(user_id,kode_wilayah,recipient_name,phone,address_line,city,province,postal_code,notes,is_default) VALUES(?,?,?,?,?,?,?,?,?,0)');
            $insert->execute([$userId, $region['kode_wilayah'], $values['recipient_name'], $phone, $values['address_line'], $region['city'], $region['province'], $region['postal_code'], $values['notes'] !== '' ? $values['notes'] : null]);
            $showAddModal = false;
            $values = ['recipient_name' => '', 'phone' => '', 'address_line' => '', 'kode_wilayah' => '', 'notes' => ''];
            $successMessage = 'Alamat baru berhasil ditambahkan.';
        }
    } elseif ($action === 'request-default-edit-otp' || $action === 'update-nondefault') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT id,is_default FROM addresses WHERE id=? AND user_id=? LIMIT 1');
        $stmt->execute([$id, $userId]);
        $editingAddress = $stmt->fetch(PDO::FETCH_ASSOC);
        $values = ['recipient_name' => trim((string)($_POST['recipient_name'] ?? '')), 'phone' => trim((string)($_POST['phone'] ?? '')), 'address_line' => trim((string)($_POST['address_line'] ?? '')), 'kode_wilayah' => trim((string)($_POST['kode_wilayah'] ?? '')), 'notes' => trim((string)($_POST['notes'] ?? ''))];
        $phone = $normalizePhone($values['phone']);
        $region = $findRegion($values['kode_wilayah']);
        $isDefault = is_array($editingAddress) && (int)$editingAddress['is_default'] === 1;
        $editErrors = [];
        if (!$editingAddress) $editErrors['form'] = 'Alamat tidak ditemukan.';
        if (!preg_match("/^[\p{L}][\p{L} '\u{2019}-]*$/u", $values['recipient_name']) || mb_strlen(preg_replace('/[^\p{L}]/u', '', $values['recipient_name'])) < 4 || mb_strlen($values['recipient_name']) > 100) $editErrors['recipient_name'] = 'Nama minimal 4 huruf dan tidak boleh mengandung angka.';
        if (!$phone || strlen(preg_replace('/\D+/', '', $values['phone'])) < 10 || strlen(preg_replace('/\D+/', '', $values['phone'])) > 14) $editErrors['phone'] = 'Nomor telepon harus terdiri dari 10 sampai 14 angka.';
        if ($values['address_line'] === '' || mb_strlen($values['address_line']) > 2000) $editErrors['address_line'] = 'Alamat wajib diisi.';
        if (!$region) $editErrors['kode_wilayah'] = 'Pilih wilayah hingga kelurahan/desa.';
        elseif (!preg_match('/^[0-9]{5}$/', $region['postal_code'])) $editErrors['kode_wilayah'] = 'Kode pos wilayah belum tersedia.';
        if (mb_strlen($values['notes']) > 255) $editErrors['notes'] = 'Catatan maksimal 255 karakter.';
        if (!$editErrors && $isDefault && $action === 'request-default-edit-otp') {
            $code = (string)random_int(100000, 999999);
            try {
                if (!$sendAddressOtp($phone, $code)) $editErrors['form'] = 'OTP gagal dikirim. Periksa konfigurasi WhatsApp lalu coba lagi.';
                else {
                    $_SESSION['address_default_edit'] = ['id' => $id, 'user_id' => $userId, 'recipient_name' => $values['recipient_name'], 'phone' => $phone, 'address_line' => $values['address_line'], 'kode_wilayah' => $region['kode_wilayah'], 'city' => $region['city'], 'province' => $region['province'], 'postal_code' => $region['postal_code'], 'notes' => $values['notes'], 'code_hash' => hash_hmac('sha256', $code, (string)env('APP_KEY', session_id())), 'expires_at' => time() + 60, 'attempts' => 0];
                    $successMessage = 'OTP verifikasi perubahan alamat dikirim ke nomor baru.';
                }
            } catch (Throwable $exception) { error_log('Default address OTP delivery failed: ' . $exception->getMessage()); $editErrors['form'] = 'OTP gagal dikirim. Periksa konfigurasi WhatsApp lalu coba lagi.'; }
        } elseif (!$editErrors && !$isDefault && $action === 'update-nondefault') {
            $lockAddress = $pdo->prepare('SELECT id FROM addresses WHERE id=? AND user_id=? AND is_default=0 FOR UPDATE');
            $lockAddress->execute([$id, $userId]);
            if (!$lockAddress->fetch()) {
                $editErrors['form'] = 'Alamat tidak ditemukan atau statusnya telah berubah.';
                $_SESSION['address_edit_form'] = ['id' => $id, 'values' => $values, 'errors' => $editErrors];
            } else {
            $update = $pdo->prepare('UPDATE addresses SET kode_wilayah=?,recipient_name=?,phone=?,address_line=?,city=?,province=?,postal_code=?,notes=? WHERE id=? AND user_id=? AND is_default=0');
            $update->execute([$region['kode_wilayah'], $values['recipient_name'], $phone, $values['address_line'], $region['city'], $region['province'], $region['postal_code'], $values['notes'] !== '' ? $values['notes'] : null, $id, $userId]);
            $successMessage = 'Alamat berhasil diperbarui.';
            unset($_SESSION['address_edit_form']);
            }
        }
        if ($editErrors) $_SESSION['address_edit_form'] = ['id' => $id, 'values' => $values, 'errors' => $editErrors];
        elseif ($action === 'request-default-edit-otp') unset($_SESSION['address_edit_form']);
    } elseif ($action === 'verify-default-edit-otp') {
        $pending = $_SESSION['address_default_edit'] ?? null;
        if (!is_array($pending) || (int)$pending['user_id'] !== $userId) $errorMessage = 'Sesi verifikasi tidak ditemukan. Silakan mulai edit alamat default lagi.';
        elseif ((int)$pending['expires_at'] <= time()) { unset($_SESSION['address_default_edit']); $errorMessage = 'OTP kedaluwarsa. Kirim ulang dengan menyimpan perubahan kembali.'; }
        elseif ((int)$pending['attempts'] >= 5) { unset($_SESSION['address_default_edit']); $errorMessage = 'Batas percobaan OTP tercapai. Simpan kembali perubahan untuk meminta kode baru.'; }
        else {
            $code = preg_replace('/\D+/', '', (string)($_POST['otp'] ?? ''));
            $expected = hash_hmac('sha256', $code, (string)env('APP_KEY', session_id()));
            if (!preg_match('/^[0-9]{6}$/', $code) || !hash_equals((string)$pending['code_hash'], $expected)) {
                $_SESSION['address_default_edit']['attempts']++;
                $errorMessage = 'Kode OTP tidak sesuai.';
            } else {
                $pdo->beginTransaction();
                try {
                    $lockAddress = $pdo->prepare('SELECT id FROM addresses WHERE id=? AND user_id=? AND is_default=1 FOR UPDATE');
                    $lockAddress->execute([$pending['id'], $userId]);
                    if (!$lockAddress->fetch()) throw new RuntimeException('Alamat default tidak ditemukan atau sudah berubah.');
                    $update = $pdo->prepare('UPDATE addresses SET kode_wilayah=?,recipient_name=?,phone=?,address_line=?,city=?,province=?,postal_code=?,notes=? WHERE id=? AND user_id=? AND is_default=1');
                    $update->execute([$pending['kode_wilayah'], $pending['recipient_name'], $pending['phone'], $pending['address_line'], $pending['city'], $pending['province'], $pending['postal_code'], $pending['notes'] !== '' ? $pending['notes'] : null, $pending['id'], $userId]);
                    $pdo->prepare('UPDATE users SET phone=?,phone_verified_at=NOW() WHERE id=?')->execute([$pending['phone'], $userId]);
                    $pdo->commit();
                    unset($_SESSION['address_default_edit'], $_SESSION['address_edit_form']);
                    $successMessage = 'Alamat default dan nomor HP berhasil diperbarui setelah verifikasi.';
                } catch (Throwable $exception) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    error_log('Default address OTP update failed: ' . $exception->getMessage());
                    $errorMessage = $exception instanceof RuntimeException ? $exception->getMessage() : 'Perubahan gagal disimpan.';
                }
            }
        }
    } elseif ($action === 'resend-default-edit-otp') {
        $pending = $_SESSION['address_default_edit'] ?? null;
        if (!is_array($pending)) $errorMessage = 'Sesi verifikasi tidak ditemukan.';
        elseif ((int)$pending['expires_at'] > time()) $errorMessage = 'Tunggu hingga OTP saat ini kedaluwarsa.';
        else {
            $code = (string)random_int(100000, 999999);
            if ($sendAddressOtp((string)$pending['phone'], $code)) {
                $_SESSION['address_default_edit']['code_hash'] = hash_hmac('sha256', $code, (string)env('APP_KEY', session_id()));
                $_SESSION['address_default_edit']['expires_at'] = time() + 60;
                $_SESSION['address_default_edit']['attempts'] = 0;
                $successMessage = 'OTP baru berhasil dikirim.';
            } else $errorMessage = 'OTP gagal dikirim. Periksa konfigurasi WhatsApp lalu coba lagi.';
        }
    }
}

$query = $pdo->prepare('SELECT id,kode_wilayah,recipient_name,phone,address_line,city,province,postal_code,notes,is_default FROM addresses WHERE user_id=? ORDER BY is_default DESC,id ASC');
$query->execute([$userId]);
$addresses = $query->fetchAll(PDO::FETCH_ASSOC);
$defaultCount = count(array_filter($addresses, static fn($address) => (int)$address['is_default'] === 1));
$editState = $_SESSION['address_edit_form'] ?? null;
$editErrors = is_array($editState) ? ($editState['errors'] ?? []) : [];
$editValues = is_array($editState) ? ($editState['values'] ?? []) : [];
$pendingDefaultEdit = $_SESSION['address_default_edit'] ?? null;
$otpRemaining = is_array($pendingDefaultEdit) ? max(0, (int)$pendingDefaultEdit['expires_at'] - time()) : 0;
$maskPhone = static function (string $phone): string { return '+' . substr($phone, 0, 2) . str_repeat('•', max(0, strlen($phone) - 5)) . substr($phone, -3); };

require BASE_PATH . '/views/layouts/header.php';
?>
<h1>Alamat Saya</h1>
<?php if ($successMessage): ?><p class="address-notice success" role="status"><?= e($successMessage) ?></p><?php endif; ?>
<?php if ($errorMessage): ?><p class="address-notice error" role="alert"><?= e($errorMessage) ?></p><?php endif; ?>
<?php if ($defaultCount !== 1): ?><p class="address-notice error" role="alert">Akun ini belum memiliki tepat satu alamat default. Hubungi admin untuk memperbaiki data alamat.</p><?php endif; ?>

<div class="address-list">
<?php foreach ($addresses as $address): ?>
    <?php $isDefault = (int)$address['is_default'] === 1; ?>
    <article class="card address-card <?= $isDefault ? 'is-default' : '' ?>">
        <div class="address-heading"><h2><?= e($address['recipient_name']) ?></h2><?php if ($isDefault): ?><span class="default-badge">Alamat default</span><?php endif; ?></div>
        <p><?= e($address['phone']) ?></p><p><?= e($address['address_line']) ?></p>
        <p><?= e($address['city']) ?>, <?= e($address['province']) ?> <?= e($address['postal_code']) ?></p>
        <?php if (!empty($address['notes'])): ?><p class="address-notes">Catatan: <?= e($address['notes']) ?></p><?php endif; ?>
        <div class="address-actions">
            <button type="button" class="btn btn-outline" data-edit-address="<?= (int)$address['id'] ?>">Edit alamat</button>
            <?php if (!$isDefault): ?><form method="post" onsubmit="return confirm('Hapus alamat ini?')"><?= csrf_input() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$address['id'] ?>"><button class="btn btn-danger">Hapus</button></form><?php else: ?><small class="default-lock-note">Alamat default tidak dapat dihapus atau dipindahkan.</small><?php endif; ?>
        </div>
    </article>
<?php endforeach; ?>
</div>

<div class="address-add-row"><button type="button" class="btn" id="open-add-address">+ Tambah alamat</button></div>

<dialog class="address-dialog" id="add-address-dialog">
    <form method="post" class="form-grid address-dialog-form" id="add-address-form" novalidate>
        <div class="dialog-title"><h2>Tambah alamat</h2><button type="button" class="dialog-close" data-close-dialog aria-label="Tutup popup">×</button></div>
        <?= csrf_input() ?><input type="hidden" name="action" value="create">
        <label>Nama penerima<input name="recipient_name" maxlength="100" value="<?= e($values['recipient_name']) ?>" aria-describedby="add-error-recipient_name"><small class="field-error" id="add-error-recipient_name"><?= e($errors['recipient_name'] ?? '') ?></small></label>
        <label>Nomor telepon<input name="phone" inputmode="tel" value="<?= e($values['phone']) ?>" aria-describedby="add-error-phone"><small class="field-error" id="add-error-phone"><?= e($errors['phone'] ?? '') ?></small></label>
        <label>Alamat jalan, nomor rumah, RT/RW<textarea name="address_line" maxlength="2000" aria-describedby="add-error-address_line"><?= e($values['address_line']) ?></textarea><small class="field-error" id="add-error-address_line"><?= e($errors['address_line'] ?? '') ?></small></label>
        <?php if (!$regionOptions): ?><small class="field-error">Data referensi wilayah tidak dapat dimuat saat ini.</small><?php endif; ?>
        <label>Provinsi<select id="add-region-province"><option value="">Pilih provinsi</option><?php foreach ($regionOptions as $code => $item): ?><option value="<?= e($code) ?>"><?= e($item['name']) ?></option><?php endforeach; ?></select></label>
        <label>Kabupaten/Kota<select id="add-region-city" disabled><option value="">Pilih kabupaten/kota</option></select></label>
        <label>Kecamatan<select id="add-region-district" disabled><option value="">Pilih kecamatan</option></select></label>
        <label>Kelurahan/Desa<select id="add-region-village" name="kode_wilayah" disabled aria-describedby="add-error-kode_wilayah"><option value="">Pilih kelurahan/desa</option></select><small class="field-error" id="add-error-kode_wilayah"><?= e($errors['kode_wilayah'] ?? '') ?></small></label>
        <label>Kode pos<input id="add-region-postal" readonly placeholder="Otomatis dari kelurahan/desa"></label>
        <label>Catatan (opsional)<input name="notes" maxlength="255" value="<?= e($values['notes']) ?>" aria-describedby="add-error-notes"><small class="field-error" id="add-error-notes"><?= e($errors['notes'] ?? '') ?></small></label>
        <div class="dialog-actions"><button class="btn btn-outline" type="button" data-close-dialog>Batal</button><button class="btn" type="submit">Simpan alamat</button></div>
    </form>
</dialog>

<dialog class="address-dialog" id="edit-address-dialog">
    <form method="post" class="form-grid address-dialog-form" id="edit-address-form" novalidate>
        <div class="dialog-title"><h2>Edit alamat</h2><button type="button" class="dialog-close" data-close-dialog aria-label="Tutup popup">×</button></div>
        <?= csrf_input() ?><input type="hidden" name="action" id="edit-address-action" value="request-default-edit-otp"><input type="hidden" name="id" id="edit-address-id">
        <label>Nama penerima<input name="recipient_name" id="edit-recipient" maxlength="100" value="<?= e($editValues['recipient_name'] ?? '') ?>"><small class="field-error" id="edit-error-recipient_name"><?= e($editErrors['recipient_name'] ?? '') ?></small></label>
        <label>Nomor telepon<input name="phone" id="edit-phone" inputmode="tel" value="<?= e($editValues['phone'] ?? '') ?>"><small class="field-error" id="edit-error-phone"><?= e($editErrors['phone'] ?? '') ?></small></label>
        <label>Alamat jalan, nomor rumah, RT/RW<textarea name="address_line" id="edit-address-line" maxlength="2000"><?= e($editValues['address_line'] ?? '') ?></textarea><small class="field-error" id="edit-error-address_line"><?= e($editErrors['address_line'] ?? '') ?></small></label>
        <label>Provinsi<select id="edit-region-province"><option value="">Pilih provinsi</option><?php foreach ($regionOptions as $code => $item): ?><option value="<?= e($code) ?>"><?= e($item['name']) ?></option><?php endforeach; ?></select></label>
        <label>Kabupaten/Kota<select id="edit-region-city" disabled><option value="">Pilih kabupaten/kota</option></select></label>
        <label>Kecamatan<select id="edit-region-district" disabled><option value="">Pilih kecamatan</option></select></label>
        <label>Kelurahan/Desa<select id="edit-region-village" name="kode_wilayah" disabled><option value="">Pilih kelurahan/desa</option></select><small class="field-error" id="edit-error-kode_wilayah"><?= e($editErrors['kode_wilayah'] ?? '') ?></small></label>
        <label>Kode pos<input id="edit-region-postal" readonly></label>
        <label>Catatan (opsional)<input name="notes" id="edit-notes" maxlength="255" value="<?= e($editValues['notes'] ?? '') ?>"><small class="field-error" id="edit-error-notes"><?= e($editErrors['notes'] ?? '') ?></small></label>
        <p class="edit-otp-notice" id="edit-otp-notice" hidden>Perubahan alamat default perlu OTP ke nomor yang diisi. Alamat lain tidak perlu OTP.</p>
        <?php if (!empty($editErrors['form'])): ?><small class="field-error"><?= e($editErrors['form']) ?></small><?php endif; ?>
        <div class="dialog-actions"><button class="btn btn-outline" type="button" data-close-dialog>Batal</button><button class="btn" type="submit" id="edit-address-submit">Simpan perubahan</button></div>
    </form>
</dialog>

<?php if (is_array($pendingDefaultEdit)): ?>
<dialog class="address-dialog" id="address-otp-dialog">
    <section class="form-grid address-dialog-form">
        <div class="dialog-title"><h2>Verifikasi alamat default</h2></div>
        <p>OTP dikirim ke nomor baru <strong><?= e($maskPhone((string)$pendingDefaultEdit['phone'])) ?></strong>.</p>
        <p>Kode berlaku <strong><span id="address-otp-timer" data-seconds="<?= $otpRemaining ?>"><?= $otpRemaining ?></span> detik</strong>.</p>
        <form method="post" class="form-grid" id="address-otp-form"><?= csrf_input() ?><input type="hidden" name="action" value="verify-default-edit-otp"><input type="hidden" name="otp" id="address-otp-value"><label>Kode OTP<div class="otp-parts"><input id="address-otp-a" inputmode="numeric" maxlength="3" required><span>-</span><input id="address-otp-b" inputmode="numeric" maxlength="3" required></div><?php if ($errorMessage): ?><small class="field-error"><?= e($errorMessage) ?></small><?php endif; ?></label><button class="btn">Verifikasi dan perbarui alamat</button></form>
        <form method="post"><?= csrf_input() ?><input type="hidden" name="action" value="resend-default-edit-otp"><button class="btn" id="address-otp-resend" disabled>Kirim ulang OTP</button></form>
    </section>
</dialog>
<?php endif; ?>

<style>
.address-list{display:grid;gap:1rem}.address-card{margin:0}.address-card.is-default{border:2px solid #0f766e}.address-heading{display:flex;align-items:center;justify-content:space-between;gap:1rem}.address-heading h2{margin:0}.default-badge{background:#e6f4f1;color:#115e59;padding:.35rem .7rem;border-radius:999px;font-size:.8rem;font-weight:700}.address-actions{display:flex;align-items:center;gap:.75rem;flex-wrap:wrap}.default-lock-note,.address-notes{color:#64748b;font-size:.85rem}.address-add-row{display:flex;justify-content:center;margin:1.5rem 0}.address-dialog{width:min(680px,calc(100% - 24px));max-height:90vh;border:0;border-radius:18px;padding:0;box-shadow:0 24px 80px #18213644}.address-dialog::backdrop{background:#18213699;backdrop-filter:blur(2px)}.address-dialog[open]{display:block}.address-dialog-form{padding:1.25rem;max-height:90vh;overflow:auto}.dialog-title{display:flex;align-items:center;justify-content:space-between;gap:1rem}.dialog-title h2{margin:0}.dialog-close{font-size:1.5rem;border:0;background:transparent;cursor:pointer}.dialog-actions{display:flex;justify-content:flex-end}.field-error{display:block;color:#c62828;font-size:.75rem;line-height:1.35;margin-top:.25rem}.field-error:empty{display:none}.edit-otp-notice{font-size:.85rem;color:#475569}.otp-parts{display:flex;align-items:center;gap:.5rem;max-width:260px}.otp-parts input{text-align:center;letter-spacing:.25em}
</style>
<script>
(()=>{
const data=<?= json_encode($regionOptions, JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT) ?>;
function setupRegion(prefix, onSelected){const p=document.getElementById(prefix+'-region-province'),c=document.getElementById(prefix+'-region-city'),d=document.getElementById(prefix+'-region-district'),v=document.getElementById(prefix+'-region-village'),z=document.getElementById(prefix+'-region-postal');if(!p)return;const reset=(s,label)=>{s.replaceChildren(new Option(label,''));s.disabled=true};const fill=(s,items,label,value,labelOf)=>{reset(s,label);Object.entries(items||{}).forEach(([k,item])=>s.add(new Option(labelOf(item),value(k,item))));s.disabled=false};p.onchange=()=>{reset(c,'Pilih kabupaten/kota');reset(d,'Pilih kecamatan');reset(v,'Pilih kelurahan/desa');z.value='';if(p.value)fill(c,data[p.value].cities,'Pilih kabupaten/kota',k=>k,x=>x.name)};c.onchange=()=>{reset(d,'Pilih kecamatan');reset(v,'Pilih kelurahan/desa');z.value='';if(c.value)fill(d,data[p.value].cities[c.value].districts,'Pilih kecamatan',k=>k,x=>x.name)};d.onchange=()=>{reset(v,'Pilih kelurahan/desa');z.value='';if(d.value)fill(v,data[p.value].cities[c.value].districts[d.value].villages,'Pilih kelurahan/desa',(_,x)=>x.code,x=>x.name)};v.onchange=()=>{const x=data[p.value].cities[c.value].districts[d.value].villages.find(x=>x.code===v.value);z.value=x?.postal||'';onSelected?.(v.value)};return code=>{for(const [pc,po] of Object.entries(data))for(const [cc,co] of Object.entries(po.cities))for(const [dc,di] of Object.entries(co.districts))if(di.villages.some(x=>x.code===code)){p.value=pc;p.onchange();c.value=cc;c.onchange();d.value=dc;d.onchange();v.value=code;v.onchange();return}}}
const addDialog=document.getElementById('add-address-dialog');document.getElementById('open-add-address').onclick=()=>addDialog.showModal();document.querySelectorAll('[data-close-dialog]').forEach(b=>b.onclick=()=>b.closest('dialog').close());document.querySelectorAll('.address-dialog').forEach(d=>d.addEventListener('click',e=>{if(e.target===d&&d.id!=='address-otp-dialog')d.close()}));if(document.getElementById('address-otp-dialog'))document.getElementById('address-otp-dialog').showModal();
const addRegion=setupRegion('add');const wantedAdd=<?= json_encode($values['kode_wilayah'], JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT) ?>;if(<?= $showAddModal ? 'true' : 'false' ?>){addDialog.showModal();if(wantedAdd)addRegion?.(wantedAdd)}
const addresses=<?= json_encode(array_map(static fn($a)=>['id'=>(int)$a['id'],'name'=>$a['recipient_name'],'phone'=>$a['phone'],'line'=>$a['address_line'],'region'=>$a['kode_wilayah'],'notes'=>$a['notes'],'default'=>(int)$a['is_default']===1],$addresses),JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT) ?>;
const editDialog=document.getElementById('edit-address-dialog');let edited=null;const editRegion=setupRegion('edit',code=>{document.getElementById('edit-address-form').dataset.region=code});document.querySelectorAll('[data-edit-address]').forEach(button=>button.onclick=()=>{edited=addresses.find(a=>a.id===Number(button.dataset.editAddress));if(!edited)return;document.getElementById('edit-address-id').value=edited.id;document.getElementById('edit-recipient').value=edited.name;document.getElementById('edit-phone').value=edited.phone;document.getElementById('edit-address-line').value=edited.line;document.getElementById('edit-notes').value=edited.notes||'';document.getElementById('edit-otp-notice').hidden=!edited.default;editRegion?.(edited.region);editDialog.showModal()});
const editForm=document.getElementById('edit-address-form');const editAction=document.getElementById('edit-address-action');editForm.addEventListener('submit',e=>{const errors={};const name=document.getElementById('edit-recipient').value.trim(),phone=document.getElementById('edit-phone').value,line=document.getElementById('edit-address-line').value.trim(),region=editForm.dataset.region||'',notes=document.getElementById('edit-notes').value;const digits=phone.replace(/\D/g,'');if(!/^[\p{L}][\p{L} '\u2019-]*$/u.test(name)||(name.match(/\p{L}/gu)||[]).length<4)errors.recipient_name='Nama minimal 4 huruf dan tidak boleh mengandung angka.';if(digits.length<10||digits.length>14)errors.phone='Nomor telepon harus terdiri dari 10 sampai 14 angka.';if(!line||line.length>2000)errors.address_line='Alamat wajib diisi.';if(!region)errors.kode_wilayah='Pilih wilayah hingga kelurahan/desa.';if(notes.length>255)errors.notes='Catatan maksimal 255 karakter.';for(const key of ['recipient_name','phone','address_line','kode_wilayah','notes']){const node=document.getElementById('edit-error-'+key);if(node)node.textContent=errors[key]||''}if(Object.keys(errors).length){e.preventDefault();return}editAction.value=edited.default?'request-default-edit-otp':'update-nondefault';});
const editState=<?= json_encode(is_array($editState)?['id'=>(int)$editState['id'],'region'=>(string)($editValues['kode_wilayah']??''),'values'=>$editValues]:null,JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT) ?>;if(editState){edited=addresses.find(a=>a.id===editState.id);if(edited){document.getElementById('edit-address-id').value=edited.id;document.getElementById('edit-recipient').value=editState.values.recipient_name??edited.name;document.getElementById('edit-phone').value=editState.values.phone??edited.phone;document.getElementById('edit-address-line').value=editState.values.address_line??edited.line;document.getElementById('edit-notes').value=editState.values.notes??edited.notes??'';document.getElementById('edit-otp-notice').hidden=!edited.default;editRegion?.(editState.region||edited.region);editDialog.showModal()}}
const otpForm=document.getElementById('address-otp-form');if(otpForm){const a=document.getElementById('address-otp-a'),b=document.getElementById('address-otp-b'),v=document.getElementById('address-otp-value');const sync=()=>v.value=a.value+b.value;a.oninput=()=>{a.value=a.value.replace(/\D/g,'').slice(0,3);sync();if(a.value.length===3)b.focus()};b.oninput=()=>{b.value=b.value.replace(/\D/g,'').slice(0,3);sync()};const t=document.getElementById('address-otp-timer'),r=document.getElementById('address-otp-resend');let s=Number(t.dataset.seconds)||0;const tick=()=>{t.textContent=s;r.disabled=s>0;if(s-->0)setTimeout(tick,1000)};tick()}
})();
</script>
<?php require BASE_PATH . '/views/layouts/footer.php'; ?>