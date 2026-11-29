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

        redirect(str_starts_with($_GET['url']??'','/head-admin')?'/head-admin/products':'/admin/products');
        exit;
    }
}

$brandId = max(0, (int)($_GET['brand'] ?? 0));
$categoryId = max(0, (int)($_GET['category'] ?? 0));
$q = trim($_GET['q'] ?? '');
$q = mb_substr($q, 0, 100);
$brandStmt = $pdo->query('SELECT b.id,b.name,b.description,COUNT(p.id) product_count FROM brands b LEFT JOIN products p ON p.brand_id=b.id AND p.is_active=1 AND (p.expired_date IS NULL OR p.expired_date>=CURDATE()) GROUP BY b.id,b.name,b.description ORDER BY b.name');
$brands = $brandStmt->fetchAll();
$selectedBrand = null;
$categories = [];
if ($brandId > 0) {
    $stmt = $pdo->prepare('SELECT id,name,description FROM brands WHERE id=?');
    $stmt->execute([$brandId]);
    $selectedBrand = $stmt->fetch();
    if ($selectedBrand) {
        $stmt = $pdo->prepare('SELECT c.id,c.name,COUNT(p.id) product_count FROM categories c LEFT JOIN products p ON p.category_id=c.id AND p.brand_id=? AND p.is_active=1 AND (p.expired_date IS NULL OR p.expired_date>=CURDATE()) GROUP BY c.id,c.name ORDER BY c.name');
        $stmt->execute([$brandId]);
        $categories = $stmt->fetchAll();
    }
}
$selectedCategory = null;
if ($categoryId > 0 && $brandId > 0) {
    $stmt = $pdo->prepare('SELECT id,name FROM categories WHERE id=?');
    $stmt->execute([$categoryId]);
    $selectedCategory = $stmt->fetch();
}
$where = 'p.is_active=1 AND (p.expired_date IS NULL OR p.expired_date>=CURDATE()) AND p.name LIKE ?';
$params = ["%$q%"];
if ($brandId > 0 && $selectedBrand) { $where .= ' AND brand_id=?'; $params[]=$brandId; }
if ($categoryId > 0 && $selectedCategory) { $where .= ' AND category_id=?'; $params[]=$categoryId; }
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

$countStmt = $pdo->prepare("SELECT COUNT(*) total FROM products p WHERE $where");
$countStmt->execute($params);
$total = (int)$countStmt->fetch()['total'];
$totalPages = max(1, (int)ceil($total / $limit));

$stmt = $pdo->prepare("
    SELECT p.id,p.name,p.brand_id,p.category_id,p.price,p.stock,p.expired_date,p.is_active,b.name AS brand_name,c.name AS category_name
    FROM products p
    LEFT JOIN brands b ON b.id = p.brand_id
    LEFT JOIN categories c ON c.id = p.category_id
    WHERE $where
    ORDER BY p.id DESC
    LIMIT ? OFFSET ?
");
$bindIndex=1;foreach($params as $value)$stmt->bindValue($bindIndex++,$value);$stmt->bindValue($bindIndex++,$limit,PDO::PARAM_INT);$stmt->bindValue($bindIndex,$offset,PDO::PARAM_INT);$stmt->execute();
$products = $stmt->fetchAll();

require BASE_PATH . '/views/layouts/admin_header.php';
?>
<div class="products-page-heading">
    <div>
        <?php if ($selectedBrand || $selectedCategory): ?><nav class="products-breadcrumb" aria-label="Lokasi katalog"><a href="<?= e(BASE_URL) ?>/<?= is_head_admin()&&str_starts_with($_GET['url']??'','/head-admin')?'head-admin/products':'admin/products' ?>">Semua brand</a><?php if ($selectedBrand): ?><span>›</span><a href="<?= e(BASE_URL) ?>/<?= is_head_admin()&&str_starts_with($_GET['url']??'','/head-admin')?'head-admin/products':'admin/products' ?>?brand=<?= $brandId ?>"><?= e($selectedBrand['name']) ?></a><?php endif; ?><?php if ($selectedCategory): ?><span>›</span><strong><?= e($selectedCategory['name']) ?></strong><?php endif; ?></nav><?php endif; ?>
        <h1><?= $selectedCategory ? e($selectedCategory['name']) : ($selectedBrand ? e($selectedBrand['name']) : 'Products') ?></h1>
        <p class="products-page-description"><?= $selectedCategory ? 'Daftar produk dalam kategori ini.' : ($selectedBrand ? 'Pilih kategori untuk melihat produk brand ini.' : 'Pilih brand untuk menelusuri katalog produk.') ?></p>
    </div>
    <a class="btn products-add-button" href="<?= e(BASE_URL) ?>/<?= is_head_admin() ? 'head-admin/product-create' : 'admin/products/create' ?>"><i class="fa-solid fa-plus"></i> Tambah Produk</a>
</div>
<div class="toolbar products-toolbar">
    <form method="get">
        <?php if ($brandId): ?><input type="hidden" name="brand" value="<?= $brandId ?>"><?php endif; ?>
        <?php if ($categoryId): ?><input type="hidden" name="category" value="<?= $categoryId ?>"><?php endif; ?>
        <label class="products-search-label" for="productSearch">Cari cepat</label>
        <input id="productSearch" type="text" name="q" value="<?= e($q) ?>" placeholder="Cari produk...">
        <button class="btn" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Cari</button>
    </form>
</div>

<?php if ($q === '' && !$selectedCategory): ?>
<section class="product-card-grid" aria-label="<?= $brandId ? 'Kategori' : 'Brand' ?>">
    <?php if (!$brandId): if ($brands): foreach ($brands as $brand): ?>
        <a class="card product-path-card" href="<?= e(BASE_URL) ?>/<?= is_head_admin()&&str_starts_with($_GET['url']??'','/head-admin')?'head-admin/products':'admin/products' ?>?brand=<?= (int)$brand['id'] ?>">
            <span class="product-path-icon"><i class="fa-solid fa-tag"></i></span><span class="product-path-copy"><strong><?= e($brand['name']) ?></strong><small><?= number_format((int)$brand['product_count']) ?> produk</small></span><i class="fa-solid fa-chevron-right product-path-arrow"></i>
        </a>
    <?php endforeach; else: ?><div class="product-empty-state"><i class="fa-solid fa-tags"></i><strong>Belum ada brand</strong><span>Head Admin dapat menambahkan brand dari menu Manajemen Brand.</span></div><?php endif; else: ?>
        <?php if ($categories): foreach ($categories as $category): ?>
            <a class="card product-path-card" href="<?= e(BASE_URL) ?>/<?= is_head_admin()&&str_starts_with($_GET['url']??'','/head-admin')?'head-admin/products':'admin/products' ?>?brand=<?= $brandId ?>&amp;category=<?= (int)$category['id'] ?>">
                <span class="product-path-icon"><i class="fa-solid fa-layer-group"></i></span><span class="product-path-copy"><strong><?= e($category['name']) ?></strong><small><?= number_format((int)$category['product_count']) ?> produk</small></span><i class="fa-solid fa-chevron-right product-path-arrow"></i>
            </a>
        <?php endforeach; else: ?><div class="product-empty-state"><i class="fa-solid fa-folder-open"></i><strong>Belum ada kategori untuk brand ini</strong><span>Kelola kategori dari menu Head Admin.</span></div><?php endif; ?>
    <?php endif; ?>
</section>
<?php endif; ?>

<?php if ($selectedCategory || $q !== ''): ?>

<div class="products-results-heading"><h2>Daftar produk</h2><span><?= number_format($total) ?> produk</span></div>
<div class="products-table-wrap">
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
                    <div class="product-row-actions">
                    <a href="<?= e(BASE_URL) ?>/<?= is_head_admin()&&str_starts_with($_GET['url']??'','/head-admin')?'head-admin/product-edit':'admin/products/edit' ?>?id=<?= (int)$product['id'] ?>">Edit</a>
                    <a href="<?= e(BASE_URL) ?>/<?= is_head_admin()&&str_starts_with($_GET['url']??'','/head-admin')?'head-admin/product-stock':'admin/products/stock' ?>?id=<?= (int)$product['id'] ?>">Stok</a>
                    <a href="<?= e(BASE_URL) ?>/<?= is_head_admin()&&str_starts_with($_GET['url']??'','/head-admin')?'head-admin/product-gallery':'admin/products/gallery' ?>?id=<?= (int)$product['id'] ?>">Galeri</a>
                    <form method="post" onsubmit="return confirm('Nonaktifkan produk ini? Riwayat transaksi akan tetap tersimpan.');">
                        <?= csrf_input() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int)$product['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm">Nonaktifkan</button>
                    </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>

<?php pagination_links($page, $totalPages, str_starts_with($_GET['url']??'','/head-admin')?'/head-admin/products':'/admin/products', ['q'=>$q,'brand'=>$brandId,'category'=>$categoryId]); ?>
<?php endif; ?>

<?php require BASE_PATH . '/views/layouts/admin_footer.php'; ?>