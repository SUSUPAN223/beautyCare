<?php
use App\Services\ImageUrl;

require_admin();
if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest') {
    http_response_code(404);
    exit;
}

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT o.id,o.order_code,o.subtotal,o.shipping_cost,o.total,o.order_status,o.payment_status,o.payment_method,o.notes,o.created_at,o.recipient_name_snapshot,o.phone_snapshot,o.address_line_snapshot,o.city_snapshot,o.province_snapshot,o.postal_code_snapshot,u.name AS account_name,u.email,pc.sender_name,pc.bank_name,pc.transfer_amount,pc.proof_image,pc.verification_status,pc.created_at AS proof_created_at FROM orders o JOIN users u ON u.id=o.user_id LEFT JOIN payment_confirmations pc ON pc.order_id=o.id AND pc.id=(SELECT MAX(pc2.id) FROM payment_confirmations pc2 WHERE pc2.order_id=o.id) WHERE o.id=? AND o.order_status='new' LIMIT 1");
$stmt->execute([$id]);
$order = $stmt->fetch();
if (!$order) {
    http_response_code(404);
    echo '<p>Pesanan tidak ditemukan atau sudah berubah status.</p>';
    exit;
}
$itemsStmt = $pdo->prepare('SELECT product_name,qty,product_price,line_total FROM order_items WHERE order_id=? ORDER BY id');
$itemsStmt->execute([$id]);
$items = $itemsStmt->fetchAll();
?>
<div class="review-order-detail">
    <section class="review-order-section">
        <h3>Informasi pesanan</h3>
        <dl class="review-order-grid">
            <div><dt>Nomor invoice</dt><dd><?= e($order['order_code']) ?></dd></div>
            <div><dt>Tanggal pesanan</dt><dd><?= e(date('d M Y · H:i', strtotime($order['created_at']))) ?></dd></div>
            <div><dt>Nama akun</dt><dd><?= e($order['account_name']) ?></dd></div>
            <div><dt>Email</dt><dd><?= e($order['email']) ?></dd></div>
            <div><dt>Nama penerima</dt><dd><?= e($order['recipient_name_snapshot']) ?></dd></div>
            <div><dt>Nomor telepon</dt><dd><?= e($order['phone_snapshot']) ?></dd></div>
            <div class="review-order-wide"><dt>Alamat pengiriman</dt><dd><?= e(implode(', ', array_filter([$order['address_line_snapshot'],$order['city_snapshot'],$order['province_snapshot'],$order['postal_code_snapshot']]))) ?></dd></div>
            <?php if ($order['notes']): ?><div class="review-order-wide"><dt>Catatan pesanan</dt><dd><?= nl2br(e($order['notes'])) ?></dd></div><?php endif; ?>
        </dl>
    </section>

    <section class="review-order-section">
        <h3>Barang yang dipesan</h3>
        <div class="review-order-items">
            <?php foreach ($items as $item): ?>
                <div><span><?= e($item['product_name']) ?> <small>× <?= (int)$item['qty'] ?></small></span><strong><?= rupiah($item['line_total']) ?></strong></div>
            <?php endforeach; ?>
            <?php if (!$items): ?><p>Rincian barang tidak tersedia.</p><?php endif; ?>
        </div>
        <dl class="review-order-totals">
            <div><dt>Subtotal</dt><dd><?= rupiah($order['subtotal']) ?></dd></div>
            <div><dt>Ongkos kirim</dt><dd><?= rupiah($order['shipping_cost']) ?></dd></div>
            <div class="review-order-grand"><dt>Total pesanan</dt><dd><?= rupiah($order['total']) ?></dd></div>
        </dl>
    </section>

    <section class="review-order-section">
        <h3>Informasi pembayaran</h3>
        <dl class="review-order-grid">
            <div><dt>Metode</dt><dd><?= e(ucwords(str_replace('_',' ',$order['payment_method']))) ?></dd></div>
            <div><dt>Status</dt><dd><?= e(ucwords(str_replace('_',' ',$order['payment_status']))) ?></dd></div>
            <?php if ($order['sender_name'] !== null): ?>
                <div><dt>Nama pengirim</dt><dd><?= e($order['sender_name']) ?></dd></div>
                <div><dt>Bank / kanal</dt><dd><?= e($order['bank_name']) ?></dd></div>
                <div><dt>Jumlah transfer</dt><dd><?= rupiah($order['transfer_amount']) ?></dd></div>
                <div><dt>Status bukti</dt><dd><?= e(ucfirst($order['verification_status'])) ?></dd></div>
                <div><dt>Bukti dikirim</dt><dd><?= e(date('d M Y · H:i', strtotime($order['proof_created_at']))) ?></dd></div>
            <?php endif; ?>
        </dl>
        <?php if ($order['proof_image']): ?>
            <a class="review-proof-link" href="<?= e(ImageUrl::publicUrl($order['proof_image'], 'payments')) ?>" target="_blank" rel="noopener noreferrer">
                <img class="review-proof-image" src="<?= e(ImageUrl::publicUrl($order['proof_image'], 'payments')) ?>" alt="Bukti transfer untuk pesanan <?= e($order['order_code']) ?>">
                <span><i class="fa-solid fa-up-right-from-square"></i> Buka foto bukti transfer ukuran penuh</span>
            </a>
        <?php elseif ($order['payment_method'] !== 'cod'): ?>
            <p class="review-proof-missing"><i class="fa-solid fa-circle-info"></i> Bukti transfer belum dikirim untuk pesanan ini.</p>
        <?php else: ?>
            <p class="review-proof-missing"><i class="fa-solid fa-money-bill-wave"></i> Pesanan menggunakan pembayaran COD; tidak memerlukan bukti transfer.</p>
        <?php endif; ?>
    </section>
</div>