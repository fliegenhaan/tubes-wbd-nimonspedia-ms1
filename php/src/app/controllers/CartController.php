<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../models/Cart_Item.php';
require_once __DIR__ . '/../models/Product.php';

class CartController {
    private $conn;
    private $cartModel;
    private $productModel;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        $this->cartModel = new Cart_Item($this->conn);
        $this->productModel = new Product($this->conn);
    }

    // GET /api/cart - Mendapatkan isi keranjang
    public function index() {
        $buyer_id = $_REQUEST['auth_user_id'];
        try {
            $cartItems = $this->cartModel->readByBuyerId($buyer_id);
            
            // Group by store
            $cartData = [];
            $storeGroups = [];
            
            foreach ($cartItems as $item) {
                $storeId = $item['store_id'];
                if (!isset($storeGroups[$storeId])) {
                    $storeGroups[$storeId] = [
                        'store_id' => $storeId,
                        'store_name' => $item['store_name'] ?? 'Toko tidak diketahui',
                        'items' => []
                    ];
                }
                $storeGroups[$storeId]['items'][] = $item;
            }
            
            $cartData = array_values($storeGroups);
            
            // Hitung total
            $grandTotal = 0;
            foreach ($cartItems as $item) {
                $grandTotal += $item['price'] * $item['quantity'];
            }
            
            Response::json([
                'data' => $cartItems,
                'cartData' => $cartData,
                'grandTotal' => $grandTotal
            ]);
        } catch (PDOException $e) {
            $this->handleDatabaseException($e);
        }
    }

    // POST /api/cart - Menambah/update item di keranjang
    public function addOrUpdate() {
        $buyer_id = $_REQUEST['auth_user_id'];
        $payload = $this->getJsonInput();

        $validationErrors = $this->validatePayload($payload);
        if (!empty($validationErrors)) {
            Response::json(['error' => 'Validation failed', 'details' => $validationErrors], 422);
        }
        
        $product_id = (int) $payload['product_id'];
        $quantity = (int) $payload['quantity'];

        try {
            // Cek apakah produk ada dan stok mencukupi
            $product = $this->productModel->readById($product_id);
            if (!$product) {
                Response::json(['error' => 'Produk tidak ditemukan'], 404);
            }
            if ($product['stock'] < $quantity) {
                 Response::json(['error' => 'Stok tidak cukup', 'available_stock' => $product['stock']], 409);
            }

            // Cek apakah item sudah ada di keranjang
            $existingItem = $this->cartModel->readByBuyerAndProduct($buyer_id, $product_id);

            if ($existingItem) {
                // Update quantity
                $updatedItem = $this->cartModel->update($existingItem['cart_item_id'], ['quantity' => $quantity]);
                Response::json(['data' => $updatedItem, 'message' => 'Item keranjang diperbarui']);
            } else {
                // Buat baru
                $newItem = $this->cartModel->create([
                    'buyer_id' => $buyer_id,
                    'product_id' => $product_id,
                    'quantity' => $quantity
                ]);
                Response::json(['data' => $newItem, 'message' => 'Item ditambahkan ke keranjang'], 201);
            }
        } catch (PDOException $e) {
            $this->handleDatabaseException($e);
        }
    }

    // DELETE /api/cart/{id} - Menghapus item spesifik
    public function delete($params) {
        $id = isset($params['id']) ? (int) $params['id'] : 0; // cart_item_id
        if ($id <= 0) {
            Response::json(['error' => 'Invalid cart item id'], 400);
        }
        
        $buyer_id = $_REQUEST['auth_user_id'];

        try {
            // Verifikasi kepemilikan item keranjang
            $cartItem = $this->cartModel->readById($id);
            if (!$cartItem) {
                 Response::json(['error' => 'Item keranjang tidak ditemukan'], 404);
            }
            if ($cartItem['buyer_id'] != $buyer_id) {
                Response::json(['error' => 'Forbidden - Bukan item keranjang Anda'], 403);
            }

            $this->cartModel->delete($id);
            Response::json(['message' => 'Item keranjang dihapus']);

        } catch (PDOException $e) {
            $this->handleDatabaseException($e);
        }
    }

    public function updateItem($params) {
        $id = 0;
        if (isset($params['itemId'])) {
            $id = (int) $params['itemId'];
        } elseif (isset($params['id'])) {
            $id = (int) $params['id'];
        }

        if ($id <= 0) {
            Response::json(['error' => 'Invalid cart item id'], 400);
        }

        $buyer_id = $_REQUEST['auth_user_id'];
        $payload = $this->getJsonInput();

        if (!isset($payload['quantity']) || !is_numeric($payload['quantity']) || (int) $payload['quantity'] <= 0) {
            Response::json(['error' => 'Validation failed', 'details' => ['quantity' => 'Kuantitas harus bilangan bulat positif']], 422);
        }

        $quantity = (int) $payload['quantity'];

        try {
            $cartItem = $this->cartModel->readById($id);
            if (!$cartItem) {
                Response::json(['error' => 'Item keranjang tidak ditemukan'], 404);
            }

            if ($cartItem['buyer_id'] != $buyer_id) {
                Response::json(['error' => 'Forbidden - Bukan item keranjang Anda'], 403);
            }

            $product = $this->productModel->readById($cartItem['product_id']);
            if (!$product) {
                Response::json(['error' => 'Produk tidak ditemukan'], 404);
            }

            if ($product['stock'] < $quantity) {
                Response::json(['error' => 'Stok tidak cukup', 'available_stock' => $product['stock']], 409);
            }

            $updatedItem = $this->cartModel->update($id, ['quantity' => $quantity]);
            Response::json(['data' => $updatedItem, 'message' => 'Item keranjang diperbarui']);
        } catch (PDOException $e) {
            $this->handleDatabaseException($e);
        }
    }

    // DELETE /api/cart - Mengosongkan keranjang
    public function clear() {
        $buyer_id = $_REQUEST['auth_user_id'];
        try {
            $this->cartModel->deleteByBuyerId($buyer_id);
            Response::json(['message' => 'Keranjang dikosongkan']);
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

    private function validatePayload(array $payload) {
        $errors = [];
        if (empty($payload['product_id']) || !is_numeric($payload['product_id']) || (int) $payload['product_id'] <= 0) {
            $errors['product_id'] = 'Valid product_id is required';
        }
        if (!isset($payload['quantity']) || !is_numeric($payload['quantity']) || (int) $payload['quantity'] <= 0) {
            $errors['quantity'] = 'Kuantitas harus bilangan bulat positif';
        }
        return $errors;
    }

    private function handleDatabaseException(PDOException $e) {
        Response::json(['error' => 'Database error', 'details' => $e->getMessage()], 500);
    }
}
?>