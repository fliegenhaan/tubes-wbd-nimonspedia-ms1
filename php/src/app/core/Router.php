<?php
class Router {
    private $routes = [];
    private $isApiRoute = false;
    
    public function addRoute($method, $path, $handler, $middleware, $isApi = null) {
        // Auto-detect if this is an API route based on current context
        if ($isApi === null) {
            $isApi = $this->isApiRoute;
        }
        
        $pattern = $this->convertToRegex($path, $isApi);
        
        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $pattern,
            'handler' => $handler,
            'middleware' => $middleware
        ];
    }
    
    public function setApiMode($isApi) {
        $this->isApiRoute = $isApi;
    }
    
    private function convertToRegex($path, $isApi = false) {
        $pattern = preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', '(?<$1>[^/]+)', $path);
        $prefix = $isApi ? '/api' : '';
        return '#^' . $prefix . str_replace('/', '\/', $pattern) . '$#';
    }
    
    public function dispatch() {
        $method = $_SERVER['REQUEST_METHOD'];
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        
        // Handle CORS preflight
        if ($method === 'OPTIONS') {
            header('Access-Control-Allow-Origin: *');
            header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type, Authorization');
            http_response_code(200);
            exit;
        }
        
        foreach ($this->routes as $route) {
            if ($route['method'] === $method && 
                preg_match($route['pattern'], $path, $matches)) {
                
                // Execute middleware
                if (!$this->executeMiddleware($route['middleware'])) {
                    return;
                }
                
                // Execute controller
                $this->callHandler($route['handler'], $matches);
                return;
            }
        }
        
        // Route not found
        if (strpos($path, '/api/') === 0) {
            Response::json(['error' => 'API endpoint not found'], 404);
        } else {
            http_response_code(404);
            echo '404 - Page not found';
        }
    }
    
    private function executeMiddleware($middlewares) {
        foreach ($middlewares as $middleware) {
            $middleware_file = __DIR__ . "/../middleware/{$middleware}.php";
            if (file_exists($middleware_file)) {
                require_once $middleware_file;
                $middleware::handle();
            }
        }
        return true;
    }
    
    private function callHandler($handler, $params) {
        list($controller, $method) = explode('@', $handler);
        $controller_file = __DIR__ . "/../controllers/{$controller}.php";
        
        if (file_exists($controller_file)) {
            require_once $controller_file;
            $controller_instance = new $controller();
            
            // Extract URL parameters
            $url_params = [];
            foreach ($params as $key => $value) {
                if (is_string($key)) {
                    $url_params[$key] = $value;
                }
            }
            
            // Call controller method
            $controller_instance->$method($url_params);
        } else {
            Response::json(['error' => "Controller {$controller} not found"], 500);
        }
    }
}
?>