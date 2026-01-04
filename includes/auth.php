<?php
/**
 * Authentication Helper Functions
 */
session_start();

class Auth {
    /**
     * Check if user is logged in
     */
    public static function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }

    /**
     * Require login or redirect
     */
    public static function requireLogin() {
        if (!self::isLoggedIn()) {
            header("Location: /login.php");
            exit();
        }
    }

    /**
     * Check if user has specific role
     */
    public static function hasRole($role) {
        return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
    }

    /**
     * Require specific role or redirect
     */
    public static function requireRole($role) {
        self::requireLogin();
        if (!self::hasRole($role) && !self::hasRole('Super Admin')) {
            header("Location: /unauthorized.php");
            exit();
        }
    }

    /**
     * Login user
     */
    public static function login($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['full_name'] = $user['full_name'];
        
        // Regenerate session ID for security
        session_regenerate_id(true);
    }

    /**
     * Logout user
     */
    public static function logout() {
        session_unset();
        session_destroy();
    }
}
?>
