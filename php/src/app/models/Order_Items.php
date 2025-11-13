<?php

class Order_Items {
    private $conn;
    private $table = "order_items";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create(array $data) {
        $query = "INSERT INTO {$this->table} 
                 (order_id, product_id, quantity, price_at_order, subtotal) 
                 VALUES 
                 (:order_id, :product_id, :quantity, :price_at_order, :subtotal)
                 RETURNING *";
        
        $stmt = $this->conn->prepare($query);

        $stmt->bindValue(':order_id', $data['order_id'], PDO::PARAM_INT);
        $stmt->bindValue(':product_id', $data['product_id'], PDO::PARAM_INT);
        $stmt->bindValue(':quantity', $data['quantity'], PDO::PARAM_INT);
        $stmt->bindValue(':price_at_order', $data['price_at_order'], PDO::PARAM_INT);
        $stmt->bindValue(':subtotal', $data['subtotal'], PDO::PARAM_INT);
        
        $stmt->execute();
        return $stmt->fetch();
    }

    public function readByOrderId($order_id) {
        $query = "SELECT oi.*, p.product_name, p.main_image_path
                  FROM {$this->table} oi
                  JOIN product p ON oi.product_id = p.product_id
                  WHERE order_id = :order_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':order_id', $order_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
?>