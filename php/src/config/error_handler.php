<?php

/**
 * Global Error Handler
 * Mencegah Error PHP mengganggu respons JSON
 */

// Disable semua tampilan error untuk mencegah output HTML
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('html_errors', '0');

// Pindahin logging error ke file
ini_set('log_errors', '1');
ini_set('error_log', '/var/log/php_errors.log');

error_reporting(E_ALL);

set_error_handler(function($errno, $errstr, $errfile, $errline) {
    if (!(error_reporting() & $errno)) {
        return false;
    }
    
    // Log error
    error_log(sprintf(
        "[PHP Error] %s: %s in %s on line %d",
        $errno,
        $errstr,
        $errfile,
        $errline
    ));
    
    return true;
});

// Custom exception handler
set_exception_handler(function($exception) {
    // Log the exception
    error_log(sprintf(
        "[PHP Exception] %s: %s in %s on line %d\nStack trace:\n%s",
        get_class($exception),
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine(),
        $exception->getTraceAsString()
    ));
    
    if (!headers_sent()) {
        header('Content-Type: application/json');
        http_response_code(500);
        echo json_encode([
            'error' => 'Internal server error',
            'message' => 'An unexpected error occurred. Please check the logs.'
        ]);
    }
    
    exit(1);
});

register_shutdown_function(function() {
    $error = error_get_last();
    
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        error_log(sprintf(
            "[PHP Fatal Error] %s in %s on line %d",
            $error['message'],
            $error['file'],
            $error['line']
        ));
        
        // Kirim JSON error response kalo mungkin
        if (!headers_sent()) {
            header('Content-Type: application/json');
            http_response_code(500);
            echo json_encode([
                'error' => 'Fatal error',
                'message' => 'A critical error occurred. Please check the logs.'
            ]);
        }
    }
});

?>
