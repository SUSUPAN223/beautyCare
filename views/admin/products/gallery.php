<?php
use App\Services\UploadService;

$title = 'Kelola Gallery Produk';
require_admin();
$adminWorkspace = str_starts_with($_GET['url'] ?? '', '/head-admin') ? '/head-admin' : '/admin';
$galleryRoute = $adminWorkspace === '/head-admin' ? '/product-gallery' : '/products/gallery';

$productId = (int) ($_GET['id'] ?? 0);

$productStmt = $pdo->prepare('SELECT id,name FROM products WHERE id = ? LIMIT 1');
$productStmt->execute([$productId]);
$product = $productStmt->fetch();

if (!$product) {
    die('Produk tidak ditemukan.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'upload') {
        try {
            $images = UploadService::uploadMultipleImages($_FILES['gallery'] ?? [], UPLOAD_PRODUCT_DIR);
            if (!$images) throw new RuntimeException('Pilih setidaknya satu gambar.');
            if (is_head_admin()) {
                $pdo->beginTransaction();
                try {
                    foreach ($images as $img) {
                        $pdo->prepare('INSERT INTO product_images(product_id,image,is_primary) VALUES(?,?,0)')->execute([$productId, $img]);
                    }
                    $pdo->commit();
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    foreach ($images as $img) delete_file_if_exists(UPLOAD_PRODUCT_DIR . $img);
                    throw $e;
                }
                admin_log('Upload gallery product', ['product_id'=>$productId,'count'=>count($images)]);
                flash('success', 'Gallery berhasil ditambahkan.');
            } else {
                $stmt = $pdo->prepare("INSERT INTO product_change_requests(product_id,request_type,payload,requested_by) VALUES(?,'gallery_upload',?,?)");
                $stmt->execute([$productId, json_encode(['images'=>$images], JSON_THROW_ON_ERROR), current_user_id()]);
                admin_log('Mengajukan upload gallery produk', ['request_id'=>(int)$pdo->lastInsertId(),'product_id'=>$productId,'count'=>count($images)]);
                flash('success', 'Pengajuan upload gallery dikirim dan menunggu persetujuan Head Admin.');
                $gallery = [];
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if (!empty($images) && !is_head_admin()) {
                foreach ($images as $img) delete_file_if_exists(UPLOAD_PRODUCT_DIR . $img);
            }
            error_log('Gallery upload failed: ' . $e->getMessage());
            flash('error', $e instanceof RuntimeException ? $e->getMessage() : 'Gallery gagal diunggah.');
        }
        redirect($adminWorkspace . $galleryRoute . '?id=' . $productId);
    }

    if ($action === 'delete-image') {
        if (!is_head_admin()) { http_response_code(403); exit('Hanya Head Admin yang dapat menghapus gambar galeri.'); }
        $imageId = (int) ($_POST['image_id'] ?? 0);
        $imgStmt = $pdo->prepare('SELECT id,image,is_primary FROM product_images WHERE id = ? AND product_id = ? LIMIT 1');
        $imgStmt->execute([$imageId, $productId]);
        $img = $imgStmt->fetch();

        if ($img) {
            delete_file_if_exists(UPLOAD_PRODUCT_DIR . $img['image']);
            $pdo->prepare('DELETE FROM product_images WHERE id = ?')->execute([$imageId]);
            admin_log('Delete gallery image', ['product_id' => $productId, 'image_id' => $imageId]);
            flash('success', 'Gambar gallery dihapus.');
        }

        redirect($adminWorkspace . $galleryRoute . '?id=' . $productId);
    }

    if ($action === 'make-primary') {
        if (!is_head_admin()) { http_response_code(403); exit('Hanya Head Admin yang dapat mengubah gambar utama.'); }
        $imageId = (int) ($_POST['image_id'] ?? 0);
        $pdo->prepare('UPDATE product_images SET is_primary = 0 WHERE product_id = ?')->execute([$productId]);
        $pdo->prepare('UPDATE product_images SET is_primary = 1 WHERE id = ? AND product_id = ?')->execute([$imageId, $productId]);
        admin_log('Set primary gallery image', ['product_id' => $productId, 'image_id' => $imageId]);
        flash('success', 'Primary image diperbarui.');
        redirect($adminWorkspace . $galleryRoute . '?id=' . $productId);
    }
}

if (!isset($gallery)) {
    $galleryStmt = $pdo->prepare('SELECT id,image,is_primary FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, id ASC');
    $galleryStmt->execute([$productId]);
    $gallery = $galleryStmt->fetchAll();
}

require BASE_PATH . '/views/layouts/' . ($adminWorkspace === '/head-admin' ? 'head_admin_header.php' : 'admin_header.php');
?>
<h1>Gallery Produk - <?= e($product['name']) ?></h1>

<div class="card">
    <form method="post" enctype="multipart/form-data" class="form-grid">
        <?= csrf_input() ?>
        <input type="hidden" name="action" value="upload">
        <label>Upload Gallery
            <input type="file" name="gallery[]" multiple accept=".jpg,.jpeg,.png,.webp" required>
        </label>
        <button class="btn">Upload Gallery</button>
    </form>
</div>

<div class="grid products-grid">
    <?php foreach ($gallery as $img): ?>
        <div class="card">
            <img class="product-thumb" loading="lazy" decoding="async" src="<?= e(BASE_URL) ?>/uploads/products/<?= e($img['image']) ?>" alt="gallery" width="320" height="240">
            <p><?= $img['is_primary'] ? '<strong>Primary</strong>' : 'Gallery' ?></p>
            <div class="inline-form">
                <?php if (is_head_admin()): ?><form method="post">
                    <?= csrf_input() ?>
                    <input type="hidden" name="action" value="make-primary">
                    <input type="hidden" name="image_id" value="<?= (int)$img['id'] ?>">
                    <button class="btn btn-sm">Jadikan Primary</button>
                </form>

                <form method="post">
                    <?= csrf_input() ?>
                    <input type="hidden" name="action" value="delete-image">
                    <input type="hidden" name="image_id" value="<?= (int)$img['id'] ?>">
                    <button class="btn btn-danger btn-sm" data-confirm="Hapus gambar ini?">Hapus</button>
                </form><?php else: ?><small>Hapus gambar dan ubah gambar utama hanya dapat dilakukan Head Admin.</small><?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php require BASE_PATH . '/views/layouts/' . ($adminWorkspace === '/head-admin' ? 'head_admin_footer.php' : 'admin_footer.php'); ?>