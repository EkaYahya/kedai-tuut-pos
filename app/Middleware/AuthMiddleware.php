<?php

namespace app\Middleware;

class AuthMiddleware {
    public static function check() {
        if (!isset($_SESSION['user_id'])) {
            $_SESSION['error'] = 'Silakan login terlebih dahulu.';
            header("Location: " . base_url('auth/login'));
            exit;
        }
    }

    public static function checkRole($allowedRoles = []) {
        self::check();
        $userRole = $_SESSION['role'] ?? '';
        
        if (!in_array($userRole, $allowedRoles)) {
            $_SESSION['error'] = 'Anda tidak memiliki akses ke halaman ini.';
            header("Location: " . base_url('auth/login')); // Or a 403 page
            exit;
        }
    }
}
