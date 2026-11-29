<?php
$title = 'Manajemen Admin';
require_head_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    try {
        if ($action === 'create') {
            $name=trim($_POST['name']??'');$email=trim($_POST['email']??'');$phone=trim($_POST['phone']??'');$password=$_POST['password']??'';
            if($name===''||mb_strlen($name)>100||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)<10||strlen($password)>4096) throw new RuntimeException('Nama/email tidak valid atau password kurang dari 10 karakter.');
            $stmt=$pdo->prepare("INSERT INTO users(name,email,phone,password,role,is_active) VALUES(?,?,?,?, 'admin',1)");
            $stmt->execute([$name,$email,$phone!==''?$phone:null,password_hash($password,PASSWORD_DEFAULT)]);
            admin_log('Mendaftarkan admin',['user_id'=>(int)$pdo->lastInsertId(),'email'=>$email]);flash('success','Akun admin berhasil dibuat.');
        } elseif ($action === 'update' && $id>0) {
            $name=trim($_POST['name']??'');$email=trim($_POST['email']??'');$phone=trim($_POST['phone']??'');
            if($name===''||mb_strlen($name)>100||!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Nama atau email tidak valid.');
            $stmt=$pdo->prepare("UPDATE users SET name=?,email=?,phone=?,is_active=? WHERE id=? AND role='admin'");$stmt->execute([$name,$email,$phone!==''?$phone:null,isset($_POST['is_active'])?1:0,$id]);
            if(!$stmt->rowCount()){ $check=$pdo->prepare("SELECT id FROM users WHERE id=? AND role='admin'");$check->execute([$id]);if(!$check->fetch())throw new RuntimeException('Akun admin tidak ditemukan.'); }
            admin_log('Mengubah akun admin',['user_id'=>$id,'is_active'=>isset($_POST['is_active'])?1:0]);flash('success','Informasi admin berhasil diperbarui.');
            $resetPassword=$_POST['reset_password']??'';
            if($resetPassword!==''){
                if(strlen($resetPassword)<10||strlen($resetPassword)>4096)throw new RuntimeException('Password reset minimal 10 karakter.');
                $pdo->prepare("UPDATE users SET password=? WHERE id=? AND role='admin'")->execute([password_hash($resetPassword,PASSWORD_DEFAULT),$id]);
                admin_log('Reset password admin',['user_id'=>$id]);
                flash('success','Informasi admin dan password berhasil diperbarui.');
                unset($_POST['password']);
            }
        } elseif ($action === 'password' && $id>0) {
            $password=$_POST['password']??'';if(strlen($password)<10||strlen($password)>4096)throw new RuntimeException('Password minimal 10 karakter.');
            $stmt=$pdo->prepare("UPDATE users SET password=? WHERE id=? AND role='admin'");$stmt->execute([password_hash($password,PASSWORD_DEFAULT),$id]);
            $check=$pdo->prepare("SELECT id FROM users WHERE id=? AND role='admin'");$check->execute([$id]);if(!$check->fetch())throw new RuntimeException('Akun admin tidak ditemukan.');
            admin_log('Reset password admin',['user_id'=>$id]);flash('success','Password admin berhasil direset.');
        } elseif ($action === 'delete' && $id>0) {
            $pdo->beginTransaction();
            $exists=$pdo->prepare("SELECT id FROM users WHERE id=? AND role='admin' FOR UPDATE");$exists->execute([$id]);if(!$exists->fetch())throw new RuntimeException('Akun admin tidak ditemukan.');
            $audit=$pdo->prepare('SELECT 1 FROM admin_logs WHERE admin_id=? LIMIT 1');$audit->execute([$id]);if($audit->fetch())throw new RuntimeException('Admin ini memiliki riwayat audit, sehingga tidak dapat dihapus. Nonaktifkan akun sebagai gantinya.');
            admin_log('Menghapus akun admin',['user_id'=>$id]);
            $stmt=$pdo->prepare("DELETE FROM users WHERE id=? AND role='admin'");$stmt->execute([$id]);
            if($stmt->rowCount()!==1)throw new RuntimeException('Akun admin tidak ditemukan atau tidak dapat dihapus.');
            $pdo->commit();
            flash('success','Akun admin berhasil dihapus.');
        } else throw new RuntimeException('Aksi tidak diizinkan.');
    } catch(PDOException $e) {
        if($pdo->inTransaction())$pdo->rollBack();
        error_log('Admin account management failed: '.$e->getMessage());flash('error',(string)$e->getCode()==='23000'?'Email sudah digunakan atau akun memiliki catatan audit.':'Perubahan akun gagal disimpan.');
    } catch(Throwable $e) { if($pdo->inTransaction())$pdo->rollBack();error_log('Admin account operation failed: '.$e->getMessage());flash('error',$e instanceof RuntimeException?$e->getMessage():'Perubahan akun gagal disimpan.'); }
    redirect('/head-admin/accounts');
}
$page=max(1,(int)($_GET['page']??1));$limit=25;$total=(int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();$pages=max(1,(int)ceil($total/$limit));$page=min($page,$pages);
$stmt=$pdo->prepare("SELECT id,name,email,phone,is_active,created_at FROM users WHERE role='admin' ORDER BY id DESC LIMIT ? OFFSET ?");$stmt->bindValue(1,$limit,PDO::PARAM_INT);$stmt->bindValue(2,($page-1)*$limit,PDO::PARAM_INT);$stmt->execute();$admins=$stmt->fetchAll();
require BASE_PATH.'/views/layouts/head_admin_header.php';
?>
<div class="exec-page-heading"><div><p class="exec-eyebrow">AKSES OPERASIONAL</p><h1>Manajemen Admin</h1><p class="exec-muted">Kelola akun admin toko. Hak Head Admin tidak dapat dibuat atau diubah dari halaman ini.</p></div><button class="exec-primary-button" type="button" data-open-create><i class="fa-solid fa-plus"></i> Tambah Admin</button></div>
<section class="exec-panel"><div class="exec-panel-heading"><div><span class="exec-section-icon"><i class="fa-solid fa-users-gear"></i></span><div><h2>Admin operasional</h2><p><?= number_format($total) ?> akun admin</p></div></div></div>
<div class="exec-admin-list"><?php foreach($admins as $admin): ?><article class="exec-admin-row"><span class="exec-admin-avatar"><?= e(mb_strtoupper(mb_substr($admin['name'],0,1))) ?></span><div class="exec-admin-person"><strong><?= e($admin['name']) ?></strong><span><?= e($admin['email']) ?><?= $admin['phone']?' · '.e($admin['phone']):'' ?></span></div><span class="exec-status-pill <?= (int)$admin['is_active']===1?'is-active':'is-inactive' ?>"><?= (int)$admin['is_active']===1?'Aktif':'Nonaktif' ?></span><button type="button" class="exec-icon-button" data-edit-admin='<?= e(json_encode(['id'=>(int)$admin['id'],'name'=>$admin['name'],'email'=>$admin['email'],'phone'=>$admin['phone'],'active'=>(int)$admin['is_active']],JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_TAG|JSON_HEX_AMP)) ?>' aria-label="Edit <?= e($admin['name']) ?>"><i class="fa-solid fa-pen"></i></button><form method="post" class="exec-delete-form" onsubmit="return confirm('Hapus akun admin ini? Akun yang memiliki riwayat audit tidak dapat dihapus.');"><?= csrf_input() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$admin['id'] ?>"><button class="exec-icon-button danger" type="submit" aria-label="Hapus <?= e($admin['name']) ?>"><i class="fa-solid fa-trash-can"></i></button></form></article><?php endforeach; ?><?php if(!$admins): ?><p class="exec-empty">Belum ada akun admin.</p><?php endif; ?></div>
<?php pagination_links($page,$pages,'/head-admin/accounts'); ?></section>

<dialog class="exec-modal" id="adminModal"><form method="post" class="exec-modal-form"><div class="exec-modal-head"><div><p class="exec-eyebrow">AKUN OPERASIONAL</p><h2 id="adminModalTitle">Tambah Admin</h2></div><button class="exec-icon-button" type="button" data-close aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button></div><?= csrf_input() ?><input type="hidden" name="action" id="adminAction" value="create"><input type="hidden" name="id" id="adminId"><div class="exec-modal-body"><label>Nama<input name="name" id="adminName" maxlength="100" required></label><label>Email<input type="email" name="email" id="adminEmail" required></label><label>No. HP<input name="phone" id="adminPhone" maxlength="30"></label><label class="exec-active-toggle"><input type="checkbox" name="is_active" id="adminActive" checked><span>Aktif</span></label><label id="adminPasswordField">Password<input type="password" name="password" id="adminPassword" minlength="10" maxlength="4096"><small>Password minimal 10 karakter.</small></label><label id="adminResetField" hidden>Reset password<input type="password" name="reset_password" id="adminResetPassword" minlength="10" maxlength="4096" placeholder="Kosongkan jika tidak reset"><small>Jika diisi, password admin akan direset.</small></label></div><div class="exec-modal-actions"><button type="button" class="exec-secondary-button" data-close>Batal</button><button class="exec-primary-button" type="submit">Simpan</button></div></form></dialog>
<script>
(()=>{const modal=document.getElementById('adminModal'),action=document.getElementById('adminAction'),id=document.getElementById('adminId'),name=document.getElementById('adminName'),email=document.getElementById('adminEmail'),phone=document.getElementById('adminPhone'),active=document.getElementById('adminActive'),password=document.getElementById('adminPassword'),passwordField=document.getElementById('adminPasswordField'),resetField=document.getElementById('adminResetField'),resetPassword=document.getElementById('adminResetPassword'),title=document.getElementById('adminModalTitle');document.querySelector('[data-open-create]').addEventListener('click',()=>{action.value='create';id.value='';title.textContent='Tambah Admin';name.value='';email.value='';phone.value='';active.checked=true;password.required=true;passwordField.hidden=false;resetField.hidden=true;password.value='';resetPassword.value='';modal.showModal();});document.querySelectorAll('[data-edit-admin]').forEach(button=>button.addEventListener('click',()=>{const data=JSON.parse(button.dataset.editAdmin);action.value='update';id.value=data.id;title.textContent='Edit Admin';name.value=data.name;email.value=data.email;phone.value=data.phone||'';active.checked=data.active===1;password.required=false;passwordField.hidden=true;resetField.hidden=false;password.value='';resetPassword.value='';modal.showModal();}));modal.querySelectorAll('[data-close]').forEach(button=>button.addEventListener('click',()=>modal.close()));modal.addEventListener('click',event=>{if(event.target===modal)modal.close();});})();
</script>
<?php require BASE_PATH.'/views/layouts/head_admin_footer.php'; ?>