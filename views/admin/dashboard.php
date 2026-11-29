<?php
$title = 'Dashboard Admin';
require_admin();

$totalSales = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status='paid'")->fetchColumn();
$totalOrders = (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$totalProducts = (int)$pdo->query('SELECT COUNT(*) FROM products WHERE is_active=1')->fetchColumn();
$pendingPayments = (int)$pdo->query("SELECT COUNT(*) FROM payment_confirmations WHERE verification_status='pending'")->fetchColumn();
$totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn();

$fetchOrders = static function (PDO $pdo, string $status, bool $today = false): array {
    $dateColumn = $today ? 'o.received_confirmed_at' : 'o.created_at';
    $sql = 'SELECT o.id,o.order_code,o.total,o.order_status,o.payment_status,o.payment_method,o.tracking_number,o.courier,o.created_at,o.received_confirmed_at,u.name AS user_name FROM orders o JOIN users u ON u.id=o.user_id WHERE o.order_status=?';
    if ($today) $sql .= ' AND o.received_confirmed_at>=CURRENT_DATE AND o.received_confirmed_at<CURRENT_DATE + INTERVAL 1 DAY';
    $sql .= ' ORDER BY ' . $dateColumn . ' DESC,o.id DESC LIMIT 8';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$status]);
    return $stmt->fetchAll();
};
$newOrders = $fetchOrders($pdo, 'new');
$processingOrders = $fetchOrders($pdo, 'processed');
$completedToday = $fetchOrders($pdo, 'completed', true);
$dashboardOrdersPath = is_head_admin() ? '/head-admin/orders' : '/admin/orders';

require BASE_PATH . '/views/layouts/admin_header.php';
?>
<h1>Dashboard</h1>
<div class="admin-stats">
    <div class="stat-card"><h3>Total Penjualan</h3><p><?= rupiah($totalSales) ?></p></div>
    <div class="stat-card"><h3>Total Pesanan</h3><p><?= number_format($totalOrders) ?></p></div>
    <div class="stat-card"><h3>Produk Aktif</h3><p><?= number_format($totalProducts) ?></p></div>
    <div class="stat-card"><h3>Verifikasi Pembayaran</h3><p><?= number_format($pendingPayments) ?></p></div>
    <div class="stat-card"><h3>Pelanggan</h3><p><?= number_format($totalUsers) ?></p></div>
</div>

<?php
$orderBoxes = [
    ['title' => 'Pesanan belum diproses', 'orders' => $newOrders, 'type' => 'new'],
    ['title' => 'Pesanan sedang diproses', 'orders' => $processingOrders, 'type' => 'processed'],
    ['title' => 'Selesai hari ini', 'orders' => $completedToday, 'type' => 'completed'],
];
foreach ($orderBoxes as $box):
?>
<section class="card dashboard-order-box">
    <div class="dashboard-order-heading"><h3><?= e($box['title']) ?></h3><a class="btn btn-sm" href="<?= e(BASE_URL . $dashboardOrdersPath) ?>?status=<?= e($box['type']) ?><?= $box['type']==='completed'?'&today=1':'' ?>">Lihat riwayat</a></div>
    <?php if (!$box['orders']): ?><p>Belum ada pesanan pada bagian ini.</p><?php else: ?>
    <div class="admin-table-wrap"><table class="table admin-table"><thead><tr><th>Order</th><th>Pelanggan</th><th>Tanggal</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
    <?php foreach ($box['orders'] as $order): $displayDate=$box['type']==='completed'?$order['received_confirmed_at']:$order['created_at']; ?><tr><td><?= e($order['order_code']) ?></td><td><?= e($order['user_name']) ?></td><td><?= e(date('d/m/Y H:i',strtotime($displayDate))) ?></td><td><?= rupiah($order['total']) ?></td><td><?= order_status_badge($order['order_status']) ?></td><td>
        <?php if ($box['type']==='new'): ?><button class="btn btn-sm" type="button" data-order-review="<?= (int)$order['id'] ?>" data-order-code="<?= e($order['order_code']) ?>">Lihat</button>
        <?php elseif ($box['type']==='processed'): ?><button class="btn btn-sm" type="button" data-package-view data-courier="<?= e($order['courier'] ?? '') ?>" data-tracking="<?= e($order['tracking_number'] ?? '') ?>" data-status="<?= e($order['order_status']) ?>" data-order="<?= e($order['order_code']) ?>">Lihat paket</button>
        <?php else: ?><a class="btn btn-sm" href="<?= e(BASE_URL) ?>/<?= is_head_admin() ? 'head-admin/order-detail-admin' : 'admin/order-detail' ?>?id=<?= (int)$order['id'] ?>">Detail</a><?php endif; ?>
    </td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
</section>
<?php endforeach; ?>

<dialog class="review-order-dialog" id="reviewOrderDialog"><div class="review-order-dialog-card"><header class="review-order-dialog-header"><div><p class="review-order-eyebrow">PEMERIKSAAN PESANAN</p><h2 id="reviewOrderTitle">Detail pesanan</h2></div><button class="review-order-close" type="button" data-close-review aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button></header><div class="review-order-dialog-content" id="reviewOrderContent"><p class="review-order-loading"><i class="fa-solid fa-spinner fa-spin"></i> Memuat seluruh informasi pesanan...</p></div><form method="post" action="<?= e(BASE_URL) ?>/admin/order-action" class="review-order-actions"><?= csrf_input() ?><input type="hidden" name="order_id" id="reviewOrderId"><button class="btn" name="decision" value="accept">Konfirmasi diterima</button><button class="btn btn-danger" name="decision" value="reject">Tolak pesanan</button><button class="btn btn-secondary" type="button" data-cancel-review>Batal</button></form></div></dialog>
<dialog class="package-dialog" id="packageDialog"><div class="card"><h2>Informasi paket</h2><p id="packageSummary"></p><button class="btn btn-secondary" type="button" data-close-package>Tutup</button></div></dialog>
<script>
(()=>{const review=document.getElementById('reviewOrderDialog'),reviewContent=document.getElementById('reviewOrderContent'),reviewTitle=document.getElementById('reviewOrderTitle'),reviewId=document.getElementById('reviewOrderId'),packageDialog=document.getElementById('packageDialog');document.querySelectorAll('[data-order-review]').forEach(button=>button.addEventListener('click',async()=>{reviewId.value=button.dataset.orderReview;reviewTitle.textContent=button.dataset.orderCode;reviewContent.innerHTML='<p class="review-order-loading"><i class="fa-solid fa-spinner fa-spin"></i> Memuat seluruh informasi pesanan...</p>';review.showModal();try{const url='<?= e(BASE_URL) ?>/'+(<?= is_head_admin()?'true':'false' ?>?'head-admin/order-review':'admin/order-review')+'?id='+encodeURIComponent(button.dataset.orderReview);const response=await fetch(url,{headers:{'X-Requested-With':'XMLHttpRequest'}});if(!response.ok)throw new Error('Informasi pesanan gagal dimuat. Silakan tutup dan coba kembali.');reviewContent.innerHTML=await response.text();}catch(error){reviewContent.innerHTML='';const message=document.createElement('p');message.className='review-order-error';message.textContent=error.message;reviewContent.append(message);}}));document.querySelector('[data-close-review]').addEventListener('click',()=>review.close());document.querySelector('[data-cancel-review]').addEventListener('click',()=>review.close());review.addEventListener('click',event=>{if(event.target===review)review.close();});document.querySelectorAll('[data-package-view]').forEach(button=>button.addEventListener('click',()=>{const tracking=button.dataset.tracking;document.getElementById('packageSummary').textContent=`${button.dataset.order} — Status: Diproses. Kurir: ${button.dataset.courier||'belum diisi'}. Nomor resi: ${tracking||'belum tersedia'}.`;packageDialog.showModal();}));document.querySelector('[data-close-package]').addEventListener('click',()=>packageDialog.close());packageDialog.addEventListener('click',event=>{if(event.target===packageDialog)packageDialog.close();});})();
</script>
<?php require BASE_PATH . '/views/layouts/admin_footer.php'; ?>