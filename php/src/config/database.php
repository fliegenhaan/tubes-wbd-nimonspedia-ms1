<?php

/**
 * Class: DatabaseConfig
 * Menyimpan settingan ke database
 * Tidak membuat koneksi langsung
 */
class DatabaseConfig {
    
    // PROPERTIES - Ambil dari environment variables dengan fallback ke default
    private $host;
    private $port;
    private $db_name;
    private $username;
    private $password;

    public function __construct() {
        // Baca dari environment variables, fallback ke default jika tidak ada
        $this->host = getenv('DB_HOST') ?: 'db';
        $this->port = getenv('DB_PORT') ?: '5432';
        $this->db_name = getenv('DB_NAME') ?: 'tokped_db';
        $this->username = getenv('DB_USER') ?: 'tokped_user';
        $this->password = getenv('DB_PASS') ?: 'tokped_password123';
    }

    // DATA SOURCE NAME
    public function getDSN() {
        return  "pgsql:host=" . $this->host .
                ";port=" . $this->port . 
                ";dbname=" . $this->db_name;
    }

    // GETTER METHOD
    public function getUsername() {
        return $this->username;
    }
    public function getPassword() {
        return $this->password;
    }

    // GET ALL CONFIG
    public function getConfig() {
        return [
            'dsn' => $this->getDSN(),
            'username' => $this->getUsername(),
            'password' => $this->getPassword()
        ];
    }
}

?>