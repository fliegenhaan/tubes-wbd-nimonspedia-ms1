<?php

class Category_Item {
    private $conn;
    private $table = "category_item";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create(array $data) {
        $query = "INSERT INTO {$this->table} (category_id, product_id) 
                  VALUES (:category_id, :product_id)
                  ON CONFLICT (category_id, product_id) DO NOTHING
                  RETURNING *";
        
        $stmt = $this->conn->prepare($query);

        $stmt->bindValue(':category_id', $data['category_id'], PDO::PARAM_INT);
        $stmt->bindValue(':product_id', $data['product_id'], PDO::PARAM_INT);
        
        $stmt->execute();
        return $stmt->fetch();
    }

    public function readByProductId($product_id) {
        $query = "SELECT c.category_id, c.category_name
                  FROM {$this->table} ci
                  JOIN category c ON ci.category_id = c.category_id
                  WHERE ci.product_id = :product_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':product_id', $product_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function deleteByProductId($product_id) {
        $query = "DELETE FROM {$this->table} WHERE product_id = :product_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':product_id', $product_id, PDO::PARAM_INT);
        return $stmt->execute();
    }
}
?>