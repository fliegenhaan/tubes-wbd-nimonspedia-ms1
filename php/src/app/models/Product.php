<?php

class Product {
    private $conn;
    private $table = "product";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create(array $data) {
        $query = "INSERT INTO {$this->table} 
                  (store_id, product_name, product_description, price, stock, main_image_path) 
                  VALUES 
                  (:store_id, :product_name, :product_description, :price, :stock, :main_image_path) 
                  RETURNING *";
        $stmt = $this->conn->prepare($query);

        $stmt->bindValue(':store_id', $data['store_id'], PDO::PARAM_INT);
        $stmt->bindValue(':product_name', $data['product_name']);

        if (array_key_exists('product_description', $data) && $data['product_description'] !== null) {
            $stmt->bindValue(':product_description', $data['product_description']);
        } else {
            $stmt->bindValue(':product_description', null, PDO::PARAM_NULL);
        }

        $stmt->bindValue(':price', $data['price'], PDO::PARAM_INT);
        $stmt->bindValue(':stock', $data['stock'], PDO::PARAM_INT);

        if (!empty($data['main_image_path'])) {
            $stmt->bindValue(':main_image_path', $data['main_image_path']);
        } else {
            $stmt->bindValue(':main_image_path', null, PDO::PARAM_NULL);
        }

        $stmt->execute();
        return $stmt->fetch();
    }

    public function readAll() {
        $query = "SELECT * FROM {$this->table} WHERE deleted_at IS NULL ORDER BY created_at DESC";
        $stmt = $this->conn->query($query);
        return $stmt->fetchAll();
    }

    public function readById($id) {
        $query = "SELECT * FROM {$this->table} WHERE product_id = :id AND deleted_at IS NULL";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    }

    public function readByStoreId($store_id) {
        $query = "SELECT * FROM {$this->table} WHERE store_id = :store_id AND deleted_at IS NULL ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':store_id', $store_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function update($id, array $data) {
        $fields = [];
        $params = [':id' => $id];

        $allowedFields = ['product_name', 'product_description', 'price', 'stock', 'main_image_path'];
        
        foreach ($allowedFields as $field) {
            if (array_key_exists($field, $data)) {
                $fields[] = "{$field} = :{$field}";
                $params[":{$field}"] = $data[$field];
            }
        }

        if (empty($fields)) {
            return false;
        }

        $fields[] = 'updated_at = CURRENT_TIMESTAMP';
        $setClause = implode(', ', $fields);

        $query = "UPDATE {$this->table} SET {$setClause} WHERE product_id = :id AND deleted_at IS NULL
                  RETURNING *";
        $stmt = $this->conn->prepare($query);

        foreach ($params as $param => $value) {
            if (in_array($param, [':id', ':price', ':stock'])) {
                $stmt->bindValue($param, $value, PDO::PARAM_INT);
            } else {
                 $stmt->bindValue($param, $value, ($value === null ? PDO::PARAM_NULL : PDO::PARAM_STR));
            }
        }

        $stmt->execute();
        return $stmt->fetch();
    }

    // Soft delete
    public function delete($id) {
        $query = "UPDATE {$this->table} SET deleted_at = CURRENT_TIMESTAMP 
                  WHERE product_id = :id AND deleted_at IS NULL
                  RETURNING product_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return (bool) $stmt->fetchColumn();
    }

    public function getAllProducts($limit, $offset, $filters = []) {
        // Query dasar
        $query = "SELECT p.*, s.store_name 
                  FROM " . $this->table . " p
                  LEFT JOIN store s ON p.store_id = s.store_id
                  WHERE p.deleted_at IS NULL";
        
        $params = [];

        // Tambahkan filter (Anda bisa kembangkan ini)
        if (!empty($filters['search'])) {
            $query .= " AND (p.product_name ILIKE :search OR p.product_description ILIKE :search)";
            $params[':search'] = '%' . $filters['search'] . '%';
        }
        
        if (!empty($filters['store_id'])) {
            $query .= " AND p.store_id = :store_id";
            $params[':store_id'] = $filters['store_id'];
        }

        // Hitung total sebelum limit
        $countStmt = $this->conn->prepare(str_replace("SELECT p.*, s.store_name", "SELECT COUNT(p.product_id)", $query));
        foreach ($params as $key => $value) {
            $countStmt->bindValue($key, $value);
        }
        $countStmt->execute();
        $total = $countStmt->fetchColumn();

        // Tambahkan pagination
        $query .= " ORDER BY p.created_at DESC LIMIT :limit OFFSET :offset";
        $params[':limit'] = $limit;
        $params[':offset'] = $offset;

        $stmt = $this->conn->prepare($query);
        foreach ($params as $key => &$value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        
        $stmt->execute();
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return [
            'data' => $products,
            'total' => $total
        ];
    }
}
?>