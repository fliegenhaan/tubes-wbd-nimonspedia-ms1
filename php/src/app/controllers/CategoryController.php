<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../models/Category.php';

class CategoryController {
    private $conn;
    private $categoryModel;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        $this->categoryModel = new Category($this->conn);
    }

    public function index() {
        try {
            $categories = $this->categoryModel->readAll();
            Response::json(['data' => $categories]);
        } catch (PDOException $e) {
            $this->handleDatabaseException($e);
        }
    }

    public function show($params) {
        $id = isset($params['id']) ? (int) $params['id'] : 0;
        if ($id <= 0) {
            Response::json(['error' => 'Invalid category id'], 400);
        }

        try {
            $category = $this->categoryModel->readById($id);
            if (!$category) {
                Response::json(['error' => 'Kategori tidak ditemukan'], 404);
            }
            Response::json(['data' => $category]);
        } catch (PDOException $e) {
            $this->handleDatabaseException($e);
        }
    }

    public function create() {
        $payload = $this->getJsonInput();

        if (empty($payload['category_name'])) {
            Response::json(['error' => 'Validation failed', 'details' => ['category_name' => 'Bidang ini harus diisi']], 422);
        }

        try {
            $category = $this->categoryModel->create(['category_name' => trim($payload['category_name'])]);
            Response::json(['data' => $category], 201);
        } catch (PDOException $e) {
            $this->handleDatabaseException($e);
        }
    }

    public function update($params) {
        $id = isset($params['id']) ? (int) $params['id'] : 0;
        if ($id <= 0) {
            Response::json(['error' => 'Invalid category id'], 400);
        }

        $payload = $this->getJsonInput();
        if (empty($payload['category_name'])) {
            Response::json(['error' => 'Validation failed', 'details' => ['category_name' => 'Bidang ini diperlukan']], 422);
        }
        
        $data = ['category_name' => trim($payload['category_name'])];

        try {
            $category = $this->categoryModel->update($id, $data);
            if (!$category) {
                Response::json(['error' => 'Kategori tidak ditemukan or no changes applied'], 404);
            }
            Response::json(['data' => $category]);
        } catch (PDOException $e) {
            $this->handleDatabaseException($e);
        }
    }

    public function delete($params) {
        $id = isset($params['id']) ? (int) $params['id'] : 0;
        if ($id <= 0) {
            Response::json(['error' => 'Invalid category id'], 400);
        }

        try {
            $deleted = $this->categoryModel->delete($id);
            if (!$deleted) {
                Response::json(['error' => 'Kategori tidak ditemukan'], 404);
            }
            Response::json(['message' => 'Category deleted successfully']);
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

    private function handleDatabaseException(PDOException $e) {
        if ($e->getCode() === '23505') {
            Response::json(['error' => 'Nama kategori duplikat'], 409);
        }
        Response::json(['error' => 'Database error', 'details' => $e->getMessage()], 500);
    }
}
?>