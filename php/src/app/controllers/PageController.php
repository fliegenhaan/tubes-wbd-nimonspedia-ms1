<?php
require_once __DIR__ . '/../core/View.php';

class PageController {

    private function resolveStoreId(array $params = []): int {
        if (isset($params['storeId'])) {
            $storeId = (int) $params['storeId'];
            if ($storeId > 0) {
                $this->persistStoreIdCookie($storeId);
                return $storeId;
            }
        }

        if (isset($_GET['store_id'])) {
            $storeId = (int) $_GET['store_id'];
            if ($storeId > 0) {
                $this->persistStoreIdCookie($storeId);
                return $storeId;
            }
        }

        if (isset($_COOKIE['store_id'])) {
            $storeId = (int) $_COOKIE['store_id'];
            if ($storeId > 0) {
                return $storeId;
            }
        }

        return 0;
    }

    private function persistStoreIdCookie(int $storeId): void {
        if ($storeId <= 0) {
            return;
        }

        $_COOKIE['store_id'] = (string) $storeId;

        if (!headers_sent()) {
            setcookie('store_id', (string) $storeId, [
                'expires' => time() + 30 * 24 * 60 * 60,
                'path' => '/',
                'httponly' => false,
                'samesite' => 'Lax'
            ]);
        }
    }

    private function requireValidStoreId(int $storeId): void {
        if ($storeId <= 0) {
            // If no store ID found, redirect to store registration
            header('Location: /register-store');
            exit;
        }
    }

    public function registerStore() {
        echo View::render('register_store', ['pageTitle' => 'Register Your Store']);
    }

    public function home() {
        echo View::render('home', [
            'pageTitle' => 'Selamat Datang di Nimonspedia'
        ]);
    }

    public function shop() {
        echo View::render('shop', ['pageTitle' => 'Shop']);
    }

    public function cart() {
        echo View::render('cart', ['pageTitle' => 'Shopping Cart']);
    }

    public function checkout() {
        echo View::render('checkout', ['pageTitle' => 'Checkout']);
    }

    public function orders() {
        echo View::render('order_management', ['pageTitle' => 'My Orders']);
    }

    public function orderHistory() {
        echo View::render('order-history', ['pageTitle' => 'Order History']);
    }

    public function profile() {
        echo View::render('profile', ['pageTitle' => 'Profile']);
    }

    public function showProductDetail($params) {
        $productId = isset($params['id']) ? (int) $params['id'] : 0;
        if ($productId <= 0) {
            header('Location: /shop');
            exit;
        }

        echo View::render('product-detail', [
            'pageTitle' => 'Product Detail',
            'product_id' => $productId
        ]);
    }

    public function productsManagement($params = []) {
        $storeId = $this->resolveStoreId($params);
        $this->requireValidStoreId($storeId);

        echo View::render('product_management', [
            'pageTitle' => 'My Products',
            'store_id' => $storeId
        ]);
    }

    public function addProduct($params = []) {
        $storeId = $this->resolveStoreId($params);
        $this->requireValidStoreId($storeId);

        echo View::render('add_product', [
            'pageTitle' => 'Add Product',
            'store_id' => $storeId
        ]);
    }

    public function editProduct($params = []) {
        $storeId = $this->resolveStoreId($params);
        $this->requireValidStoreId($storeId);

        $productId = 0;
        if (isset($params['productId'])) {
            $productId = (int) $params['productId'];
        } elseif (isset($params['id'])) {
            $productId = (int) $params['id'];
        }

        if ($productId <= 0) {
            header('Location: /seller/products');
            exit;
        }

        echo View::render('edit_product', [
            'pageTitle' => 'Edit Product',
            'product_id' => $productId,
            'store_id' => $storeId
        ]);
    }

    /** Menampilkan halaman dashboard seller.
     *  Store info will be fetched dynamically via API
     */
    public function showSellerDashboard($params = []) {
        echo View::render('seller_dashboard', [
            'pageTitle' => 'Dashboard Seller'
        ]);
    }
    /**
     * Menampilkan halaman Manajemen Produk
     * Store info will be fetched dynamically via API
     */
    public function showProductManagement($params = []) {
        echo View::render('product_management', [
            'pageTitle' => 'My Products'
        ]);
    }

    /**
     * Menampilkan halaman Tambah Produk
     * Store info will be fetched dynamically via API
     */
    public function showAddProduct($params = []) {
        echo View::render('add_product', [
            'pageTitle' => 'Add Product'
        ]);
    }

    /**
     * Menampilkan halaman Edit Produk
     * @param array $params ['productId' => productId]
     */
    public function showEditProduct($params = []) {
        $productId = isset($params['productId']) ? (int) $params['productId'] : 0;

        if ($productId <= 0) {
            header('Location: /seller/products');
            exit;
        }

        echo View::render('edit_product', [
            'pageTitle' => 'Edit Product',
            'product_id' => $productId
        ]);
    }

    /**
     * Menampilkan halaman Manajemen Pesanan
     * Store info will be fetched dynamically via API
     */
    public function showOrderManagement($params = []) {
        echo View::render('order_management', [
            'pageTitle' => 'Order Management'
        ]);
    }

    /**
     * Render logout page which destroys session and redirects
     */
    public function logoutPage() {
        echo View::render('logout', [
            'pageTitle' => 'Logout'
        ]);
    }
}
?>