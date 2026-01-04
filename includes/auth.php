<?php
/**
 * Authentication System
 * Car Rental Management System
 */

class Auth {
    
    /**
     * Login user
     */
    public static function login($username, $password) {
        $db = Database::getInstance();
        
        // Check if username is email or username
        $field = filter_var($username, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        
        $sql = "SELECT * FROM users WHERE $field = ? AND status = 'active'";
        $user = $db->fetch($sql, [$username]);
        
        if ($user && password_verify($password, $user['password_hash'])) {
            // Update last login
            $db->query("UPDATE users SET last_login = NOW() WHERE id = ?", [$user['id']]);
            
            // Set session
            self::setSession($user);
            
            // Log activity
            logActivity('login', 'users', $user['id']);
            
            return ['success' => true, 'user' => $user];
        }
        
        return ['success' => false, 'message' => 'Invalid credentials'];
    }
    
    /**
     * Register new user
     */
    public static function register($data) {
        $db = Database::getInstance();
        
        // Validate required fields
        $required = ['username', 'email', 'password', 'first_name', 'last_name'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return ['success' => false, 'message' => "Field '$field' is required"];
            }
        }
        
        // Check if username or email already exists
        $existing = $db->fetch("SELECT id FROM users WHERE username = ? OR email = ?", [$data['username'], $data['email']]);
        if ($existing) {
            return ['success' => false, 'message' => 'Username or email already exists'];
        }
        
        // Hash password
        $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
        
        // Insert user
        $sql = "INSERT INTO users (username, email, password_hash, first_name, last_name, phone, role, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $params = [
            $data['username'],
            $data['email'],
            $hashedPassword,
            $data['first_name'],
            $data['last_name'],
            $data['phone'] ?? null,
            $data['role'] ?? 'customer'
        ];
        
        $userId = $db->lastInsertId();
        
        // If role is customer, create customer record
        if (($data['role'] ?? 'customer') === 'customer') {
            self::createCustomerRecord($userId, $data);
        }
        
        logActivity('register', 'users', $userId);
        
        return ['success' => true, 'user_id' => $userId];
    }
    
    /**
     * Create customer record
     */
    private static function createCustomerRecord($userId, $data) {
        $db = Database::getInstance();
        
        $sql = "INSERT INTO customers (user_id, license_number, license_expiry, license_state, date_of_birth, created_at) 
                VALUES (?, ?, ?, ?, ?, NOW())";
        
        $params = [
            $userId,
            $data['license_number'] ?? null,
            $data['license_expiry'] ?? null,
            $data['license_state'] ?? null,
            $data['date_of_birth'] ?? null
        ];
        
        $db->query($sql, $params);
    }
    
    /**
     * Logout user
     */
    public static function logout() {
        if (isset($_SESSION['user_id'])) {
            logActivity('logout', 'users', $_SESSION['user_id']);
        }
        
        session_unset();
        session_destroy();
    }
    
    /**
     * Set user session
     */
    private static function setSession($user) {
        session_regenerate_id(true);
        
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['first_name'] = $user['first_name'];
        $_SESSION['last_name'] = $user['last_name'];
        $_SESSION['logged_in'] = true;
    }
    
    /**
     * Check if user is logged in
     */
    public static function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }
    
    /**
     * Get current user
     */
    public static function getCurrentUser() {
        if (!self::isLoggedIn()) {
            return null;
        }
        
        return [
            'id' => $_SESSION['user_id'],
            'username' => $_SESSION['username'],
            'email' => $_SESSION['email'],
            'role' => $_SESSION['role'],
            'first_name' => $_SESSION['first_name'],
            'last_name' => $_SESSION['last_name']
        ];
    }
    
    /**
     * Require authentication
     */
    public static function requireAuth() {
        if (!self::isLoggedIn()) {
            header('Location: /admin/login.php');
            exit;
        }
    }
    
    /**
     * Require specific role
     */
    public static function requireRole($roles) {
        self::requireAuth();
        
        $user = self::getCurrentUser();
        $userRole = $user['role'];
        
        if (!in_array($userRole, (array)$roles)) {
            http_response_code(403);
            die('Access denied');
        }
    }
    
    /**
     * Change password
     */
    public static function changePassword($userId, $currentPassword, $newPassword) {
        $db = Database::getInstance();
        
        // Get current password hash
        $user = $db->fetch("SELECT password_hash FROM users WHERE id = ?", [$userId]);
        
        if (!$user || !password_verify($currentPassword, $user['password_hash'])) {
            return ['success' => false, 'message' => 'Current password is incorrect'];
        }
        
        // Update password
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $db->query("UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?", [$hashedPassword, $userId]);
        
        logActivity('change_password', 'users', $userId);
        
        return ['success' => true];
    }
    
    /**
     * Reset password
     */
    public static function resetPassword($email, $token, $newPassword) {
        $db = Database::getInstance();
        
        if (!verifyPasswordResetToken($email, $token)) {
            return ['success' => false, 'message' => 'Invalid or expired reset token'];
        }
        
        // Hash new password
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        
        // Update password
        $db->query("UPDATE users SET password_hash = ?, updated_at = NOW() WHERE email = ?", [$hashedPassword, $email]);
        
        // Delete reset token
        deletePasswordResetToken($email, $token);
        
        logActivity('reset_password', 'users', null, null, ['email' => $email]);
        
        return ['success' => true];
    }
    
    /**
     * Check password strength
     */
    public static function isPasswordStrong($password) {
        // At least 8 characters, 1 uppercase, 1 lowercase, 1 number
        return strlen($password) >= 8 && 
               preg_match('/[A-Z]/', $password) && 
               preg_match('/[a-z]/', $password) && 
               preg_match('/\d/', $password);
    }
}

/**
 * Get current user (alias for Auth::getCurrentUser)
 */
function getCurrentUser() {
    return Auth::getCurrentUser();
}

/**
 * Get current user ID
 */
function getCurrentUserId() {
    $user = getCurrentUser();
    return $user ? $user['id'] : null;
}