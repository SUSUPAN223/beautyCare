<?php
namespace App\Controllers;

use PDO;

class PaymentController
{
    public function verify(PDO $pdo, int $paymentId, int $adminId, string $notes = ''): void
    {
        $pdo->beginTransaction();
        try {
        $stmt = $pdo->prepare('SELECT pc.id,pc.order_id,pc.transfer_amount,pc.verification_status,o.total,o.payment_method FROM payment_confirmations pc JOIN orders o ON o.id=pc.order_id WHERE pc.id = ? FOR UPDATE');
        $stmt->execute([$paymentId]);
        $payment = $stmt->fetch();

        if (!$payment || $payment['verification_status'] !== 'pending') {
            $pdo->rollBack();
            throw new \RuntimeException('Pembayaran tidak ditemukan atau sudah diproses sebelumnya.');
        }

        if ($payment['payment_method'] !== 'cod' && abs((float)$payment['total']-(float)$payment['transfer_amount']) > 0.009) {
            $pdo->rollBack();
            throw new \RuntimeException('Nominal transfer tidak sama dengan total pesanan.');
        }

        if ($payment['payment_method'] === 'cod') {
            $pdo->rollBack();
            throw new \RuntimeException('Pembayaran COD tidak diverifikasi melalui bukti transfer.');
        }

        $pdo->prepare("UPDATE payment_confirmations SET verification_status='verified', admin_notes=?, verified_by=?, verified_at=NOW() WHERE id=?")
            ->execute([$notes, $adminId, $paymentId]);

        $orderUpdate = $pdo->prepare("UPDATE orders SET payment_status='paid', order_status='processed' WHERE id=? AND payment_status='waiting_verification'");
        $orderUpdate->execute([$payment['order_id']]);
        if ($orderUpdate->rowCount() !== 1) throw new \RuntimeException('Status pesanan sudah berubah; pembayaran tidak dapat disetujui.');
        $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    public function reject(PDO $pdo, int $paymentId, int $adminId, string $notes = ''): void
    {
        $pdo->beginTransaction();
        try {
        $stmt = $pdo->prepare('SELECT id,order_id,verification_status FROM payment_confirmations WHERE id = ? FOR UPDATE');
        $stmt->execute([$paymentId]);
        $payment = $stmt->fetch();

        if (!$payment || $payment['verification_status'] !== 'pending') {
            $pdo->rollBack();
            throw new \RuntimeException('Pembayaran tidak ditemukan atau sudah diproses sebelumnya.');
        }

        $pdo->prepare("UPDATE payment_confirmations SET verification_status='rejected', admin_notes=?, verified_by=?, verified_at=NOW() WHERE id=?")
            ->execute([$notes, $adminId, $paymentId]);

        $orderUpdate = $pdo->prepare("UPDATE orders SET payment_status='rejected' WHERE id=? AND payment_status='waiting_verification'");
        $orderUpdate->execute([$payment['order_id']]);
        if ($orderUpdate->rowCount() !== 1) throw new \RuntimeException('Status pesanan sudah berubah; pembayaran tidak dapat ditolak.');
        $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }
}
