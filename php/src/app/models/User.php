<?php

class User {
    private $conn;
    private $table = "users";    // Nama tabel (sesuai dengan init_db.sql)

    // Atribut-atribut kolom
    public $user_id;
    public $email;
    public $user_password;
    public $user_role;          // ENUM('BUYER','SELLER')
    public $username;
    public $name;
    public $user_address;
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

    // Find user by email
    public function findByEmail($email) {
        $query = "SELECT user_id, email, user_password, user_role, username, name, user_address, balance, created_at, updated_at FROM {$this->table} WHERE email = :email";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':email', $email);
        $stmt->execute();
        return $stmt->fetch();
    }

    // Find user by username
    public function findByUsername($username) {
        $query = "SELECT user_id, email, user_password, user_role, username, name, user_address, balance, created_at, updated_at FROM {$this->table} WHERE username = :username";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':username', $username);
        $stmt->execute();
        return $stmt->fetch();
    }

    // Find user by ID
    public function findById($id) {
    $query = "SELECT user_id, email, user_role, username, name, user_address, balance, created_at, updated_at FROM {$this->table} WHERE user_id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    }

    // Find user by ID including password (for internal use only)
    public function findByIdWithPassword($id) {
    $query = "SELECT user_id, email, user_password, user_role, username, name, user_address, balance, created_at, updated_at FROM {$this->table} WHERE user_id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    }

    // Create new user
    public function create(array $data) {
    $query = "INSERT INTO {$this->table} (email, user_password, user_role, username, name, user_address, balance) 
          VALUES (:email, :password, :role, :username, :name, :address, :balance) 
          RETURNING user_id, email, user_role, username, name, user_address, balance, created_at, updated_at";
        $stmt = $this->conn->prepare($query);

        $stmt->bindValue(':email', $data['email']);
        $stmt->bindValue(':password', $data['password']);
        $stmt->bindValue(':role', $data['role'] ?? 'BUYER');
    $stmt->bindValue(':username', $data['username']);
    $stmt->bindValue(':name', $data['name']);
        $stmt->bindValue(':address', $data['address'] ?? null, PDO::PARAM_NULL);
        $stmt->bindValue(':balance', $data['balance'] ?? 0, PDO::PARAM_INT);

        $stmt->execute();
        return $stmt->fetch();
    }

    // Update user
    public function update($id, array $data) {
        $fields = [];
        $params = [':id' => $id];

        if (array_key_exists('username', $data)) {
            $fields[] = 'username = :username';
            $params[':username'] = $data['username'];
        }

        if (array_key_exists('name', $data)) {
            $fields[] = 'name = :name';
            $params[':name'] = $data['name'];
        }

        if (array_key_exists('user_address', $data)) {
            $fields[] = 'user_address = :address';
            $params[':address'] = $data['user_address'];
        }

        if (array_key_exists('balance', $data)) {
            $fields[] = 'balance = :balance';
            $params[':balance'] = $data['balance'];
        }

        if (array_key_exists('user_password', $data)) {
            $fields[] = 'user_password = :password';
            $params[':password'] = $data['user_password'];
        }

        if (empty($fields)) {
            return false;
        }

        $fields[] = 'updated_at = CURRENT_TIMESTAMP';
        $setClause = implode(', ', $fields);

    $query = "UPDATE {$this->table} SET {$setClause} WHERE user_id = :id 
          RETURNING user_id, email, user_role, username, name, user_address, balance, created_at, updated_at";
        $stmt = $this->conn->prepare($query);

        foreach ($params as $param => $value) {
            if ($param === ':id' || $param === ':balance') {
                $stmt->bindValue($param, $value, PDO::PARAM_INT);
            } else {
                $stmt->bindValue($param, $value);
            }
        }

        $stmt->execute();
        return $stmt->fetch();
    }

    // Increment/decrement user balance safely
    public function adjustBalance(int $id, int $delta) {
        $query = "UPDATE {$this->table}
                  SET balance = balance + :delta,
                      updated_at = CURRENT_TIMESTAMP
                  WHERE user_id = :id
                  RETURNING user_id, balance";

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':delta', $delta, PDO::PARAM_INT);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    }
}

?>