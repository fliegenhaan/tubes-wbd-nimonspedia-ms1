<?php

require_once __DIR__ . '/core/Router.php';

if (!isset($router) || !($router instanceof Router)) {
	$router = new Router();
}

// Set web mode (no /api prefix)
$router->setApiMode(false);

// Public pages
$router->addRoute('GET', '/', 'PageController@home', []);
$router->addRoute('GET', '/login', 'UserController@showLogin', []);
$router->addRoute('GET', '/register', 'UserController@showRegister', []);
$router->addRoute('GET', '/logout', 'PageController@logoutPage', []);
$router->addRoute('GET', '/shop', 'PageController@shop', []);
$router->addRoute('GET', '/register-store', 'PageController@registerStore', []);

// Buyer pages (require auth)
$router->addRoute('GET', '/cart', 'PageController@cart', []);
$router->addRoute('GET', '/checkout', 'PageController@checkout', []);
$router->addRoute('GET', '/orders', 'PageController@orders', []);
$router->addRoute('GET', '/order-history', 'PageController@orderHistory', []);
$router->addRoute('GET', '/profile', 'PageController@profile', []);

// Product pages
$router->addRoute('GET', '/products/{id}', 'PageController@showProductDetail', []);

// Seller pages (store auto-fetched via API)
$router->addRoute('GET', '/seller/dashboard', 'PageController@showSellerDashboard', []);
$router->addRoute('GET', '/seller/products', 'PageController@showProductManagement', []);
$router->addRoute('GET', '/seller/products/add', 'PageController@showAddProduct', []);
$router->addRoute('GET', '/seller/products/edit/{productId}', 'PageController@showEditProduct', []);
$router->addRoute('GET', '/seller/orders', 'PageController@showOrderManagement', []);

// Legacy seller routes with storeId (kept for compatibility)
# $router->addRoute('GET', '/seller/store/{storeId}', 'PageController@showSellerDashboard', []);
# $router->addRoute('GET', '/seller/store/{storeId}/products', 'PageController@showProductManagement', []);
# $router->addRoute('GET', '/seller/store/{storeId}/products/add', 'PageController@showAddProduct', []);
# $router->addRoute('GET', '/seller/store/{storeId}/products/edit/{productId}', 'PageController@showEditProduct', []);
# $router->addRoute('GET', '/seller/store/{storeId}/orders', 'PageController@showOrderManagement', []);

?>