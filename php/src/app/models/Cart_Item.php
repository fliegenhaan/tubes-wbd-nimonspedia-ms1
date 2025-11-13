<?php

class Cart_Item {
    private $conn;
    private $table = "cart_item";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create(array $data) {
        $query = "INSERT INTO {$this->table} (buyer_id, product_id, quantity) 
                  VALUES (:buyer_id, :product_id, :quantity) 
                  RETURNING *";
        $stmt = $this->conn->prepare($query);

        $stmt->bindValue(':buyer_id', $data['buyer_id'], PDO::PARAM_INT);
        $stmt->bindValue(':product_id', $data['product_id'], PDO::PARAM_INT);
        $stmt->bindValue(':quantity', $data['quantity'], PDO::PARAM_INT);

        $stmt->execute();
        return $stmt->fetch();
    }

    public function readById($id) {
        $query = "SELECT * FROM {$this->table} WHERE cart_item_id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    }

    public function readByBuyerId($buyer_id) {
        $query = "SELECT ci.*, p.product_name, p.price, p.stock, p.main_image_path, p.store_id, s.store_name
                  FROM {$this->table} ci
                  JOIN product p ON ci.product_id = p.product_id
                  LEFT JOIN store s ON p.store_id = s.store_id
                  WHERE ci.buyer_id = :buyer_id AND p.deleted_at IS NULL
                  ORDER BY s.store_name, ci.created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':buyer_id', $buyer_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function readByBuyerAndProduct($buyer_id, $product_id) {
        $query = "SELECT * FROM {$this->table} WHERE buyer_id = :buyer_id AND product_id = :product_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':buyer_id', $buyer_id, PDO::PARAM_INT);
        $stmt->bindValue(':product_id', $product_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    }

    public function update($id, array $data) {
        $query = "UPDATE {$this->table} SET quantity = :quantity, updated_at = CURRENT_TIMESTAMP
                  WHERE cart_item_id = :id 
                  RETURNING *";
        $stmt = $this->conn->prepare($query);

        $stmt->bindValue(':quantity', $data['quantity'], PDO::PARAM_INT);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);

        $stmt->execute();
        return $stmt->fetch();
    }

    public function delete($id) {
        $query = "DELETE FROM {$this->table} WHERE cart_item_id = :id RETURNING cart_item_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return (bool) $stmt->fetchColumn();
    }

    public function deleteByBuyerId($buyer_id) {
        $query = "DELETE FROM {$this->table} WHERE buyer_id = :buyer_id RETURNING cart_item_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':buyer_id', $buyer_id, PDO::PARAM_INT);
        $stmt->execute();
        return (bool) $stmt->fetchColumn();
    }

    public function addItem($buyerId, $productId, $quantity) {
        $query = "INSERT INTO " . $this->table . " (buyer_id, product_id, quantity)
                  VALUES (:buyer_id, :product_id, :quantity)";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':buyer_id', $buyerId, PDO::PARAM_INT);
        $stmt->bindParam(':product_id', $productId, PDO::PARAM_INT);
        $stmt->bindParam(':quantity', $quantity, PDO::PARAM_INT);
        
        return $stmt->execute();
    }
    
    public function updateItemQuantity($cartItemId, $quantity) {
        $query = "UPDATE " . $this->table . " 
                  SET quantity = :quantity, updated_at = CURRENT_TIMESTAMP
                  WHERE cart_item_id = :cart_item_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':quantity', $quantity, PDO::PARAM_INT);
        $stmt->bindParam(':cart_item_id', $cartItemId, PDO::PARAM_INT);
        return $stmt->execute();
    }
    
    public function deleteItem($cartItemId, $buyerId) {
        $query = "DELETE FROM " . $this->table . " 
                  WHERE cart_item_id = :cart_item_id AND buyer_id = :buyer_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':cart_item_id', $cartItemId, PDO::PARAM_INT);
        $stmt->bindParam(':buyer_id', $buyerId, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function clearCartByBuyer($buyerId) {
        $query = "DELETE FROM " . $this->table . " WHERE buyer_id = :buyer_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':buyer_id', $buyerId, PDO::PARAM_INT);
        return $stmt->execute();
    }
}
?>