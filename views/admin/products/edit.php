<?php
use App\Services\UploadService;
$title = 'Edit Produk';
require_admin();
$adminWorkspace = str_starts_with($_GET['url'] ?? '', '/head-admin') ? '/head-admin' : '/admin';
$editRoute = $adminWorkspace === '/head-admin' ? '/product-edit' : '/products/edit';
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT id,name,brand_id,category_id,description,price,stock,expired_date,sku,image,is_active FROM products WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$product = $stmt->fetch();
if (!$product) die('Produk tidak ditemukan.');
$brands = $pdo->query('SELECT id,name FROM brands ORDER BY name ASC')->fetchAll();
$categories = $pdo->query('SELECT id,name FROM categories ORDER BY name ASC')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $brandId = (int)$_POST['brand_id'];
    $categoryId = (int)$_POST['category_id'];
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = (float)$_POST['price'];
    $stock = (int)$_POST['stock'];
    $expireDate = !empty($_POST['expired_date']) ? $_POST['expired_date'] : null;
    $sku = trim($_POST['sku'] ?? '');
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    $image = $product['image'];

    try {
        $newImage = UploadService::uploadImage($_FILES['image'] ?? [], UPLOAD_PRODUCT_DIR);
        if ($newImage) $image = $newImage;
    } catch (Throwable $e) {
        error_log('Product image upload failed: ' . $e->getMessage());
        flash('error', $e instanceof RuntimeException ? $e->getMessage() : 'Gambar produk gagal diunggah.');
        redirect($adminWorkspace . $editRoute . '?id=' . $id);
    }

    $update = $pdo->prepare('
        UPDATE products 
        SET brand_id=?, category_id=?, name=?, description=?, price=?, stock=?, expired_date=?, sku=?, image=?, is_active=? 
        WHERE id=?
    ');

    $update->execute([
        $brandId,
        $categoryId,
        $name,
        $description,
        $price,
        $stock,
        $expireDate,
        $sku,
        $image,
        $isActive,
        $id
    ]);

    admin_log('Mengupdate produk', ['product_id' => $id, 'name' => $name, 'description' => $description]);
    flash('success', 'Produk berhasil diperbarui.');
    redirect($adminWorkspace . '/products');
}

require BASE_PATH . '/views/layouts/' . ($adminWorkspace === '/head-admin' ? 'head_admin_header.php' : 'admin_header.php');
?>
<h1>Edit Produk</h1>
<form method="post" enctype="multipart/form-data" class="card form-grid">
    <?= csrf_input() ?>
    <label>Brand<select name="brand_id" required><?php foreach ($brands as $b): ?><option value="<?= (int)$b['id'] ?>" <?= (int)$product['brand_id'] === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option><?php endforeach; ?></select></label>
    <label>Kategori<select name="category_id" required><?php foreach ($categories as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$product['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></label>
    <label>Nama Produk<input type="text" name="name" value="<?= e($product['name']) ?>" required></label>
    <label>SKU<input type="text" name="sku" value="<?= e($product['sku']) ?>"></label>
    <label>Harga
        <input type="number" name="price" value="<?= e($product['price']) ?>" required>
    </label>

    <label>Stok
        <input type="number" name="stock" value="<?= e($product['stock']) ?>" required>
    </label>

    <label>Tanggal Kadaluarsa
        <input type="date" name="expired_date" value="<?= e($product['expired_date'] ?? '') ?>">
    </label>

    <label>Deskripsi
        <textarea name="description" required><?= e($product['description']) ?></textarea>
    </label>
    <label>Gambar Baru<input type="file" name="image" accept=".jpg,.jpeg,.png,.webp"></label>
    <label><input type="checkbox" name="is_active" <?= $product['is_active'] ? 'checked' : '' ?>> Aktif</label>
    <button class="btn">Update</button>
</form>
<?php require BASE_PATH . '/views/layouts/' . ($adminWorkspace === '/head-admin' ? 'head_admin_footer.php' : 'admin_footer.php'); ?>
