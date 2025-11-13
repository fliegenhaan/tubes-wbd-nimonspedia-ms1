<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../core/FileUpload.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Store.php';
require_once __DIR__ . '/../models/Category_Item.php';

class ProductController {
    private $conn;
    private $productModel;
    private $storeModel;
    private $categoryItemModel;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        $this->productModel = new Product($this->conn);
        $this->storeModel = new Store($this->conn);
        $this->categoryItemModel = new Category_Item($this->conn);
    }

    public function index($params = []) {
        $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
        $perPage = isset($_GET['per_page']) ? (int) $_GET['per_page'] : 12;

        $page = $page > 0 ? $page : 1;
        $perPage = $perPage > 0 ? $perPage : 12;
        $perPage = $perPage > 50 ? 50 : $perPage;

        $filters = [];
        if (!empty($_GET['search'])) {
            $filters['search'] = trim($_GET['search']);
        }
        if (!empty($_GET['store_id']) && is_numeric($_GET['store_id'])) {
            $filters['store_id'] = (int) $_GET['store_id'];
        }

        $offset = ($page - 1) * $perPage;

        try {
            $result = $this->productModel->getAllProducts($perPage, $offset, $filters);
            $total = (int) ($result['total'] ?? 0);

            Response::json([
                'data' => $result['data'] ?? [],
                'pagination' => [
                    'page' => $page,
                    'per_page' => $perPage,
                    'total' => $total,
                    'total_pages' => $perPage > 0 ? (int) ceil($total / $perPage) : 0
                ],
                'filters' => [
                    'search' => $filters['search'] ?? null,
                    'store_id' => $filters['store_id'] ?? null
                ]
            ]);
        } catch (PDOException $e) {
            $this->handleDatabaseException($e);
        }
    }
    
    public function indexByStore($params) {
         $store_id = isset($params['id']) ? (int) $params['id'] : 0;
         if ($store_id <= 0) {
            Response::json(['error' => 'Invalid store id'], 400);
         }
         try {
            // 1. Ambil data produk dasar
            $products = $this->productModel->readByStoreId($store_id);
            
            // 2. Loop dan tambahkan kategori untuk setiap produk
            // (sebenernya ini N+1 query, tapi kayaknya masih OK buat web kecil)
            $productsWithCategories = [];
            foreach ($products as $product) {
                // Ambil kategori dari Category_Item model
                $product['categories'] = $this->categoryItemModel->readByProductId($product['product_id']);
                $productsWithCategories[] = $product;
            }

            Response::json(['data' => $productsWithCategories]);
            
        } catch (PDOException $e) {
            $this->handleDatabaseException($e);
        }
    }

    public function show($params) {
        $id = isset($params['id']) ? (int) $params['id'] : 0;
        if ($id <= 0) {
            Response::json(['error' => 'Invalid product id'], 400);
        }

        try {
            $product = $this->productModel->readById($id);
            if (!$product) {
                Response::json(['error' => 'Produk tidak ditemukan'], 404);
            }
            
            // Dapatkan juga kategori
            $product['categories'] = $this->categoryItemModel->readByProductId($id);
            
            Response::json(['data' => $product]);
        } catch (PDOException $e) {
            $this->handleDatabaseException($e);
        }
    }

    public function create() {
        // Ambil data dari $_POST, bukan JSON
        $payload = $_POST; 
        
        $auth_user_id = $_REQUEST['auth_user_id']; // dari Middleware Auth

        // Validasi inline karena pakai $_POST
        $errors = $this->validatePayload($payload);
        if (!empty($errors)) {
            Response::json(['error' => 'Validation failed', 'details' => $errors], 422);
        }

        try {
            // Verifikasi kepemilikan Toko (SELLER)
            $store = $this->storeModel->readById((int)$payload['store_id']);
            if (!$store || $store['user_id'] != $auth_user_id) {
                Response::json(['error' => 'Forbidden - Anda tidak memiliki toko ini'], 403);
            }
            
            // Handle file upload
            $imagePath = null;
            if (isset($_FILES['productImage']) && $_FILES['productImage']['error'] !== UPLOAD_ERR_NO_FILE) {
                $uploadResult = FileUpload::uploadImage($_FILES['productImage'], 'uploads/products');
                
                if (!$uploadResult['success']) {
                    Response::json([
                        'error' => 'File upload gagal', 
                        'details' => ['productImage' => $uploadResult['error']]
                    ], 422);
                }
                
                $imagePath = $uploadResult['path'];
            }

            $this->conn->beginTransaction();

            $productData = [
                'store_id' => (int) $payload['store_id'],
                'product_name' => trim($payload['product_name']),
                'product_description' => !empty(trim($payload['product_description'] ?? '')) ? trim($payload['product_description']) : null,
                'price' => (int) $payload['price'],
                'stock' => (int) $payload['stock'],
                'main_image_path' => $imagePath
            ];
            
            $product = $this->productModel->create($productData);
            
            // Handle kategori
            // Form mengirim 'category_id' (tunggal), ubah jadi array
            $categoryIds = [];
            if (!empty($payload['category_id'])) {
                $categoryIds = [(int) $payload['category_id']];
            }
            
            if (!empty($categoryIds)) {
                foreach ($categoryIds as $category_id) {
                    $this->categoryItemModel->create([
                        'category_id' => (int) $category_id,
                        'product_id' => $product['product_id']
                    ]);
                }
            }
            
            $this->conn->commit();
            
            // Ambil data lengkap untuk dikembalikan
            $product['categories'] = $this->categoryItemModel->readByProductId($product['product_id']);
            Response::json(['data' => $product], 201);

        } catch (Exception $e) {
            $this->conn->rollBack();
            $this->handleDatabaseException($e);
        }
    }

    public function update($params) {
        $id = isset($params['id']) ? (int) $params['id'] : 0;
        if ($id <= 0) {
            Response::json(['error' => 'Invalid product id'], 400);
        }
        
        $auth_user_id = $_REQUEST['auth_user_id'];
        
        // Ambil data dari $_POST, bukan JSON
        $payload = $_POST;

        try {
            // Verifikasi kepemilikan produk
            $product = $this->productModel->readById($id);
            if (!$this->checkProductOwnership($product, $auth_user_id)) {
                 Response::json(['error' => 'Forbidden - Anda tidak memiliki produk ini'], 403);
            }

            // Validasi payload dari $_POST
            $validationErrors = $this->validateUpdatePayload($payload);
            if (!empty($validationErrors)) {
                Response::json(['error' => 'Validation failed', 'details' => $validationErrors], 422);
            }

            // Data untuk diupdate ke model
            $data = [
                'product_name' => trim($payload['product_name']),
                'product_description' => $payload['product_description'] ?? null,
                'price' => (int) $payload['price'],
                'stock' => (int) $payload['stock'],
            ];
            
            // Handle file upload HANYA JIKA ada file baru
            if (isset($_FILES['productImage']) && $_FILES['productImage']['error'] !== UPLOAD_ERR_NO_FILE) {
                $uploadResult = FileUpload::uploadImage($_FILES['productImage'], 'uploads/products');
                
                if (!$uploadResult['success']) {
                    Response::json([
                        'error' => 'File upload gagal', 
                        'details' => ['productImage' => $uploadResult['error']]
                    ], 422);
                }
                
                // Delete old image if exists
                if (!empty($product['main_image_path'])) {
                    FileUpload::deleteFile($product['main_image_path']);
                }
                
                $data['main_image_path'] = $uploadResult['path'];
            }

            $this->conn->beginTransaction();
            
            // Update data produk
            $product = $this->productModel->update($id, $data);
            
            // Handle update kategori (tunggal dari form)
            if (isset($payload['category_id'])) {
                $this->categoryItemModel->deleteByProductId($id); // Hapus kategori lama
                $this->categoryItemModel->create([ // Tambah kategori baru
                    'category_id' => (int) $payload['category_id'],
                    'product_id' => $id
                ]);
            }
            
            $this->conn->commit();
            
            $product['categories'] = $this->categoryItemModel->readByProductId($id);
            Response::json(['data' => $product]);

        } catch (Exception $e) {
            $this->conn->rollBack();
            $this->handleDatabaseException($e);
        }
    }

    public function delete($params) {
        $id = isset($params['id']) ? (int) $params['id'] : 0;
        if ($id <= 0) {
            Response::json(['error' => 'Invalid product id'], 400);
        }
        
        $auth_user_id = $_REQUEST['auth_user_id'];

        try {
            // Verifikasi kepemilikan produk
            $product = $this->productModel->readById($id);
            if (!$this->checkProductOwnership($product, $auth_user_id)) {
                 Response::json(['error' => 'Forbidden - Anda tidak memiliki produk ini'], 403);
            }

            // Delete product image if exists
            if (!empty($product['main_image_path'])) {
                FileUpload::deleteFile($product['main_image_path']);
            }

            $deleted = $this->productModel->delete($id); // Soft delete
            if (!$deleted) {
                Response::json(['error' => 'Produk tidak ditemukan atau sudah dihapus'], 404);
            }

            Response::json(['message' => 'Produk berhasil dihapus (soft)']);
        } catch (PDOException $e) {
            $this->handleDatabaseException($e);
        }
    }
    
    // Helper untuk cek kepemilikan produk
    private function checkProductOwnership($product, $auth_user_id) {
        if (!$product) {
            Response::json(['error' => 'Produk tidak ditemukan'], 404);
        }
        $store = $this->storeModel->readById($product['store_id']);
        if (!$store || $store['user_id'] != $auth_user_id) {
           return false;
        }
        return true;
    }

    private function getJsonInput() {
        $rawInput = file_get_contents('php://input');
        $decoded = json_decode($rawInput, true);
        if ($rawInput !== '' && $decoded === null && json_last_error() !== JSON_ERROR_NONE) {
            Response::json(['error' => 'Invalid JSON payload'], 400);
        }
        return is_array($decoded) ? $decoded : [];
    }

    private function validatePayload(array $payload) {
        $errors = [];
        $requiredFields = ['store_id', 'product_name', 'price', 'stock'];
        
        foreach ($requiredFields as $field) {
            if (!isset($payload[$field]) || $payload[$field] === '') {
                $errors[$field] = 'Bidang ini diperlukan';
            }
        }
        
        // Validasi store_id
        if (isset($payload['store_id']) && (!is_numeric($payload['store_id']) || (int) $payload['store_id'] <= 0)) {
            $errors['store_id'] = 'Invalid Store ID';
        }
        
        // Validasi price
        if (isset($payload['price']) && (!is_numeric($payload['price']) || (int) $payload['price'] < 0)) {
            $errors['price'] = 'Harga harus bilangan non-negatif';
        }
        
         // Validasi stock
         if (isset($payload['stock']) && (!is_numeric($payload['stock']) || (int) $payload['stock'] < 0)) {
            $errors['stock'] = 'Stok harus bilangan non-negatif';
        }
        
        // Validasi untuk kategori tunggal dari form
        if (!isset($payload['category_id']) || $payload['category_id'] === '') {
             $errors['category_id'] = 'Kategori diperlukan';
        }
        
        // Validasi file upload (dasar)
        if (!isset($_FILES['productImage']) || $_FILES['productImage']['error'] != 0) {
             $errors['productImage'] = 'Gambar produk diperlukan';
        }

        return $errors;
    }

    /**
     * Validasi payload untuk update dari $_POST
     */
    private function validateUpdatePayload(array $payload) {
        $errors = [];
        $requiredFields = ['product_name', 'price', 'stock', 'category_id'];
        
        foreach ($requiredFields as $field) {
            if (!isset($payload[$field]) || $payload[$field] === '') {
                $errors[$field] = 'Bidang ini diperlukan';
            }
        }
        
        if (isset($payload['price']) && (!is_numeric($payload['price']) || (int) $payload['price'] < 0)) {
            $errors['price'] = 'Harga harus bilangan non-negatif';
        }
         if (isset($payload['stock']) && (!is_numeric($payload['stock']) || (int) $payload['stock'] < 0)) {
            $errors['stock'] = 'Stok harus bilangan non-negatif';
        }
        if (isset($payload['category_id']) && (!is_numeric($payload['category_id']))) {
             $errors['category_id'] = 'Invalid category';
        }

        // Validasi file (jika diunggah) - opsional
        if (isset($_FILES['productImage']) && $_FILES['productImage']['error'] == 0) {
        }

        return $errors;
    }

    private function handleDatabaseException(Exception $e) {
        if ($e instanceof PDOException && $e->getCode() === '23505') {
            Response::json(['error' => 'Terdapat duplikat key', 'details' => $e->getMessage()], 409);
        }
        Response::json(['error' => 'Database or application error', 'details' => $e->getMessage()], 500);
    }
}
?>