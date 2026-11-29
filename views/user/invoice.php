<?php
use App\Services\InvoiceService;

$title = 'Invoice';
require_login();
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("\n    SELECT o.id,o.user_id,o.order_code,o.subtotal,o.shipping_cost,o.total,o.payment_method,o.payment_status,o.order_status,o.created_at,\n           u.name AS customer_name,\n           COALESCE(o.recipient_name_snapshot, a.recipient_name) AS recipient_name,\n           COALESCE(o.phone_snapshot, a.phone) AS phone,\n           COALESCE(o.address_line_snapshot, a.address_line) AS address_line,\n           COALESCE(o.city_snapshot, a.city) AS city,\n           COALESCE(o.province_snapshot, a.province) AS province,\n           COALESCE(o.postal_code_snapshot, a.postal_code) AS postal_code\n    FROM orders o JOIN users u ON u.id=o.user_id LEFT JOIN addresses a ON a.id=o.address_id\n    WHERE o.id=? AND o.user_id=? LIMIT 1\n");
    $stmt->execute([$id, current_user_id()]);
$order = $stmt->fetch();
if (!$order) die('Invoice tidak ditemukan.');

$invoice = InvoiceService::ensureExists($pdo, $order);

$itemStmt = $pdo->prepare('SELECT oi.product_name,oi.qty,oi.product_price,oi.line_total FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE oi.order_id = ? AND o.user_id = ?');
$itemStmt->execute([$id, current_user_id()]);
$items = $itemStmt->fetchAll();

require BASE_PATH . '/views/layouts/header.php';
?>
<div class="invoice card print-area">
    <div class="invoice-head">
        <div>
            <h1>INVOICE</h1>
            <p><?= e($invoice['invoice_number'] ?? $order['order_code']) ?></p>
        </div>
        <div>
            <a class="btn" href="<?= e(BASE_URL) ?>/user/invoice-pdf?id=<?= (int)$order['id'] ?>" target="_blank" rel="noopener">Cetak PDF</a>
        </div>
    </div>
    <p><strong>Customer:</strong> <?= e($order['customer_name']) ?></p>
    <p><strong>Penerima:</strong> <?= e($order['recipient_name']) ?> - <?= e($order['phone']) ?></p>
    <p><strong>Alamat:</strong> <?= e($order['address_line']) ?>, <?= e($order['city']) ?>, <?= e($order['province']) ?> <?= e($order['postal_code']) ?></p>
    <table class="table">
        <thead><tr><th>Produk</th><th>Qty</th><th>Harga</th><th>Total</th></tr></thead>
        <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td><?= e($item['product_name']) ?></td>
                    <td><?= (int)$item['qty'] ?></td>
                    <td><?= rupiah($item['product_price']) ?></td>
                    <td><?= rupiah($item['line_total']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <p><strong>Subtotal:</strong> <?= rupiah($order['subtotal']) ?></p>
    <p><strong>Ongkir:</strong> <?= rupiah($order['shipping_cost']) ?></p>
    <p><strong>Total:</strong> <?= rupiah($order['total']) ?></p>
</div>
<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
