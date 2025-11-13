<?php

require_once __DIR__ . '/core/Router.php';

if (!isset($router) || !($router instanceof Router)) {
	$router = new Router();
}

$router->setApiMode(true);

// === Auth Routes ===
$router->addRoute('POST', '/auth/register', 'UserController@register', ['Cors']);
$router->addRoute('POST', '/auth/login', 'UserController@login', ['Cors']);
$router->addRoute('POST', '/auth/logout', 'UserController@logout', ['Cors']);
$router->addRoute('GET', '/auth/me', 'UserController@me', ['Cors', 'Auth']);
$router->addRoute('PUT', '/auth/profile', 'UserController@updateProfile', ['Cors', 'Auth']);
$router->addRoute('PUT', '/auth/password', 'UserController@changePassword', ['Cors', 'Auth']);

// === Store Routes ===
$router->addRoute('GET', '/stores', 'StoreController@index', ['Cors']);
$router->addRoute('GET', '/stores/me', 'StoreController@getMyStore', ['Cors', 'Auth', 'Role:SELLER']); // MUST be before /stores/{id}
$router->addRoute('GET', '/stores/{id}', 'StoreController@show', ['Cors']);
$router->addRoute('POST', '/stores', 'StoreController@create', ['Cors', 'Auth', 'Role:SELLER']);
$router->addRoute('PUT', '/stores/{id}', 'StoreController@update', ['Cors', 'Auth', 'Role:SELLER']); // PUT untuk update
$router->addRoute('POST', '/stores/{id}', 'StoreController@update', ['Cors', 'Auth', 'Role:SELLER']); // POST juga untuk file upload
$router->addRoute('DELETE', '/stores/{id}', 'StoreController@delete', ['Cors', 'Auth', 'Role:SELLER']);

// === Category Routes ===
// (Publik boleh melihat, hanya SELLER boleh memodifikasi)
$router->addRoute('GET', '/categories', 'CategoryController@index', ['Cors']);
$router->addRoute('GET', '/categories/{id}', 'CategoryController@show', ['Cors']);
$router->addRoute('POST', '/categories', 'CategoryController@create', ['Cors', 'Auth', 'Role:SELLER']);
$router->addRoute('PUT', '/categories/{id}', 'CategoryController@update', ['Cors', 'Auth', 'Role:SELLER']);
$router->addRoute('DELETE', '/categories/{id}', 'CategoryController@delete', ['Cors', 'Auth', 'Role:SELLER']);

// === Product Routes ===
// (Publik boleh melihat, hanya SELLER pemilik toko boleh memodifikasi)
$router->addRoute('GET', '/products', 'ProductController@index', ['Cors']);
$router->addRoute('GET', '/products/{id}', 'ProductController@show', ['Cors']);
$router->addRoute('GET', '/stores/{id}/products', 'ProductController@indexByStore', ['Cors']); 
$router->addRoute('POST', '/products', 'ProductController@create', ['Cors', 'Auth', 'Role:SELLER']);
$router->addRoute('POST', '/products/{id}', 'ProductController@update', ['Cors', 'Auth', 'Role:SELLER']); // <-- POST karena butuh file upload
$router->addRoute('DELETE', '/products/{id}', 'ProductController@delete', ['Cors', 'Auth', 'Role:SELLER']);

// === Cart Routes ===
// (Hanya untuk BUYER)
$router->addRoute('GET', '/cart', 'CartController@index', ['Cors', 'Auth', 'Role:BUYER']);
$router->addRoute('POST', '/cart', 'CartController@addOrUpdate', ['Cors', 'Auth', 'Role:BUYER']);
$router->addRoute('DELETE', '/cart', 'CartController@clear', ['Cors', 'Auth', 'Role:BUYER']);
$router->addRoute('DELETE', '/cart/{id}', 'CartController@delete', ['Cors', 'Auth', 'Role:BUYER']);

// === Order Routes ===
// (Untuk BUYER dan SELLER, logika di controller)
$router->addRoute('GET', '/orders', 'OrderController@index', ['Cors', 'Auth']);
$router->addRoute('POST', '/orders', 'OrderController@create', ['Cors', 'Auth', 'Role:BUYER']); // Checkout
$router->addRoute('GET', '/orders/{id}', 'OrderController@show', ['Cors', 'Auth']);
$router->addRoute('PUT', '/orders/{id}/status', 'OrderController@updateStatus', ['Cors', 'Auth']);
$router->addRoute('POST', '/orders/{id}/refund', 'OrderController@requestRefund', ['Cors', 'Auth', 'Role:BUYER']);
$router->addRoute('PUT', '/orders/{id}/refund', 'OrderController@respondRefund', ['Cors', 'Auth', 'Role:SELLER']);

$router->addRoute('GET', '/products', 'ProductController@getAll', ['Cors']);
$router->addRoute('GET', '/products/{id}/data', 'ProductController@getById', ['Cors']);

$router->addRoute('GET', '/cart', 'CartController@getCart', ['Cors', 'Auth']);
$router->addRoute('POST', '/cart', 'CartController@addItem', ['Cors', 'Auth']);
$router->addRoute('PUT', '/cart/{itemId}', 'CartController@updateItem', ['Cors', 'Auth']);
$router->addRoute('DELETE', '/cart/{itemId}', 'CartController@deleteItem', ['Cors', 'Auth']);

$router->addRoute('GET', '/orders', 'OrderController@getOrderHistory', ['Cors', 'Auth']);
$router->addRoute('POST', '/checkout', 'OrderController@checkout', ['Cors', 'Auth']);
$router->addRoute('POST', '/orders/{orderId}/confirm', 'OrderController@confirmReception', ['Cors', 'Auth']);


return $router;
?>