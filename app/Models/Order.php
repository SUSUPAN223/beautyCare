<?php
namespace App\Models;

class Order extends BaseModel
{
    public function byUser(int $userId, int $page = 1, int $limit = 15): array
    {
        $limit = max(1, min(100, $limit));
        $page = max(1, $page);
        $count = $this->db->prepare('SELECT COUNT(*) FROM orders WHERE user_id=?');
        $count->execute([$userId]);
        $stmt = $this->db->prepare('SELECT id,order_code,subtotal,shipping_cost,total,order_status,payment_status,payment_method,created_at FROM orders WHERE user_id=? ORDER BY id DESC LIMIT ? OFFSET ?');
        $stmt->bindValue(1,$userId,\PDO::PARAM_INT);
        $stmt->bindValue(2,$limit,\PDO::PARAM_INT);
        $stmt->bindValue(3,($page-1)*$limit,\PDO::PARAM_INT);
        $stmt->execute();
        $total = (int)$count->fetchColumn();
        return ['data'=>$stmt->fetchAll(), 'total'=>$total, 'pages'=>max(1,(int)ceil($total/$limit))];
    }

    public function findForUser(int $id, int $userId): ?array
    {
        $stmt = $this->db->prepare('SELECT id,user_id,order_code,address_id,subtotal,shipping_cost,total,order_status,payment_status,payment_method,tracking_number,courier,shipping_service,notes,received_confirmed_at,created_at FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
        $stmt->execute([$id, $userId]);
        return $stmt->fetch() ?: null;
    }

    public function detail(int $id): ?array
    {
        $stmt = $this->db->prepare("\n            SELECT o.id,o.user_id,o.order_code,o.address_id,o.recipient_name_snapshot,o.phone_snapshot,o.address_line_snapshot,o.city_snapshot,o.province_snapshot,o.postal_code_snapshot,o.subtotal,o.shipping_cost,o.tracking_number,o.received_confirmed_at,o.total,o.payment_method,o.courier,o.shipping_service,o.payment_status,o.order_status,o.notes,o.created_at,o.updated_at,\n                   u.name AS user_name,u.email,\n                   COALESCE(o.recipient_name_snapshot,a.recipient_name) AS recipient_name,\n                   COALESCE(o.phone_snapshot,a.phone) AS phone,\n                   COALESCE(o.address_line_snapshot,a.address_line) AS address_line,\n                   COALESCE(o.city_snapshot,a.city) AS city,\n                   COALESCE(o.province_snapshot,a.province) AS province,\n                   COALESCE(o.postal_code_snapshot,a.postal_code) AS postal_code\n            FROM orders o JOIN users u ON u.id=o.user_id LEFT JOIN addresses a ON a.id=o.address_id\n            WHERE o.id=? LIMIT 1\n        ");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function paginate(string $status = '', int $page = 1, int $limit = 10): array
    {
        if ($status !== '' && !in_array($status, ['new','processed','shipped','in_transit','completed','cancelled'], true)) {
            $status = '';
        }
        $limit = max(1, min(100, $limit));
        $page = max(1, $page);
        $offset = ($page - 1) * $limit;
        $where = $status ? ' WHERE o.order_status = ? ' : '';
        $params = $status ? [$status] : [];

        $countStmt = $this->db->prepare("SELECT COUNT(*) total FROM orders o $where");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetch()['total'];

        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);
        $stmt = $this->db->prepare("SELECT o.id,o.order_code,o.total,o.shipping_cost,o.tracking_number,o.courier,o.order_status,o.payment_status,o.payment_method,o.created_at,u.name AS user_name FROM orders o JOIN users u ON u.id=o.user_id $where ORDER BY o.id DESC LIMIT ? OFFSET ?");
        $index=1;foreach($params as $value)$stmt->bindValue($index++,$value);$stmt->bindValue($index++,$limit,\PDO::PARAM_INT);$stmt->bindValue($index,$offset,\PDO::PARAM_INT);$stmt->execute();

        return [
            'data' => $stmt->fetchAll(),
            'total' => $total,
            'pages' => max(1, (int) ceil($total / $limit)),
        ];
    }
    public function find($id)
    {
        $stmt = $this->db->prepare('SELECT id,user_id,order_code,total,order_status,payment_status,payment_method FROM orders WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function updateStatus($id, $status)
    {
        $stmt = $this->db->prepare("UPDATE orders SET order_status = ? WHERE id = ?");
        return $stmt->execute([$status, $id]);
    }

    public function updateStatusForUser(int $id, int $userId, string $status): bool
    {
        $stmt = $this->db->prepare("UPDATE orders SET order_status = ? WHERE id = ? AND user_id = ? AND order_status = 'shipped'");
        return $stmt->execute([$status, $id, $userId]) && $stmt->rowCount() === 1;
    }
}
