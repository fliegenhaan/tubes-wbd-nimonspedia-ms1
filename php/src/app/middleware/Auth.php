<?php

require_once __DIR__ .  "/../core/Response.php";
require_once __DIR__ .  "/../core/Session.php";

/**
 * Auth Middleware
 * Validates user session and extracts user information
 */
class Auth {
    public static function handle() {
        error_log("=== Auth Middleware Debug ===");
        
        // Check if user is authenticated via session
        if (!Session::isAuthenticated()) {
            error_log("ERROR: No valid session found - user not authenticated");
            Response::json(['error' => 'Unauthorized - Authentication required'], 401);
            exit;
        }
        
        $userId = Session::getUserId();
        $userRole = Session::getUserRole();
        
        error_log("Session authenticated - user_id: " . $userId . ", role: " . $userRole);
        
        // Store user info in request for use in controllers
        $_REQUEST['auth_user_id'] = $userId;
        $_REQUEST['auth_user_email'] = Session::get('email');
        $_REQUEST['auth_user_role'] = $userRole;
        
        error_log("Auth successful - user_id: " . $userId . ", role: " . $userRole);
    }
}
?>