<?php

class Category {
    private $conn;
    private $table = "category";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create(array $data) {
        $query = "INSERT INTO {$this->table} (category_name) 
                  VALUES (:category_name) 
                  RETURNING category_id, category_name";
        $stmt = $this->conn->prepare($query);

        $stmt->bindValue(':category_name', $data['category_name']);

        $stmt->execute();
        return $stmt->fetch();
    }

    public function readAll() {
        $query = "SELECT category_id, category_name FROM {$this->table} ORDER BY category_name";
        $stmt = $this->conn->query($query);
        return $stmt->fetchAll();
    }

    public function readById($id) {
        $query = "SELECT category_id, category_name FROM {$this->table} WHERE category_id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    }

    public function update($id, array $data) {
        $fields = [];
        $params = [':id' => $id];

        if (array_key_exists('category_name', $data)) {
            $fields[] = 'category_name = :category_name';
            $params[':category_name'] = $data['category_name'];
        }

        if (empty($fields)) {
            return false;
        }

        $setClause = implode(', ', $fields);

        $query = "UPDATE {$this->table} SET {$setClause} WHERE category_id = :id 
                  RETURNING category_id, category_name";
        $stmt = $this->conn->prepare($query);

        foreach ($params as $param => $value) {
            $stmt->bindValue($param, $value, ($param === ':id' ? PDO::PARAM_INT : PDO::PARAM_STR));
        }

        $stmt->execute();
        return $stmt->fetch();
    }

    public function delete($id) {
        $query = "DELETE FROM {$this->table} WHERE category_id = :id RETURNING category_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return (bool) $stmt->fetchColumn();
    }
}

?>