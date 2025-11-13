<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../core/Session.php';
require_once __DIR__ . '/../models/Orders.php';
require_once __DIR__ . '/../models/Order_Items.php';
require_once __DIR__ . '/../models/Cart_Item.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Store.php';
require_once __DIR__ . '/../models/User.php';

class OrderController {
    private $conn;
    private $orderModel;
    private $orderItemsModel;
    private $cartModel;
    private $productModel;
    private $storeModel;
    private $userModel;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        $this->orderModel = new Orders($this->conn);
        $this->orderItemsModel = new Order_Items($this->conn);
        $this->cartModel = new Cart_Item($this->conn);
        $this->productModel = new Product($this->conn);
        $this->storeModel = new Store($this->conn);
        $this->userModel = new User($this->conn);
    }

    /**
     * POST /api/orders
     * Checkout: Membuat pesanan dari keranjang (BUYER)
     * 
     * PENTING: Sistem akan otomatis memisahkan order berdasarkan toko.
     * - Jika buyer membeli dari 1 toko → 1 order dibuat
     * - Jika buyer membeli dari 3 toko → 3 order terpisah dibuat
     * 
     * Setiap order hanya berisi items dari 1 toko yang sama.
     */
    public function create() {
        $buyer_id = $_REQUEST['auth_user_id'];
        $payload = $this->getJsonInput();
        
        $shipping_address = $payload['shipping_address'] ?? null;
        if (empty($shipping_address)) {
            // Jika tidak ada di payload, coba ambil dari profil user
            $user = $this->userModel->findById($buyer_id);
            $shipping_address = $user['user_address'];
        }
        if (empty($shipping_address)) {
             Response::json(['error' => 'Validation failed', 'details' => ['shipping_address' => 'Alamat pengiriman diperlukan']], 422);
        }

        try {
            $cartItems = $this->cartModel->readByBuyerId($buyer_id);
            if (empty($cartItems)) {
                Response::json(['error' => 'Keranjang kosong'], 400);
            }

            // 1. KELOMPOKKAN ITEMS BERDASARKAN STORE_ID
            // Ini memastikan setiap toko mendapat order terpisah
            $itemsByStore = [];
            foreach ($cartItems as $item) {
                $itemsByStore[$item['store_id']][] = $item;
            }

            $buyer = $this->userModel->findById($buyer_id);
            if (!$buyer) {
                Response::json(['error' => 'Buyer tidak ditemukan'], 404);
            }

            $preparedOrders = [];
            $grandTotal = 0;

            foreach ($itemsByStore as $store_id => $items) {
                $total_price = 0;
                $productUpdates = [];

                foreach ($items as $item) {
                    $product = $this->productModel->readById($item['product_id']);
                    if (!$product) {
                        throw new Exception('Produk tidak ditemukan saat checkout');
                    }
                    if ($product['stock'] < $item['quantity']) {
                        throw new Exception("Stok tidak cukup untuk produk: {$product['product_name']}");
                    }

                    $subtotal = $product['price'] * $item['quantity'];
                    $total_price += $subtotal;

                    $productUpdates[] = [
                        'product_id' => $product['product_id'],
                        'new_stock' => $product['stock'] - $item['quantity'],
                        'item_data' => [
                            'product_id' => $product['product_id'],
                            'quantity' => $item['quantity'],
                            'price_at_order' => $product['price'],
                            'subtotal' => $subtotal
                        ]
                    ];
                }

                $preparedOrders[] = [
                    'store_id' => $store_id,
                    'items' => $items,
                    'total_price' => $total_price,
                    'productUpdates' => $productUpdates
                ];

                $grandTotal += $total_price;
            }

            if ($grandTotal <= 0) {
                Response::json(['error' => 'Total pesanan tidak valid'], 400);
            }

            if ($buyer['balance'] < $grandTotal) {
                Response::json([
                    'error' => 'Saldo tidak mencukupi',
                    'details' => [
                        'required' => $grandTotal,
                        'balance' => $buyer['balance']
                    ]
                ], 409);
            }

            $this->conn->beginTransaction();

            $updatedBuyer = $this->adjustBuyerBalance($buyer_id, -$grandTotal);
            if (!$updatedBuyer) {
                throw new Exception('Gagal memperbarui saldo buyer');
            }

            $createdOrders = [];

            foreach ($preparedOrders as $orderData) {
                $order = $this->orderModel->create([
                    'buyer_id' => $buyer_id,
                    'store_id' => $orderData['store_id'],
                    'total_price' => $orderData['total_price'],
                    'shipping_address' => $shipping_address,
                    'held_amount' => $orderData['total_price']
                ]);

                foreach ($orderData['productUpdates'] as $update) {
                    $this->orderItemsModel->create(array_merge(
                        $update['item_data'],
                        ['order_id' => $order['order_id']]
                    ));
                    $this->productModel->update($update['product_id'], ['stock' => $update['new_stock']]);
                }

                $createdOrders[] = $order;
            }

            $this->cartModel->deleteByBuyerId($buyer_id);

            $this->conn->commit();

            Response::json([
                'message' => 'Pesanan berhasil dibuat',
                'data' => $createdOrders,
                'balance' => $updatedBuyer['balance']
            ], 201);

        } catch (Exception $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            $this->handleDatabaseException($e);
        }
    }

    /**
     * GET /api/orders
     * Mendapatkan daftar pesanan (BUYER atau SELLER)
     */
    public function index() {
        $user_id = $_REQUEST['auth_user_id'];
        $user_role = $_REQUEST['auth_user_role'];

        try {
            if ($user_role === 'BUYER') {
                $orders = $this->orderModel->readByBuyerId($user_id);
            } else { // SELLER
                $store = $this->storeModel->readByUserId($user_id);
                if (!$store) {
                    Response::json(['data' => []]); // Seller ini tidak punya toko
                }
                $orders = $this->orderModel->readByStoreId($store['store_id']);
            }
            
            // Load order items for each order
            foreach ($orders as &$order) {
                $order['items'] = $this->orderItemsModel->readByOrderId($order['order_id']);
            }
            
            Response::json(['data' => $orders]);
        } catch (PDOException $e) {
            $this->handleDatabaseException($e);
        }
    }

    /**
     * GET /api/orders/{id}
     * Melihat detail pesanan (BUYER atau SELLER)
     */
    public function show($params) {
        $id = isset($params['id']) ? (int) $params['id'] : 0;
        if ($id <= 0) {
            Response::json(['error' => 'Invalid order id'], 400);
        }
        
        $user_id = $_REQUEST['auth_user_id'];

        try {
            $order = $this->orderModel->readById($id);
            if (!$order) {
                 Response::json(['error' => 'Pesanan tidak ditemukan'], 404);
            }

            // Verifikasi kepemilikan (harus Buyer ATAU Seller toko tsb)
            $store = $this->storeModel->readById($order['store_id']);
            
            if ($order['buyer_id'] != $user_id && $store['user_id'] != $user_id) {
                 Response::json(['error' => 'Forbidden - Anda tidak boleh melihat order ini'], 403);
            }

            // Get informasi buyer
            $buyer = $this->userModel->findById($order['buyer_id']);
            if ($buyer) {
                $order['buyer_name'] = $buyer['name'];
                $order['buyer_username'] = $buyer['username'];
            }

            $order['items'] = $this->orderItemsModel->readByOrderId($id);
            Response::json(['data' => $order]);

        } catch (PDOException $e) {
            $this->handleDatabaseException($e);
        }
    }

    /**
     * PUT /api/orders/{id}/status
     * Update status pesanan (BUYER atau SELLER)
     */
    public function updateStatus($params) {
        $id = isset($params['id']) ? (int) $params['id'] : 0;
        if ($id <= 0) {
            Response::json(['error' => 'Invalid order id'], 400);
        }

        $user_id = $_REQUEST['auth_user_id'];
        $user_role = $_REQUEST['auth_user_role'];
        $payload = $this->getJsonInput();

        if (empty($payload['status'])) {
            Response::json(['error' => 'Validation failed', 'details' => ['status' => 'Status diperlukan']], 422);
        }

        $new_status = $payload['status'];
        $allowed_statuses = ['waiting_approval', 'approved', 'rejected', 'on_delivery', 'received', 'refund_requested', 'refunded', 'refund_rejected'];
        if (!in_array($new_status, $allowed_statuses)) {
            Response::json(['error' => 'Invalid status value'], 422);
        }

        try {
            $this->conn->beginTransaction();

            $order = $this->orderModel->readById($id);
            if (!$order) {
                Response::json(['error' => 'Pesanan tidak ditemukan'], 404);
            }

            $data = ['order_status' => $new_status];

            if ($user_role === 'SELLER') {
                $store = $this->storeModel->readById($order['store_id']);
                if (!$store || $store['user_id'] != $user_id) {
                    Response::json(['error' => 'Forbidden - You do not own this order\'s store'], 403);
                }

                if (!in_array($new_status, ['approved', 'rejected', 'on_delivery'])) {
                    Response::json(['error' => 'Seller hanya boleh mengubah status menjadi: approved, rejected, on_delivery'], 403);
                }

                if ($new_status === 'approved') {
                    if ($order['order_status'] !== 'waiting_approval') {
                        Response::json(['error' => 'Pesanan tidak dapat disetujui'], 409);
                    }
                    $data['confirmed_at'] = date('Y-m-d H:i:s');
                } elseif ($new_status === 'rejected') {
                    if ($order['order_status'] !== 'waiting_approval') {
                        Response::json(['error' => 'Pesanan tidak dapat ditolak pada tahap ini'], 409);
                    }
                    $data['reject_reason'] = $payload['reject_reason'] ?? 'Tidak ada alasan diberikan';
                    $refundData = $this->refundBuyerHold($order);
                    if (!empty($refundData)) {
                        $data = array_merge($data, $refundData);
                        $order['held_amount'] = 0;
                    }
                } elseif ($new_status === 'on_delivery') {
                    if (!in_array($order['order_status'], ['approved', 'refund_rejected'])) {
                        Response::json(['error' => 'Pesanan belum dapat dikirim'], 409);
                    }
                    $data['delivery_time'] = date('Y-m-d H:i:s');
                }

            } elseif ($user_role === 'BUYER') {
                if ($order['buyer_id'] != $user_id) {
                    Response::json(['error' => 'Forbidden - Anda bukan pembeli dalam pesanan ini'], 403);
                }

                if ($new_status !== 'received') {
                    Response::json(['error' => 'Buyer hanya boleh mengubah status ke: received'], 403);
                }

                if ($order['order_status'] !== 'on_delivery') {
                    Response::json(['error' => 'Tidak dapat mengkonfirmasi resi. Pesanan belum dikirim.'], 409);
                }

                $data['received_at'] = date('Y-m-d H:i:s');
                $releaseData = $this->releaseHoldToSeller($order);
                if (!empty($releaseData)) {
                    $data = array_merge($data, $releaseData);
                    $order['held_amount'] = 0;
                }
            }

            $updatedOrder = $this->orderModel->updateStatus($id, $data);
            $this->conn->commit();

            $response = ['data' => $updatedOrder, 'message' => 'Order status updated'];
            
            // Include updated balance in response if it changed
            if ($user_role === 'BUYER' && $new_status === 'received') {
                $buyer = $this->userModel->findById($user_id);
                if ($buyer) {
                    $response['balance'] = $buyer['balance'];
                }
            }

            Response::json($response);

        } catch (Exception $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            $this->handleDatabaseException($e);
        }
    }

    /**
     * POST /api/orders/{id}/refund
     * Buyer requests refund or cancellation
     */
    public function requestRefund($params) {
        $id = isset($params['id']) ? (int) $params['id'] : 0;
        if ($id <= 0) {
            Response::json(['error' => 'Invalid order id'], 400);
        }

        $buyerId = $_REQUEST['auth_user_id'];
        $payload = $this->getJsonInput();
        $reason = isset($payload['reason']) ? trim($payload['reason']) : null;

        try {
            $this->conn->beginTransaction();

            $order = $this->orderModel->readById($id);
            if (!$order) {
                Response::json(['error' => 'Pesanan tidak ditemukan'], 404);
            }

            if ((int)$order['buyer_id'] !== (int)$buyerId) {
                Response::json(['error' => 'Forbidden - Anda bukan pembeli dalam pesanan ini'], 403);
            }

            $currentStatus = $order['order_status'];
            $timestamp = date('Y-m-d H:i:s');
            $responsePayload = [];

            if ($currentStatus === 'waiting_approval') {
                $refundData = $this->refundBuyerHold($order);
                $order = array_merge($order, $refundData);

                $updateData = array_merge($refundData, [
                    'order_status' => 'refunded',
                    'refund_reason' => $reason,
                    'refund_requested_at' => $timestamp,
                    'refund_decision_at' => $timestamp
                ]);

                $updatedOrder = $this->orderModel->updateStatus($id, $updateData);
                $this->conn->commit();

                $responsePayload = [
                    'message' => 'Pesanan dibatalkan dan saldo berhasil dikembalikan',
                    'data' => $updatedOrder,
                    'balance' => Session::get('balance')
                ];
                Response::json($responsePayload);

            } elseif (in_array($currentStatus, ['approved', 'refund_rejected'], true)) {
                $updateData = [
                    'order_status' => 'refund_requested',
                    'refund_reason' => $reason,
                    'refund_requested_at' => $timestamp
                ];

                $updatedOrder = $this->orderModel->updateStatus($id, $updateData);
                $this->conn->commit();

                Response::json([
                    'message' => 'Refund berhasil diajukan. Menunggu keputusan seller.',
                    'data' => $updatedOrder
                ]);

            } elseif ($currentStatus === 'refund_requested') {
                Response::json(['error' => 'Refund sudah diajukan untuk pesanan ini'], 409);
            } else {
                Response::json(['error' => 'Pesanan tidak dapat direfund pada status saat ini'], 409);
            }

        } catch (Exception $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            $this->handleDatabaseException($e);
        }
    }

    /**
     * PUT /api/orders/{id}/refund
     * Seller responds to refund request
     */
    public function respondRefund($params) {
        $id = isset($params['id']) ? (int) $params['id'] : 0;
        if ($id <= 0) {
            Response::json(['error' => 'Invalid order id'], 400);
        }

        $sellerId = $_REQUEST['auth_user_id'];
        $payload = $this->getJsonInput();
        $decision = isset($payload['decision']) ? strtolower($payload['decision']) : '';

        if (!in_array($decision, ['approve', 'reject'], true)) {
            Response::json(['error' => 'Decision harus approve atau reject'], 422);
        }

        try {
            $this->conn->beginTransaction();

            $order = $this->orderModel->readById($id);
            if (!$order) {
                Response::json(['error' => 'Pesanan tidak ditemukan'], 404);
            }

            $store = $this->storeModel->readById($order['store_id']);
            if (!$store || (int)$store['user_id'] !== (int)$sellerId) {
                Response::json(['error' => 'Forbidden - Anda bukan pemilik toko'], 403);
            }

            if ($order['order_status'] !== 'refund_requested') {
                Response::json(['error' => 'Tidak ada refund yang perlu diproses untuk pesanan ini'], 409);
            }

            $timestamp = date('Y-m-d H:i:s');
            $updateData = [
                'refund_response' => isset($payload['note']) ? trim($payload['note']) : null,
                'refund_decision_at' => $timestamp
            ];

            if ($decision === 'approve') {
                $refundData = $this->refundBuyerHold($order);
                $updateData = array_merge($updateData, $refundData, [
                    'order_status' => 'refunded'
                ]);
                $updatedOrder = $this->orderModel->updateStatus($id, $updateData);
                $this->conn->commit();

                Response::json([
                    'message' => 'Refund disetujui dan saldo buyer dikembalikan',
                    'data' => $updatedOrder,
                    'balance' => Session::get('balance')
                ]);
            } else {
                $updateData['order_status'] = 'refund_rejected';
                $updatedOrder = $this->orderModel->updateStatus($id, $updateData);
                $this->conn->commit();

                Response::json([
                    'message' => 'Refund ditolak dan pesanan kembali diproses',
                    'data' => $updatedOrder
                ]);
            }

        } catch (Exception $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            $this->handleDatabaseException($e);
        }
    }


    private function adjustBuyerBalance(int $buyerId, int $delta) {
        if ($delta === 0) {
            return null;
        }

        $result = $this->userModel->adjustBalance($buyerId, $delta);
        if ($result && (int)$buyerId === (int)Session::getUserId()) {
            Session::set('balance', $result['balance']);
        }

        return $result;
    }

    private function adjustStoreBalance(int $storeId, int $delta) {
        if ($delta === 0) {
            return null;
        }

        // Update store balance
        $result = $this->storeModel->adjustBalance($storeId, $delta);
        if (!$result) {
            error_log("Failed to adjust store balance for store_id: $storeId, delta: $delta");
            return null;
        }
        
        return $result;
    }

    private function refundBuyerHold(array $order): array {
        $amount = isset($order['held_amount']) ? (int)$order['held_amount'] : 0;
        if ($amount <= 0) {
            return [];
        }

        $this->adjustBuyerBalance((int)$order['buyer_id'], $amount);

        return [
            'held_amount' => 0,
            'balance_released_at' => date('Y-m-d H:i:s')
        ];
    }

    private function releaseHoldToSeller(array $order): array {
        $amount = isset($order['held_amount']) ? (int)$order['held_amount'] : 0;
        if ($amount <= 0) {
            return [];
        }

        // Update both store balance and seller's user balance
        $this->adjustStoreBalance((int)$order['store_id'], $amount);

        return [
            'held_amount' => 0,
            'balance_released_at' => date('Y-m-d H:i:s')
        ];
    }

    private function getJsonInput() {
        $rawInput = file_get_contents('php://input');
        $decoded = json_decode($rawInput, true);
        if ($rawInput !== '' && $decoded === null && json_last_error() !== JSON_ERROR_NONE) {
            Response::json(['error' => 'Invalid JSON payload'], 400);
        }
        return is_array($decoded) ? $decoded : [];
    }
    
    private function handleDatabaseException(Exception $e) {
        if ($e instanceof PDOException && $e->getCode() === '23505') {
            Response::json(['error' => 'Terdapat duplikat key', 'details' => $e->getMessage()], 409);
        }
        Response::json(['error' => 'Database or application error', 'details' => $e->getMessage()], 500);
    }
}
?>