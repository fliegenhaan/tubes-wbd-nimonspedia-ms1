<?php
require_once __DIR__ . '/Order_Items.php';

class Orders {
    private $conn;
    private $table = "orders";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create(array $data) {
    $query = "INSERT INTO {$this->table} 
          (buyer_id, store_id, total_price, shipping_address, held_amount) 
          VALUES 
          (:buyer_id, :store_id, :total_price, :shipping_address, :held_amount) 
          RETURNING *";
        
        $stmt = $this->conn->prepare($query);

        $stmt->bindValue(':buyer_id', $data['buyer_id'], PDO::PARAM_INT);
        $stmt->bindValue(':store_id', $data['store_id'], PDO::PARAM_INT);
        $stmt->bindValue(':total_price', $data['total_price'], PDO::PARAM_INT);
    $stmt->bindValue(':shipping_address', $data['shipping_address']);
    $stmt->bindValue(':held_amount', $data['held_amount'] ?? $data['total_price'], PDO::PARAM_INT);
        
        $stmt->execute();
        return $stmt->fetch();
    }

    public function readById($id) {
        $query = "SELECT * FROM {$this->table} WHERE order_id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    }

    public function readByBuyerId($buyer_id) {
        $query = "SELECT o.*, s.store_name
                  FROM {$this->table} o
                  JOIN store s ON o.store_id = s.store_id
                  WHERE buyer_id = :buyer_id 
                  ORDER BY created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':buyer_id', $buyer_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function readByStoreId($store_id) {
        $query = "SELECT o.*, u.username as buyer_username, u.name AS buyer_name
                  FROM {$this->table} o
                  JOIN users u ON o.buyer_id = u.user_id
                  WHERE o.store_id = :store_id 
                  ORDER BY created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':store_id', $store_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function updateStatus($id, array $data) {
        $fields = [];
        $params = [':id' => $id];
        
        // Tentukan field mana yang boleh diupdate oleh method ini
        $allowedStatusFields = [
            'order_status',
            'reject_reason',
            'confirmed_at',
            'delivery_time',
            'received_at',
            'held_amount',
            'refund_reason',
            'refund_response',
            'refund_requested_at',
            'refund_decision_at',
            'balance_released_at'
        ];

        foreach ($allowedStatusFields as $field) {
            if (array_key_exists($field, $data)) {
                $fields[] = "{$field} = :{$field}";
                $params[":{$field}"] = $data[$field];
            }
        }

        if (empty($fields)) {
            return false;
        }

        $setClause = implode(', ', $fields);
        
        $query = "UPDATE {$this->table} SET {$setClause}
                  WHERE order_id = :id
                  RETURNING *";
        
        $stmt = $this->conn->prepare($query);
        
        foreach ($params as $param => $value) {
            if ($param === ':id') {
                $stmt->bindValue($param, $value, PDO::PARAM_INT);
            } elseif (in_array(substr($param, 1), ['held_amount'], true)) {
                $stmt->bindValue($param, $value, PDO::PARAM_INT);
            } else {
                $stmt->bindValue($param, $value, ($value === null ? PDO::PARAM_NULL : PDO::PARAM_STR));
            }
        }
        
        $stmt->execute();
        return $stmt->fetch();
    }
}
?>