<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../core/FileUpload.php';
require_once __DIR__ . '/../models/Store.php';

class StoreController {
    private $conn;
    private $storeModel;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        $this->storeModel = new Store($this->conn);
    }

    public function index() {
        try {
            $stores = $this->storeModel->readAll();
            Response::json(['data' => $stores]);
        } catch (PDOException $e) {
            $this->handleDatabaseException($e);
        }
    }

    public function show($params) {
        $id = isset($params['id']) ? (int) $params['id'] : 0;
        if ($id <= 0) {
            Response::json(['error' => 'Invalid store id'], 400);
        }

        try {
            $store = $this->storeModel->readById($id);
            if (!$store) {
                Response::json(['error' => 'Store not found'], 404);
            }

            Response::json(['data' => $store]);
        } catch (PDOException $e) {
            $this->handleDatabaseException($e);
        }
    }

    public function getMyStore() {
        $userId = isset($_REQUEST['auth_user_id']) ? (int) $_REQUEST['auth_user_id'] : 0;

    // Debug logging
    error_log("=== getMyStore() Debug ===");
    error_log("auth_user_id dari REQUEST: " . ($_REQUEST['auth_user_id'] ?? 'TIDAK DISET'));
    error_log("userId setelah cast: " . $userId);

        if ($userId <= 0) {
            error_log("ERROR: userId <= 0, mengembalikan 401");
            Response::json(['error' => 'Unauthorized'], 401);
        }

        try {
            error_log("Memanggil storeModel->readByUserId($userId)");
            $store = $this->storeModel->readByUserId($userId);
            error_log("Hasil store: " . ($store ? json_encode($store) : 'NULL'));

            if (!$store) {
                // Hapus cookie lama jika ada
                if (!headers_sent()) {
                    setcookie('store_id', '', time() - 3600, '/');
                }
                error_log("Toko tidak ditemukan untuk user_id: $userId, mengembalikan 404");
                Response::json(['error' => 'Toko tidak ditemukan untuk pengguna ini', 'data' => null], 404);
            }

            // Simpan cookie store_id untuk kemudahan route web
            if (!headers_sent()) {
                setcookie('store_id', (string) $store['store_id'], [
                    'expires' => time() + 30 * 24 * 60 * 60,
                    'path' => '/',
                    'httponly' => false,
                    'samesite' => 'Lax'
                ]);
                error_log("Cookie diset: store_id=" . $store['store_id']);
            }

            error_log("Mengembalikan data toko berhasil");
            Response::json(['data' => $store], 200);
        } catch (PDOException $e) {
            error_log("PDOException di getMyStore: " . $e->getMessage());
            $this->handleDatabaseException($e);
        }
    }

    public function create() {
        $payload = $this->getJsonInput();

    // Debug logging
    error_log("=== create() Debug ===");
    error_log("Payload diterima: " . json_encode($payload));
    error_log("auth_user_id dari REQUEST: " . ($_REQUEST['auth_user_id'] ?? 'TIDAK DISET'));

        // Validate required fields
        $validationErrors = $this->validatePayload($payload, ['store_name']);
        if (!empty($validationErrors)) {
            error_log("Validation failed: " . json_encode($validationErrors));
            Response::json(['error' => 'Validation failed', 'details' => $validationErrors], 422);
        }

        // Get user ID from session (Auth middleware)
        $authUserId = isset($_REQUEST['auth_user_id']) ? (int) $_REQUEST['auth_user_id'] : 0;
    error_log("authUserId setelah cast: " . $authUserId);
        
        if ($authUserId <= 0) {
            error_log("ERROR: authUserId <= 0, mengembalikan 401");
            Response::json(['error' => 'Tidak berwenang'], 401);
        }

        try {
            // Check if user already has a store
            error_log("Memeriksa keberadaan toko untuk user_id: $authUserId");
            $existingStore = $this->storeModel->readByUserId($authUserId);
            error_log("Hasil pengecekan toko sebelumnya: " . ($existingStore ? json_encode($existingStore) : 'NULL'));
            
            if ($existingStore) {
                error_log("Pengguna sudah memiliki toko, mengembalikan 409");
                Response::json(['error' => 'Pengguna sudah memiliki toko. Setiap penjual hanya boleh memiliki satu toko.'], 409);
            }

            $storeData = [
                'user_id' => $authUserId,
                'store_name' => trim($payload['store_name']),
                'store_description' => $payload['store_description'] ?? null,
                'store_logo_path' => $payload['store_logo_path'] ?? null,
                'balance' => isset($payload['balance']) ? (int) $payload['balance'] : 0,
            ];
            error_log("Membuat toko dengan data: " . json_encode($storeData));

            $store = $this->storeModel->create($storeData);
            error_log("Toko dibuat: " . json_encode($store));

            // Set cookie to help web pages recognize store context
            if (!headers_sent()) {
                setcookie('store_id', (string) $store['store_id'], [
                    'expires' => time() + 30 * 24 * 60 * 60,
                    'path' => '/',
                    'httponly' => false,
                    'samesite' => 'Lax'
                ]);
                error_log("Cookie diset: store_id=" . $store['store_id']);
            }

            error_log("Mengembalikan 201 dengan data toko");
            Response::json(['data' => $store], 201);
        } catch (PDOException $e) {
            error_log("PDOException di create: " . $e->getMessage());
            $this->handleDatabaseException($e);
        }
    }

    public function update($params) {
        $id = isset($params['id']) ? (int) $params['id'] : 0;
        if ($id <= 0) {
            Response::json(['error' => 'ID toko tidak valid'], 400);
        }

        // Accept both JSON and form submissions
        $payload = $_POST;
        if (empty($payload)) {
            $payload = $this->getJsonInput();
        }
        
        // Pastikan kepemilikan: hanya pemilik yang dapat memperbarui
        $authUserId = isset($_REQUEST['auth_user_id']) ? (int) $_REQUEST['auth_user_id'] : 0;
        if ($authUserId <= 0) {
            Response::json(['error' => 'Tidak berwenang'], 401);
        }
        
        // Fetch store to verify owner
        $existing = $this->storeModel->readById($id);
        if (!$existing) {
            Response::json(['error' => 'Toko tidak ditemukan'], 404);
        }
        if ((int)$existing['user_id'] !== $authUserId) {
            Response::json(['error' => 'Terlarang - Anda tidak memiliki toko ini'], 403);
        }

        // Validasi dasar
        if (empty($payload['store_name'])) {
            Response::json(['error' => 'Validation failed', 'details' => ['store_name' => 'Nama toko diperlukan']], 422);
        }

        // Siapkan data dari payload
        $data = [
            'store_name' => trim($payload['store_name']),
            'store_description' => $payload['store_description'] ?? null,
        ];

        // Handle file upload jika ada file baru
        if (isset($_FILES['store_logo']) && $_FILES['store_logo']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadResult = FileUpload::uploadImage($_FILES['store_logo'], 'uploads/stores');
            
            if (!$uploadResult['success']) {
                Response::json([
                    'error' => 'File upload gagal', 
                    'details' => ['store_logo' => $uploadResult['error']]
                ], 422);
            }
            
            // Delete old logo if exists
            if (!empty($existing['store_logo_path'])) {
                FileUpload::deleteFile($existing['store_logo_path']);
            }
            
            $data['store_logo_path'] = $uploadResult['path'];
        }

        if (empty($data)) {
            Response::json(['error' => 'Tidak ada field valid untuk diperbarui'], 400);
        }

        try {
            $store = $this->storeModel->update($id, $data);
            if (!$store) {
                Response::json(['error' => 'Toko tidak ditemukan atau tidak ada perubahan yang diterapkan'], 404);
            }

            Response::json(['data' => $store]);
        } catch (PDOException $e) {
            $this->handleDatabaseException($e);
        }
    }

    public function delete($params) {
        $id = isset($params['id']) ? (int) $params['id'] : 0;
        if ($id <= 0) {
            Response::json(['error' => 'ID toko tidak valid'], 400);
        }

        try {
            // Get store data to delete logo file
            $store = $this->storeModel->readById($id);
            
            // Delete store logo if exists
            if ($store && !empty($store['store_logo_path'])) {
                FileUpload::deleteFile($store['store_logo_path']);
            }
            
            $deleted = $this->storeModel->delete($id);
            if (!$deleted) {
                Response::json(['error' => 'Toko tidak ditemukan'], 404);
            }
            // Hapus cookie
            if (!headers_sent()) {
                setcookie('store_id', '', time() - 3600, '/');
            }
            Response::json(['message' => 'Toko berhasil dihapus']);
        } catch (PDOException $e) {
            $this->handleDatabaseException($e);
        }
    }

    private function getJsonInput() {
        $rawInput = file_get_contents('php://input');
        $decoded = json_decode($rawInput, true);

        if ($rawInput !== '' && $decoded === null && json_last_error() !== JSON_ERROR_NONE) {
            Response::json(['error' => 'Invalid JSON payload'], 400);
        }

        return is_array($decoded) ? $decoded : [];
    }

    private function validatePayload(array $payload, array $requiredFields) {
        $errors = [];

        foreach ($requiredFields as $field) {
            if (!isset($payload[$field]) || $payload[$field] === '') {
                $errors[$field] = 'Bidang ini diperlukan';
            }
        }

        if (isset($payload['user_id']) && (!is_numeric($payload['user_id']) || (int) $payload['user_id'] <= 0)) {
            $errors['user_id'] = 'User id must be a positive integer';
        }

        if (isset($payload['store_name']) && trim($payload['store_name']) === '') {
            $errors['store_name'] = 'Store name cannot be empty';
        }

        if (isset($payload['balance']) && !is_numeric($payload['balance'])) {
            $errors['balance'] = 'Balance must be numeric';
        }

        return $errors;
    }

    private function handleDatabaseException(PDOException $e) {
        $sqlState = $e->getCode();
        $errorMessage = $e->getMessage();
        
        if ($sqlState === '23505') { // unique_violation in PostgreSQL
            // Check if it's store_name or user_id constraint
            if (strpos($errorMessage, 'store_name') !== false) {
                Response::json(['error' => 'Store name already exists. Please choose a different name.'], 409);
            } elseif (strpos($errorMessage, 'user_id') !== false) {
                Response::json(['error' => 'You already have a store. Each seller can only have one store.'], 409);
            } else {
                Response::json(['error' => 'Terdapat duplikat key', 'details' => $errorMessage], 409);
            }
        }

        Response::json(['error' => 'Database error', 'details' => $e->getMessage()], 500);
    }
}

?>
