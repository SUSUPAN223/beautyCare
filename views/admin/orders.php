<?php
$title = 'Orders';
require_admin();

$status = trim($_GET['status'] ?? '');
$payment = trim($_GET['payment'] ?? '');
$allowedStatuses = ['new','processed','shipped','in_transit','completed','cancelled'];
$allowedPayments = ['pending','waiting_verification','paid','rejected'];
if ($status !== '' && !in_array($status, $allowedStatuses, true)) $status = '';
if ($payment !== '' && !in_array($payment, $allowedPayments, true)) $payment = '';
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

$where = ' WHERE 1=1 ';
$params = [];

if ($status !== '') {
    $where .= ' AND o.order_status = ? ';
    $params[] = $status;
}

if ($payment !== '') {
    $where .= ' AND o.payment_status = ? ';
    $params[] = $payment;
}

$countStmt = $pdo->prepare("SELECT COUNT(*) total FROM orders o $where");
$countStmt->execute($params);
$total = (int) $countStmt->fetch()['total'];
$totalPages = max(1, (int) ceil($total / $limit));
$page = min($page, $totalPages);
$offset = ($page - 1) * $limit;

$stmt = $pdo->prepare("
    SELECT o.id,o.order_code,o.total,o.shipping_cost,o.tracking_number,o.courier,o.order_status,o.payment_status,o.created_at,u.name AS user_name
    FROM orders o
    JOIN users u ON u.id = o.user_id
    $where
    ORDER BY o.id DESC
    LIMIT ? OFFSET ?
");
$bindIndex=1;foreach($params as $value)$stmt->bindValue($bindIndex++,$value);$stmt->bindValue($bindIndex++,$limit,PDO::PARAM_INT);$stmt->bindValue($bindIndex,$offset,PDO::PARAM_INT);$stmt->execute();
$orders = $stmt->fetchAll();

require BASE_PATH . '/views/layouts/admin_header.php';
?>

<h1>Orders</h1>

<form method="get" class="toolbar">
    <select name="status">
        <option value="">Semua Status Order</option>
        <?php foreach ($allowedStatuses as $s): ?>
            <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>>
                <?= ucfirst($s) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <select name="payment">
        <option value="">Semua Status Pembayaran</option>
        <?php foreach ($allowedPayments as $p): ?>
            <option value="<?= e($p) ?>" <?= $payment === $p ? 'selected' : '' ?>>
                <?= ucfirst(str_replace('_', ' ', $p)) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <button class="btn">Filter</button>
</form>

<table class="table admin-table">
    <thead>
        <tr>
            <th>Invoice</th>
            <th>User</th>
            <th>Ongkir</th>
            <th>Total</th>
            <th>Resi</th>
            <th>Order Status</th>
            <th>Payment</th>
            <th>Aksi</th>
        </tr>
    </thead>

    <tbody>
        <?php foreach ($orders as $order): ?>
            <tr>
                <td><?= e($order['order_code']) ?></td>
                <td><?= e($order['user_name']) ?></td>
                <td><?= rupiah($order['shipping_cost'] ?? 0) ?></td>
                <td><?= rupiah($order['total']) ?></td>
                <td>
                    <?php if (!empty($order['tracking_number'])): ?>
                        <span style="font-family:monospace;font-size:13px;"><?= e($order['tracking_number']) ?></span>
                        <?php if (!empty($order['courier'])): ?>
                            <br><small style="color:#64748b;"><?= e(strtoupper($order['courier'])) ?></small>
                        <?php endif; ?>
                    <?php else: ?>
                        <em style="color:#94a3b8;">Belum ada resi</em>
                    <?php endif; ?>
                </td>
                <td><?= order_status_badge($order['order_status']) ?></td>
                <td><?= order_status_badge($order['payment_status']) ?></td>
                <td>
                    <a href="<?= e(BASE_URL) ?>/admin/order-detail?id=<?= (int)$order['id'] ?>">
                        Detail
                    </a>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php pagination_links($page, $totalPages, '/admin/orders', ['status'=>$status,'payment'=>$payment]); ?>

<?php require BASE_PATH . '/views/layouts/admin_footer.php'; ?>