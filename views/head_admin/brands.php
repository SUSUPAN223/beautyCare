<?php
$title='Manajemen Brand';require_head_admin();
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();$action=$_POST['action']??'';$id=(int)($_POST['id']??0);$name=trim($_POST['name']??'');$description=trim($_POST['description']??'');
    if($name===''){flash('error','Nama brand wajib diisi.');redirect('/head-admin/brands');}
    try{
        if($action==='create'){$pdo->prepare('INSERT INTO brands(name,description) VALUES(?,?)')->execute([$name,$description]);admin_log('Menambahkan brand',['name'=>$name]);}
        elseif($action==='update'&&$id>0){$pdo->prepare('UPDATE brands SET name=?,description=? WHERE id=?')->execute([$name,$description,$id]);admin_log('Mengubah brand',['brand_id'=>$id,'name'=>$name]);}
        elseif($action==='delete'&&$id>0){$pdo->prepare('DELETE FROM brands WHERE id=?')->execute([$id]);admin_log('Menghapus brand',['brand_id'=>$id]);}
        else throw new RuntimeException('Aksi brand tidak valid.');
        flash('success','Perubahan brand berhasil disimpan.');
    }catch(Throwable $e){error_log('Brand management failed: '.$e->getMessage());flash('error',$e instanceof RuntimeException?$e->getMessage():'Brand tidak dapat diubah karena masih digunakan.');}
    redirect('/head-admin/brands');
}
$brands=$pdo->query('SELECT id,name,description FROM brands ORDER BY name')->fetchAll();
require BASE_PATH.'/views/layouts/head_admin_header.php';
?>
<div class="exec-page-heading"><div><p class="exec-eyebrow">OTORITAS HEAD ADMIN</p><h1>Manajemen Brand</h1><p class="exec-muted">Brand hanya dapat dibuat dan dikelola oleh Head Admin.</p></div></div>
<section class="exec-panel"><form method="post" class="exec-master-form"><?= csrf_input() ?><input type="hidden" name="action" value="create"><label>Nama brand<input name="name" maxlength="100" required></label><label>Deskripsi<textarea name="description" rows="2"></textarea></label><button class="exec-primary-button">Tambah brand</button></form></section>
<section class="exec-panel"><div class="exec-table-wrap"><table class="exec-data-table"><thead><tr><th>Brand</th><th>Deskripsi</th><th>Aksi</th></tr></thead><tbody><?php foreach($brands as $brand): ?><tr><td><strong><?= e($brand['name']) ?></strong></td><td><?= e($brand['description']) ?></td><td><form method="post" class="exec-inline-form"><?= csrf_input() ?><input type="hidden" name="id" value="<?= (int)$brand['id'] ?>"><input name="name" value="<?= e($brand['name']) ?>" required><input name="description" value="<?= e($brand['description']) ?>"><button class="exec-secondary-button" name="action" value="update">Simpan</button><button class="exec-secondary-button" name="action" value="delete" onclick="return confirm('Hapus brand ini?')">Hapus</button></form></td></tr><?php endforeach; ?><?php if(!$brands): ?><tr><td colspan="3" class="exec-table-empty">Belum ada brand.</td></tr><?php endif; ?></tbody></table></div></section>
<?php require BASE_PATH.'/views/layouts/head_admin_footer.php'; ?>