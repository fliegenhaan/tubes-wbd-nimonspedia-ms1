<?php

class Store {
    private $conn;
    private $table = "store";   // Nama tabel

    // Atribut-atribut kolom
    public $store_id;
    public $user_id;            // Foreign Key ke User
    public $store_name;
    public $store_description;
    public $store_logo_path;
    public $balance;
    public $created_at;
    public $updated_at;

    /**
     * Konstruktor
     * @param PDO $db Objek koneksi database
     */
    public function __construct($db) {
        $this->conn = $db;
    }

    public function readAll() {
    $query = "SELECT store_id, user_id, store_name, store_description, store_logo_path, balance, created_at, updated_at FROM {$this->table} ORDER BY store_id";
        $stmt = $this->conn->query($query);
        return $stmt->fetchAll();
    }

    public function readById($id) {
        // (MODIFIKASI) Query ditambahkan subquery untuk statistik
        $query = "SELECT 
                    s.store_id, 
                    s.user_id, 
                    s.store_name, 
                    s.store_description, 
                    s.store_logo_path, 
                    s.balance, 
                    s.created_at, 
                    s.updated_at,
                    (
                        SELECT COUNT(p.product_id) 
                        FROM product p 
                        WHERE p.store_id = s.store_id AND p.deleted_at IS NULL
                    ) AS total_products,
                    (
                        SELECT COUNT(p.product_id) 
                        FROM product p 
                        WHERE p.store_id = s.store_id AND p.stock < 10 AND p.deleted_at IS NULL
                    ) AS low_stock_products,
                    (
                        SELECT COUNT(o.order_id) 
                        FROM orders o 
                        WHERE o.store_id = s.store_id AND o.order_status = 'waiting_approval'
                    ) AS pending_orders
                FROM 
                    {$this->table} s
                WHERE 
                    s.store_id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    }

    public function readByUserId($user_id) {
        // (MODIFIKASI) Query ditambahkan subquery untuk statistik
        $query = "SELECT 
                    s.store_id, 
                    s.user_id, 
                    s.store_name, 
                    s.store_description, 
                    s.store_logo_path, 
                    s.balance, 
                    s.created_at, 
                    s.updated_at,
                    (
                        SELECT COUNT(p.product_id) 
                        FROM product p 
                        WHERE p.store_id = s.store_id AND p.deleted_at IS NULL
                    ) AS total_products,
                    (
                        SELECT COUNT(p.product_id) 
                        FROM product p 
                        WHERE p.store_id = s.store_id AND p.stock < 10 AND p.deleted_at IS NULL
                    ) AS low_stock_products,
                    (
                        SELECT COUNT(o.order_id) 
                        FROM orders o 
                        WHERE o.store_id = s.store_id AND o.order_status = 'waiting_approval'
                    ) AS pending_orders
                FROM 
                    {$this->table} s
                WHERE 
                    s.user_id = :user_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    }

    public function create(array $data) {
        $query = "INSERT INTO {$this->table} (user_id, store_name, store_description, store_logo_path, balance) VALUES (:user_id, :store_name, :store_description, :store_logo_path, :balance) RETURNING store_id, user_id, store_name, store_description, store_logo_path, balance, created_at, updated_at";
        $stmt = $this->conn->prepare($query);

        $stmt->bindValue(':user_id', $data['user_id'], PDO::PARAM_INT);
        $stmt->bindValue(':store_name', $data['store_name']);
        if (array_key_exists('store_description', $data) && $data['store_description'] !== null) {
            $stmt->bindValue(':store_description', $data['store_description']);
        } else {
            $stmt->bindValue(':store_description', null, PDO::PARAM_NULL);
        }

        if (array_key_exists('store_logo_path', $data) && $data['store_logo_path'] !== null) {
            $stmt->bindValue(':store_logo_path', $data['store_logo_path']);
        } else {
            $stmt->bindValue(':store_logo_path', null, PDO::PARAM_NULL);
        }

        $stmt->bindValue(':balance', $data['balance'] ?? 0, PDO::PARAM_INT);

        $stmt->execute();
        return $stmt->fetch();
    }

    public function update($id, array $data) {
        $fields = [];
        $params = [':id' => $id];

        if (array_key_exists('store_name', $data)) {
            $fields[] = 'store_name = :store_name';
            $params[':store_name'] = $data['store_name'];
        }

        if (array_key_exists('store_description', $data)) {
            $fields[] = 'store_description = :store_description';
            $params[':store_description'] = $data['store_description'];
        }

        if (array_key_exists('store_logo_path', $data)) {
            $fields[] = 'store_logo_path = :store_logo_path';
            $params[':store_logo_path'] = $data['store_logo_path'];
        }

        if (array_key_exists('balance', $data)) {
            $fields[] = 'balance = :balance';
            $params[':balance'] = $data['balance'];
        }

        if (empty($fields)) {
            return false;
        }

        $fields[] = 'updated_at = CURRENT_TIMESTAMP';
        $setClause = implode(', ', $fields);

        $query = "UPDATE {$this->table} SET {$setClause} WHERE store_id = :id RETURNING store_id, user_id, store_name, store_description, store_logo_path, balance, created_at, updated_at";
        $stmt = $this->conn->prepare($query);

        foreach ($params as $param => $value) {
            switch ($param) {
                case ':id':
                    $stmt->bindValue($param, $value, PDO::PARAM_INT);
                    break;
                case ':balance':
                    $stmt->bindValue($param, $value, PDO::PARAM_INT);
                    break;
                default:
                    if ($value === null) {
                        $stmt->bindValue($param, null, PDO::PARAM_NULL);
                    } else {
                        $stmt->bindValue($param, $value);
                    }
                    break;
            }
        }

        $stmt->execute();
        return $stmt->fetch();
    }

    public function delete($id) {
        $query = "DELETE FROM {$this->table} WHERE store_id = :id RETURNING store_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return (bool) $stmt->fetchColumn();
    }

    public function adjustBalance(int $storeId, int $delta) {
        $query = "UPDATE {$this->table}
                  SET balance = balance + :delta,
                      updated_at = CURRENT_TIMESTAMP
                  WHERE store_id = :id
                  RETURNING store_id, balance";

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':delta', $delta, PDO::PARAM_INT);
        $stmt->bindValue(':id', $storeId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    }
}

?>