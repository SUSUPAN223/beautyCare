<?php
$title = 'Dashboard';
require_head_admin();

$sales = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status='paid'")->fetchColumn();
$ordersTotal = (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$pendingPayments = (int)$pdo->query("SELECT COUNT(*) FROM payment_confirmations WHERE verification_status='pending'")->fetchColumn();
$statusLabels = [
    'new' => ['Baru', 'Pesanan baru menunggu diproses.'],
    'processed' => ['Diproses', 'Pesanan sedang disiapkan.'],
    'shipped' => ['Dikirim', 'Pesanan sudah diserahkan ke kurir.'],
    'in_transit' => ['Dalam perjalanan', 'Pesanan sedang menuju pelanggan.'],
    'completed' => ['Selesai', 'Pesanan telah selesai.'],
    'cancelled' => ['Dibatalkan', 'Pesanan dibatalkan.'],
];
$statusRows = $pdo->query('SELECT order_status,COUNT(*) AS total FROM orders GROUP BY order_status')->fetchAll();
$statusCounts = array_fill_keys(array_keys($statusLabels), 0);
foreach ($statusRows as $row) {
    if (isset($statusCounts[$row['order_status']])) $statusCounts[$row['order_status']] = (int)$row['total'];
}
$lowStock = $pdo->query('SELECT id,name,stock FROM products WHERE is_active=1 AND stock<50 ORDER BY stock ASC,name ASC LIMIT 100')->fetchAll();
$monthlyRows = $pdo->query("SELECT DATE_FORMAT(created_at,'%Y-%m') AS month,COALESCE(SUM(total),0) AS revenue,COUNT(*) AS orders FROM orders WHERE payment_status='paid' AND created_at>=DATE_SUB(CURRENT_DATE,INTERVAL 11 MONTH) GROUP BY DATE_FORMAT(created_at,'%Y-%m') ORDER BY month ASC")->fetchAll();
$monthly = [];
$monthStart = new DateTimeImmutable('first day of -11 months');
for ($i=0; $i<12; $i++) {
    $key = $monthStart->modify("+$i months")->format('Y-m');
    $monthly[$key] = ['month'=>$key,'revenue'=>0.0,'orders'=>0];
}
foreach ($monthlyRows as $row) if (isset($monthly[$row['month']])) $monthly[$row['month']] = $row;
$monthly = array_values($monthly);
$maxRevenue = max(1, ...array_map(static fn($row) => (float)$row['revenue'], $monthly));
$bestSellers = $pdo->query('SELECT oi.product_id,oi.product_name,SUM(oi.qty) AS units_sold FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.payment_status="paid" GROUP BY oi.product_id,oi.product_name ORDER BY units_sold DESC,oi.product_name ASC LIMIT 5')->fetchAll();
$slowSellers = $pdo->query('SELECT p.id,p.name,COALESCE(s.units_sold,0) AS units_sold FROM products p LEFT JOIN (SELECT oi.product_id,SUM(oi.qty) AS units_sold FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.payment_status="paid" GROUP BY oi.product_id) s ON s.product_id=p.id WHERE p.is_active=1 ORDER BY units_sold ASC,p.name ASC LIMIT 5')->fetchAll();
$maxUnits = max(1, ...array_map(static fn($row) => (int)$row['units_sold'], array_merge($bestSellers,$slowSellers)));
require BASE_PATH . '/views/layouts/head_admin_header.php';
?>
<div class="exec-page-heading"><div><p class="exec-eyebrow">GLOWÉ · RINGKASAN TOKO</p><h1>Dashboard</h1><p class="exec-muted">Pantau performa penjualan, pesanan, dan persediaan toko.</p></div></div>

<section class="exec-panel exec-stock-panel">
    <div class="exec-panel-heading"><div><span class="exec-section-icon"><i class="fa-solid fa-triangle-exclamation"></i></span><div><h2>STOCK MENIPIS</h2><p>Produk aktif dengan stok kurang dari 50 unit. Periksa dan rencanakan pengisian ulang.</p></div></div><span class="exec-count"><?= count($lowStock) ?> produk</span></div>
    <?php if ($lowStock): ?><div class="exec-stock-grid"><?php foreach ($lowStock as $product): ?><a class="exec-stock-item" href="<?= e(BASE_URL) ?>/admin/products/edit?id=<?= (int)$product['id'] ?>"><span class="exec-stock-product"><i class="fa-solid fa-box"></i><strong><?= e($product['name']) ?></strong></span><span class="exec-stock-number <?= (int)$product['stock'] < 10 ? 'critical' : '' ?>"><?= (int)$product['stock'] ?> <small>unit</small></span></a><?php endforeach; ?></div><?php else: ?><div class="exec-empty">Semua produk aktif memiliki stok minimal 50 unit.</div><?php endif; ?>
</section>

<section class="exec-kpis" aria-label="Ringkasan toko">
    <article class="exec-kpi"><span class="exec-kpi-icon"><i class="fa-solid fa-wallet"></i></span><div><small>Total omzet terbayar</small><strong><?= rupiah($sales) ?></strong></div></article>
    <article class="exec-kpi"><span class="exec-kpi-icon"><i class="fa-solid fa-bag-shopping"></i></span><div><small>Total pesanan</small><strong><?= number_format($ordersTotal) ?></strong></div></article>
    <article class="exec-kpi"><span class="exec-kpi-icon"><i class="fa-solid fa-clock"></i></span><div><small>Bukti bayar menunggu</small><strong><?= number_format($pendingPayments) ?></strong></div></article>
</section>

<section class="exec-panel"><div class="exec-panel-heading"><div><span class="exec-section-icon"><i class="fa-solid fa-list-check"></i></span><div><h2>Status pesanan toko</h2><p>Jumlah pesanan yang saat ini berada di setiap tahap pemenuhan.</p></div></div><a class="exec-text-link" href="<?= e(BASE_URL) ?>/head-admin/reports">Buka riwayat penjualan <i class="fa-solid fa-arrow-right"></i></a></div>
    <div class="exec-status-list"><?php foreach ($statusLabels as $key=>$label): ?><article class="exec-status-row"><span class="exec-status-dot status-<?= e($key) ?>"></span><div class="exec-status-copy"><strong><?= e($label[0]) ?></strong><small><?= e($label[1]) ?></small></div><span class="exec-status-total"><?= number_format($statusCounts[$key]) ?></span></article><?php endforeach; ?></div>
</section>

<section class="exec-panel"><div class="exec-panel-heading"><div><span class="exec-section-icon"><i class="fa-solid fa-chart-column"></i></span><div><h2>Tren penjualan</h2><p>Omzet pesanan terbayar per bulan selama 12 bulan terakhir.</p></div></div></div>
    <div class="exec-chart" role="img" aria-label="Diagram batang omzet bulanan"><?php foreach ($monthly as $row): $height=max(3,(int)round(((float)$row['revenue']/$maxRevenue)*100)); ?><div class="exec-chart-col"><span class="exec-chart-value"><?= e(rupiah($row['revenue'])) ?></span><div class="exec-chart-track"><div class="exec-chart-bar" style="height:<?= $height ?>%"></div></div><small><?= e(date('M y', strtotime($row['month'].'-01'))) ?></small></div><?php endforeach; ?></div>
</section>

<section class="exec-panel"><div class="exec-panel-heading"><div><span class="exec-section-icon"><i class="fa-solid fa-ranking-star"></i></span><div><h2>Performa produk</h2><p>Perbandingan 5 produk terlaris dan 5 produk dengan unit terjual paling sedikit, berdasarkan pesanan terbayar.</p></div></div></div>
    <div class="exec-product-charts"><div class="exec-product-chart"><h3><i class="fa-solid fa-arrow-trend-up"></i> Terlaris</h3><?php if ($bestSellers): foreach ($bestSellers as $product): $width=max(2,(int)round(((int)$product['units_sold']/$maxUnits)*100)); ?><div class="exec-product-row"><span title="<?= e($product['product_name']) ?>"><?= e($product['product_name']) ?></span><div class="exec-product-track"><i style="width:<?= $width ?>%"></i></div><strong><?= (int)$product['units_sold'] ?></strong></div><?php endforeach; else: ?><p class="exec-empty">Belum ada penjualan terbayar.</p><?php endif; ?></div>
    <div class="exec-product-chart slow"><h3><i class="fa-solid fa-arrow-trend-down"></i> Perlu perhatian</h3><?php foreach ($slowSellers as $product): $width=(int)round(((int)$product['units_sold']/$maxUnits)*100); ?><div class="exec-product-row"><span title="<?= e($product['name']) ?>"><?= e($product['name']) ?></span><div class="exec-product-track"><i style="width:<?= max(2,$width) ?>%"></i></div><strong><?= (int)$product['units_sold'] ?></strong></div><?php endforeach; ?></div></div>
</section>
<?php require BASE_PATH . '/views/layouts/head_admin_footer.php'; ?>