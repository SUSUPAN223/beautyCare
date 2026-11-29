<?php
$title = 'Catalog';
$q = mb_substr(trim($_GET['q'] ?? ''), 0, 100);
$brand = (int)($_GET['brand'] ?? 0);
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 12;
$brands = $pdo->query('SELECT id,name FROM brands ORDER BY name ASC')->fetchAll();
$result = (new \App\Models\Product($pdo))->paginate($q, $brand, $page, $limit);
$products = $result['data'];
$total = $result['total'];
$totalPages = $result['pages'];

require BASE_PATH . '/views/layouts/header.php';
?>
<h1>Catalog</h1>
<form class="card search-bar" method="get" action="<?= e(BASE_URL) ?>/catalog">
    <input type="text" name="q" placeholder="Cari produk..." value="<?= e($q) ?>">
    <select name="brand">
        <option value="0">Semua Brand</option>
        <?php foreach ($brands as $b): ?>
            <option value="<?= (int)$b['id'] ?>" <?= $brand === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn">Search</button>
</form>

<div class="grid products-grid">
    <?php foreach ($products as $product): ?>
        <article class="card product-card">
            <?php if ($product['image']): ?>
                <img class="product-thumb" loading="lazy" decoding="async" width="320" height="240" src="<?= e(BASE_URL) ?>/uploads/products/<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>">
            <?php else: ?>
                <img class="product-thumb" loading="lazy" decoding="async" src="<?= e(BASE_URL) ?>/assets/img/1.jpg" alt="<?= e($product['name']) ?>">
            <?php endif; ?>
            <h3><?= e($product['name']) ?></h3>
            <p class="product-brand"><?= e($product['brand_name']) ?></p>
            <p class="product-desc"><?= e(mb_strimwidth(strip_tags($product['description']), 0, 80, '...')) ?></p>
            <strong class="product-price"><?= rupiah($product['price']) ?></strong>
            <div class="product-action">
                <a class="btn btn-outline product-link" href="<?= e(BASE_URL) ?>/product?slug=<?= e($product['slug']) ?>">Detail</a>
            </div>
        </article>
    <?php endforeach; ?>
</div>

<?php pagination_links($page, $totalPages, '/catalog', ['q'=>$q,'brand'=>$brand]); ?>
<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
