<?php

class MockDataService {

    private static function readJson($filename) {
        $path = __DIR__ . "/../../public/data/{$filename}.json";
        if (!file_exists($path)) return null;
        $json = file_get_contents($path);
        return json_decode($json, true);
    }

    public static function getProducts() {
        return self::readJson('products') ?? [];
    }

    public static function getProductById($id) {
        $products = self::getProducts();
        foreach ($products as $product) {
            if ($product['product_id'] == $id) {
                return $product;
            }
        }
        return null;
    }

    public static function getCartByBuyerId($buyerId) {
        return self::readJson('cart') ?? [];
    }

    public static function getOrdersByBuyerId($buyerId, $status = 'all') {
        $orders = self::readJson('orders') ?? [];
        
        if ($status === 'all' || !$status) {
            return $orders;
        }
        
        return array_filter($orders, function($order) use ($status) {
            return $order['status'] === $status;
        });
    }

    public static function getUserById($userId) {
        return self::readJson('user');
    }
    
}
?>