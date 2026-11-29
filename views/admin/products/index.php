<?php
$title = 'Manage Products';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);

        $stmt = $pdo->prepare('UPDATE products SET is_active = 0 WHERE id = ?');
        $stmt->execute([$id]);
        admin_log('Menonaktifkan produk', ['product_id' => $id]);
        flash('success', 'Produk berhasil dinonaktifkan.');

        redirect('/admin/products');
        exit;
    }
}

$q = trim($_GET['q'] ?? '');
$q = mb_substr($q, 0, 100);
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

$countStmt = $pdo->prepare('SELECT COUNT(*) total FROM products WHERE is_active = 1 AND (expired_date IS NULL OR expired_date>=CURDATE()) AND name LIKE ?');
$countStmt->execute(["%$q%"]);
$total = (int)$countStmt->fetch()['total'];
$totalPages = max(1, (int)ceil($total / $limit));

$stmt = $pdo->prepare("
    SELECT p.id,p.name,p.brand_id,p.category_id,p.price,p.stock,p.expired_date,p.is_active,b.name AS brand_name,c.name AS category_name
    FROM products p
    LEFT JOIN brands b ON b.id = p.brand_id
    LEFT JOIN categories c ON c.id = p.category_id
    WHERE p.is_active = 1 AND (p.expired_date IS NULL OR p.expired_date>=CURDATE()) AND p.name LIKE ?
    ORDER BY p.id DESC
    LIMIT ? OFFSET ?
");
$stmt->bindValue(1,"%$q%");$stmt->bindValue(2,$limit,PDO::PARAM_INT);$stmt->bindValue(3,$offset,PDO::PARAM_INT);$stmt->execute();
$products = $stmt->fetchAll();

require BASE_PATH . '/views/layouts/admin_header.php';
?>
<h1>Products</h1>
<div class="toolbar">
    <form method="get">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari produk...">
        <button class="btn">Cari</button>
    </form>
    <a class="btn" href="<?= e(BASE_URL) ?>/admin/products/create">Tambah Produk</a>
</div>

<table class="table admin-table">
    <thead>
        <tr>
            <th>ID</th>
            <th>Nama</th>
            <th>Brand</th>
            <th>Kategori</th>
            <th>Harga</th>
            <th>Stok</th>
            <th>Kadaluarsa</th>
            <th>Status</th>
            <th>Aksi</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($products as $product): ?>
            <tr>
                <td><?= (int)$product['id'] ?></td>
                <td><?= e($product['name']) ?></td>
                <td><?= e($product['brand_name']) ?></td>
                <td><?= e($product['category_name']?? 'Tanpa Kategori') ?></td>
                <td><?= rupiah($product['price']) ?></td>
                <td><?= (int)$product['stock'] ?></td>
                <td>
                    <?php if (!empty($product['expired_date'])): ?>
                        <?php if (strtotime($product['expired_date']) < strtotime(date('Y-m-d'))): ?>
                            <span class="badge badge-red">
                                Expired: <?= e(date('d-m-Y', strtotime($product['expired_date']))) ?>
                            </span>
                        <?php else: ?>
                            <span class="badge badge-green">
                                <?= e(date('d-m-Y', strtotime($product['expired_date']))) ?>
                            </span>
                        <?php endif; ?>
                    <?php else: ?>
                        -
                    <?php endif; ?>
                </td>
                <td><?= $product['is_active'] ? '<span class="badge badge-green">Aktif</span>' : '<span class="badge badge-red">Nonaktif</span>' ?></td>
                <td>
                    <a href="<?= e(BASE_URL) ?>/admin/products/edit?id=<?= (int)$product['id'] ?>">Edit</a> |
                    <a href="<?= e(BASE_URL) ?>/admin/products/stock?id=<?= (int)$product['id'] ?>">Stok</a> |
                    <a href="<?= e(BASE_URL) ?>/admin/products/gallery?id=<?= (int)$product['id'] ?>">Gallery</a>
                    
                    <form method="post" class="inline-form" style="display:inline-flex" onsubmit="return confirm('Nonaktifkan produk ini? Riwayat transaksi akan tetap tersimpan.');">
                        <?= csrf_input() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int)$product['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm">Nonaktifkan</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php pagination_links($page, $totalPages, '/admin/products', ['q'=>$q]); ?>

<?php require BASE_PATH . '/views/layouts/admin_footer.php'; ?>