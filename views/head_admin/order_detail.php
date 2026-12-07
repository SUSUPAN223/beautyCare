<?php
require_head_admin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) {
    echo '<p style="color:red;">ID order tidak valid.</p>';
    exit;
}

$stmt = $pdo->prepare("SELECT o.*, u.email FROM orders o LEFT JOIN users u ON o.user_id = u.id WHERE o.id = ?");
$stmt->execute([$id]);
$order = $stmt->fetch();

if (!$order) {
    echo '<p style="color:red;">Data order tidak ditemukan.</p>';
    exit;
}

$stmtItems = $pdo->prepare("SELECT i.*, p.name AS product_name FROM order_items i LEFT JOIN products p ON i.product_id = p.id WHERE i.order_id = ?");
$stmtItems->execute([$id]);
$items = $stmtItems->fetchAll();
?>
<div class="order-detail-snippet">
    <table style="width:100%; border-collapse:collapse; margin-bottom:12px; font-size:13px;">
        <tr><td><strong>Kode Order:</strong></td><td>#<?= e($order['order_code']) ?></td></tr>
        <tr><td><strong>Penerima:</strong></td><td><?= e($order['recipient_name_snapshot'] ?? $order['recipient_name'] ?? '-') ?></td></tr>
        <tr><td><strong>Email / Kontak:</strong></td><td><?= e($order['email'] ?? '-') ?></td></tr>
        <tr><td><strong>Metode Bayar:</strong></td><td><?= e(ucwords(str_replace('_',' ',$order['payment_method'] ?? '-'))) ?></td></tr>
        <tr><td><strong>Status Pembayaran:</strong></td><td><span style="color:green; font-weight:bold;"><?= e(strtoupper($order['payment_status'] ?? 'PAID')) ?></span></td></tr>
        <tr><td><strong>Tanggal:</strong></td><td><?= date('d F Y H:i', strtotime($order['created_at'])) ?></td></tr>
    </table>

    <h4 style="margin:12px 0 6px 0; border-bottom:1px solid #ddd; padding-bottom:4px;">Item Pesanan</h4>
    <table style="width:100%; border-collapse:collapse; font-size:13px;" border="1" cellpadding="6">
        <thead>
            <tr style="background:#f5f5f5;">
                <th>Produk</th>
                <th style="text-align:center;">Qty</th>
                <th style="text-align:right;">Harga</th>
                <th style="text-align:right;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $item): 
                $qty      = (int)($item['quantity'] ?? $item['qty'] ?? 1);
                $price    = (float)($item['price'] ?? $item['unit_price'] ?? $item['price_snapshot'] ?? 0);
                $subtotal = $price * $qty;
                $name     = $item['product_name'] ?? $item['name'] ?? $item['product_name_snapshot'] ?? 'Produk';
            ?>
            <tr>
                <td><?= e($name) ?></td>
                <td style="text-align:center;"><?= $qty ?></td>
                <td style="text-align:right;"><?= rupiah($price) ?></td>
                <td style="text-align:right;"><?= rupiah($subtotal) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <div style="text-align:right; margin-top:12px; font-weight:bold; font-size:14px;">
        Total Pembayaran: <?= rupiah($order['total']) ?>
    </div>
</div>