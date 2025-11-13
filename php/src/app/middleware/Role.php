<?php

require_once __DIR__ .  "/../core/Response.php";

/**
 * Middleware: Role
 * Memastikan user memiliki role tertentu.
 * HARUS dijalankan SETELAH Auth::handle()
 */
class Role {
    /**
     * @param string $role Role yang diizinkan ('BUYER' atau 'SELLER')
     */
    public static function handle($role) {
        
        // Memeriksa apakah Auth::handle() sudah berjalan dan mengatur role
        if (!isset($_REQUEST['auth_user_role'])) {
            // Ini seharusnya tidak terjadi jika router dikonfigurasi dengan benar
            Response::json(['error' => 'Auth middleware did not run or user role not set'], 500);
            exit;
        }
        
        $user_role = $_REQUEST['auth_user_role'];
        
        if ($user_role !== $role) {
            Response::json(['error' => 'Forbidden - Insufficient permissions for this role'], 403);
            exit;
        }
    }
}
?>