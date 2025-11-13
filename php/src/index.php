<?php

// Register error handler first to catch all errors
require_once __DIR__ . '/config/error_handler.php';

// Start session with secure settings
require_once __DIR__ . '/app/core/Session.php';
Session::start();

spl_autoload_register(function ($className) {
    $directories = [
        __DIR__ . '/app/core/',
        __DIR__ . '/app/controllers/',
        __DIR__ . '/app/models/',
        __DIR__ . '/app/middleware/'
    ];

    foreach ($directories as $dir) {
        $file = $dir . $className . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

$request_uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$request_method = $_SERVER['REQUEST_METHOD'];

$public_path = __DIR__ . '/public' . $request_uri;
// API Routes
if (file_exists($public_path) && is_file($public_path)) {
    $mime_types = [
        'css' => 'text/css',
        'js' => 'application/javascript',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        'ico' => 'image/x-icon',
        'svg' => 'image/svg+xml'
    ];
    $ext = pathinfo($public_path, PATHINFO_EXTENSION);
    if (isset($mime_types[$ext])) {
        header('Content-Type: ' . $mime_types[$ext]);
    }
    readfile($public_path);
    exit;
}

$router = new Router();
$database = new Database();

require_once __DIR__ . '/app/api_routes.php';
require_once __DIR__ . '/app/web_routes.php';

$router->dispatch();

?>