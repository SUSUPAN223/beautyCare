<?php
$title='Manajemen Kategori';require_head_admin();
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();$action=$_POST['action']??'';$id=(int)($_POST['id']??0);$name=trim($_POST['name']??'');
    if($action!=='delete'&&$name===''){flash('error','Nama kategori wajib diisi.');redirect('/head-admin/categories');}
    try{
        if($action==='create'){$pdo->prepare('INSERT INTO categories(name) VALUES(?)')->execute([$name]);admin_log('Menambahkan kategori',['name'=>$name]);}
        elseif($action==='update'&&$id>0){$pdo->prepare('UPDATE categories SET name=? WHERE id=?')->execute([$name,$id]);admin_log('Mengubah kategori',['id'=>$id,'name'=>$name]);}
        elseif($action==='delete'&&$id>0){$pdo->beginTransaction();$pdo->prepare('UPDATE products SET category_id=NULL WHERE category_id=?')->execute([$id]);$pdo->prepare('DELETE FROM categories WHERE id=?')->execute([$id]);$pdo->commit();admin_log('Menghapus kategori',['id'=>$id]);}
        else throw new RuntimeException('Aksi kategori tidak valid.');
        flash('success','Perubahan kategori berhasil disimpan.');
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();error_log('Category management failed: '.$e->getMessage());flash('error',$e instanceof RuntimeException?$e->getMessage():'Kategori tidak dapat diubah.');}
    redirect('/head-admin/categories');
}
$categories=$pdo->query('SELECT id,name FROM categories ORDER BY name')->fetchAll();
require BASE_PATH.'/views/layouts/head_admin_header.php';
?>
<div class="exec-page-heading"><div><p class="exec-eyebrow">OTORITAS HEAD ADMIN</p><h1>Manajemen Kategori</h1><p class="exec-muted">Kategori hanya dapat dibuat dan dikelola oleh Head Admin.</p></div></div>
<section class="exec-panel"><form method="post" class="exec-master-form"><?= csrf_input() ?><input type="hidden" name="action" value="create"><label>Nama kategori<input name="name" maxlength="100" required></label><button class="exec-primary-button">Tambah kategori</button></form></section>
<section class="exec-panel"><div class="exec-table-wrap"><table class="exec-data-table"><thead><tr><th>Kategori</th><th>Aksi</th></tr></thead><tbody><?php foreach($categories as $category): ?><tr><td><strong><?= e($category['name']) ?></strong></td><td><form method="post" class="exec-inline-form"><?= csrf_input() ?><input type="hidden" name="id" value="<?= (int)$category['id'] ?>"><input name="name" value="<?= e($category['name']) ?>" required><button class="exec-secondary-button" name="action" value="update">Simpan</button><button class="exec-secondary-button" name="action" value="delete" onclick="return confirm('Hapus kategori ini? Produk akan menjadi tanpa kategori.')">Hapus</button></form></td></tr><?php endforeach; ?><?php if(!$categories): ?><tr><td colspan="2" class="exec-table-empty">Belum ada kategori.</td></tr><?php endif; ?></tbody></table></div></section>
<?php require BASE_PATH.'/views/layouts/head_admin_footer.php'; ?>