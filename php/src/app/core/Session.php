<?php

/**
 * Session Management Class
 * Provides secure session handling with built-in security features
 */
class Session {
    
    /**
     * Start session with secure settings
     */
    public static function start() {
        if (session_status() === PHP_SESSION_NONE) {
            // Session settings are configured in php.ini
            // No need to set ini_set here to avoid warnings
            
            session_start();
            
            // Regenerate session ID periodically to prevent session fixation
            if (!self::has('session_created')) {
                self::set('session_created', time());
            } else {
                // Regenerate every 30 minutes
                if (time() - self::get('session_created') > 1800) {
                    session_regenerate_id(true);
                    self::set('session_created', time());
                }
            }
        }
    }
    
    /**
     * Set session variable
     */
    public static function set($key, $value) {
        self::start();
        $_SESSION[$key] = $value;
    }
    
    /**
     * Get session variable
     */
    public static function get($key, $default = null) {
        self::start();
        return $_SESSION[$key] ?? $default;
    }
    
    /**
     * Check if session variable exists
     */
    public static function has($key) {
        self::start();
        return isset($_SESSION[$key]);
    }
    
    /**
     * Remove session variable
     */
    public static function remove($key) {
        self::start();
        if (isset($_SESSION[$key])) {
            unset($_SESSION[$key]);
        }
    }
    
    /**
     * Destroy entire session
     */
    public static function destroy() {
        self::start();
        
        // Clear all session variables
        $_SESSION = [];
        
        // Delete session cookie
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 3600,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        // Destroy session
        session_destroy();
    }
    
    /**
     * Set user session after login
     */
    public static function setUser($user) {
        self::set('user_id', $user['user_id']);
        self::set('email', $user['email']);
        self::set('username', $user['username']);
        if (isset($user['name'])) {
            self::set('name', $user['name']);
        }
        self::set('role', $user['user_role']);
        self::set('balance', $user['balance']);
        self::set('authenticated', true);
        
        // Regenerate session ID after login to prevent session fixation
        session_regenerate_id(true);
    }
    
    /**
     * Get current user data from session
     */
    public static function getUser() {
        if (!self::isAuthenticated()) {
            return null;
        }
        
        return [
            'user_id' => self::get('user_id'),
            'email' => self::get('email'),
            'username' => self::get('username'),
            'name' => self::get('name'),
            'role' => self::get('role'),
            'balance' => self::get('balance')
        ];
    }
    
    /**
     * Check if user is authenticated
     */
    public static function isAuthenticated() {
        return self::get('authenticated', false) === true && self::has('user_id');
    }
    
    /**
     * Get user ID from session
     */
    public static function getUserId() {
        return self::get('user_id');
    }
    
    /**
     * Get user role from session
     */
    public static function getUserRole() {
        return self::get('role');
    }
    
    /**
     * Clear user session (logout)
     */
    public static function clearUser() {
        self::remove('user_id');
        self::remove('email');
        self::remove('username');
    self::remove('name');
        self::remove('role');
        self::remove('balance');
        self::remove('authenticated');
    }
}

?>
