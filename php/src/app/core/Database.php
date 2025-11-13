<?php

/**
 * Class: Database
 * Membuat dan mengatur connection ke database
 */
class Database {

    // PROPERTIES
    private $conn;
    private $config;

    // CONSTRUCTOR
    public function __construct() {
        require_once __DIR__ . '/../../config/database.php';
        $this->config = new DatabaseConfig();
    }

    // CREATE CONNECTION
    public function getConnection() {
        // buat baru kalau belum ada koneksi
        if ($this->conn == null) {
            try {
                // create connection
                $this->conn = new PDO(
                    $this->config->getDSN(),
                    $this->config->getUsername(),
                    $this->config->getPassword()
                );
                // set PDO attributes
                $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);       // handle error as exception
                $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);  // hasil query berupa assoc array
                $this->conn->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);               // native (no emulated) katanya aman dari SQL injection
            } catch (PDOException $e) {
                echo "DB Connection failed: " . $e->getMessage();
            }
        }
        return $this->conn;
    }

    // CLOSE CONNECTION
    public function closeConnection() {
        $this->conn = null;
    }

    // TEST CONNECTION
    public function testConnection() {
        try {
            $conn = $this->getConnection();
            $stmt = $conn->query("SELECT 1 as test");
            $result = $stmt->fetch();
            return $result['test'] === 1;
        } catch (PDOException $e) {
            return false;
        }
    }
}

?>