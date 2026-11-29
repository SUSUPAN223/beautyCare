<?php
namespace App\Models;

class OrderItem extends BaseModel
{
    public function byOrder(int $orderId): array
    {
        $stmt = $this->db->prepare('SELECT id,order_id,product_id,product_name,product_price,qty,line_total FROM order_items WHERE order_id = ?');
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }
}