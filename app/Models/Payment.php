<?php
namespace App\Models;

class Payment extends BaseModel
{
    public function all(): array
    {
        return $this->db->query("\n            SELECT pc.id,pc.order_id,pc.sender_name,pc.bank_name,pc.transfer_amount,pc.proof_image,pc.verification_status,pc.admin_notes,pc.verified_by,pc.verified_at,pc.created_at,\n                   o.order_code,o.total,u.name AS user_name,admin.name AS verified_by_name\n            FROM payment_confirmations pc\n            JOIN orders o ON o.id = pc.order_id\n            JOIN users u ON u.id = o.user_id\n            LEFT JOIN users admin ON admin.id = pc.verified_by\n            ORDER BY pc.id DESC\n        ")->fetchAll();
    }
}
