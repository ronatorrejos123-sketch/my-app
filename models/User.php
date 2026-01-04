<?php
/**
 * User Model
 * Car Rental Management System
 */

class User {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Get all users with pagination
     */
    public function getAll($limit = 20, $offset = 0, $search = '', $role = '', $status = '') {
        $where = [];
        $params = [];
        
        if (!empty($search)) {
            $where[] = "(username LIKE ? OR email LIKE ? OR first_name LIKE ? OR last_name LIKE ?)";
            $searchParam = "%$search%";
            $params = array_merge($params, [$searchParam, $searchParam, $searchParam, $searchParam]);
        }
        
        if (!empty($role)) {
            $where[] = "role = ?";
            $params[] = $role;
        }
        
        if (!empty($status)) {
            $where[] = "status = ?";
            $params[] = $status;
        }
        
        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        
        $sql = "SELECT * FROM users 
                $whereClause 
                ORDER BY created_at DESC 
                LIMIT ? OFFSET ?";
        
        $params[] = $limit;
        $params[] = $offset;
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Get user by ID
     */
    public function getById($id) {
        $sql = "SELECT * FROM users WHERE id = ?";
        return $this->db->fetch($sql, [$id]);
    }
    
    /**
     * Get user by email
     */
    public function getByEmail($email) {
        $sql = "SELECT * FROM users WHERE email = ?";
        return $this->db->fetch($sql, [$email]);
    }
    
    /**
     * Get user by username
     */
    public function getByUsername($username) {
        $sql = "SELECT * FROM users WHERE username = ?";
        return $this->db->fetch($sql, [$username]);
    }
    
    /**
     * Create new user
     */
    public function create($data) {
        // Check for duplicate username or email
        $existing = $this->db->fetch("SELECT id FROM users WHERE username = ? OR email = ?", [
            $data['username'], 
            $data['email']
        ]);
        
        if ($existing) {
            return ['success' => false, 'message' => 'Username or email already exists'];
        }
        
        // Hash password
        $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
        
        $sql = "INSERT INTO users (username, email, password_hash, first_name, last_name, phone, 
                                   address, role, status, avatar, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $params = [
            $data['username'],
            $data['email'],
            $hashedPassword,
            $data['first_name'],
            $data['last_name'],
            $data['phone'] ?? null,
            $data['address'] ?? null,
            $data['role'] ?? 'customer',
            $data['status'] ?? 'active',
            $data['avatar'] ?? null
        ];
        
        $userId = $this->db->lastInsertId();
        
        // Create related records based on role
        if ($data['role'] === 'customer') {
            $this->createCustomerRecord($userId, $data);
        } elseif ($data['role'] === 'driver') {
            $this->createDriverRecord($userId, $data);
        }
        
        logActivity('create', 'users', $userId, null, $data);
        
        return ['success' => true, 'user_id' => $userId];
    }
    
    /**
     * Update user
     */
    public function update($id, $data) {
        $oldData = $this->getById($id);
        if (!$oldData) {
            return ['success' => false, 'message' => 'User not found'];
        }
        
        // Check for duplicate username or email (excluding current user)
        $existing = $this->db->fetch("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?", [
            $data['username'], 
            $data['email'],
            $id
        ]);
        
        if ($existing) {
            return ['success' => false, 'message' => 'Username or email already exists'];
        }
        
        $sql = "UPDATE users SET username = ?, email = ?, first_name = ?, last_name = ?, phone = ?, 
                       address = ?, role = ?, status = ?, avatar = ?, updated_at = NOW() 
                WHERE id = ?";
        
        $params = [
            $data['username'],
            $data['email'],
            $data['first_name'],
            $data['last_name'],
            $data['phone'] ?? null,
            $data['address'] ?? null,
            $data['role'],
            $data['status'],
            $data['avatar'] ?? null,
            $id
        ];
        
        $this->db->query($sql, $params);
        
        logActivity('update', 'users', $id, $oldData, $data);
        
        return ['success' => true];
    }
    
    /**
     * Delete user
     */
    public function delete($id) {
        $oldData = $this->getById($id);
        if (!$oldData) {
            return ['success' => false, 'message' => 'User not found'];
        }
        
        // Prevent deletion of super admin
        if ($oldData['role'] === 'super_admin') {
            return ['success' => false, 'message' => 'Cannot delete super admin'];
        }
        
        $this->db->query("DELETE FROM users WHERE id = ?", [$id]);
        
        logActivity('delete', 'users', $id, $oldData, null);
        
        return ['success' => true];
    }
    
    /**
     * Change user password
     */
    public function changePassword($id, $currentPassword, $newPassword) {
        $user = $this->getById($id);
        if (!$user) {
            return ['success' => false, 'message' => 'User not found'];
        }
        
        // Verify current password
        if (!password_verify($currentPassword, $user['password_hash'])) {
            return ['success' => false, 'message' => 'Current password is incorrect'];
        }
        
        // Hash new password
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        
        $this->db->query("UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?", [
            $hashedPassword, 
            $id
        ]);
        
        logActivity('change_password', 'users', $id);
        
        return ['success' => true];
    }
    
    /**
     * Reset user password (admin function)
     */
    public function resetPassword($id, $newPassword) {
        $user = $this->getById($id);
        if (!$user) {
            return ['success' => false, 'message' => 'User not found'];
        }
        
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        
        $this->db->query("UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?", [
            $hashedPassword, 
            $id
        ]);
        
        logActivity('reset_password', 'users', $id, null, ['admin_reset' => true]);
        
        return ['success' => true];
    }
    
    /**
     * Update user status
     */
    public function updateStatus($id, $status) {
        $oldData = $this->getById($id);
        
        $this->db->query("UPDATE users SET status = ?, updated_at = NOW() WHERE id = ?", [$status, $id]);
        
        logActivity('update_status', 'users', $id, ['status' => $oldData['status']], ['status' => $status]);
        
        return ['success' => true];
    }
    
    /**
     * Create customer record
     */
    private function createCustomerRecord($userId, $data) {
        $sql = "INSERT INTO customers (user_id, company_name, tax_id, license_number, license_expiry, 
                                       license_state, date_of_birth, preferred_car_type, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $params = [
            $userId,
            $data['company_name'] ?? null,
            $data['tax_id'] ?? null,
            $data['license_number'] ?? null,
            $data['license_expiry'] ?? null,
            $data['license_state'] ?? null,
            $data['date_of_birth'] ?? null,
            $data['preferred_car_type'] ?? null
        ];
        
        $this->db->query($sql, $params);
    }
    
    /**
     * Create driver record
     */
    private function createDriverRecord($userId, $data) {
        $sql = "INSERT INTO drivers (user_id, license_number, license_type, license_expiry, hire_date, 
                                     commission_rate, commission_type, emergency_contact_name, 
                                     emergency_contact_phone, status, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $params = [
            $userId,
            $data['license_number'] ?? null,
            $data['license_type'] ?? 'B',
            $data['license_expiry'] ?? null,
            $data['hire_date'] ?? null,
            $data['commission_rate'] ?? 15.00,
            $data['commission_type'] ?? 'percentage',
            $data['emergency_contact_name'] ?? null,
            $data['emergency_contact_phone'] ?? null,
            'pending'
        ];
        
        $this->db->query($sql, $params);
    }
    
    /**
     * Get user statistics
     */
    public function getStatistics() {
        $stats = [];
        
        // Total users
        $stats['total'] = $this->db->fetch("SELECT COUNT(*) as count FROM users")['count'];
        
        // Users by role
        $roleStats = $this->db->fetchAll("SELECT role, COUNT(*) as count FROM users GROUP BY role");
        foreach ($roleStats as $stat) {
            $stats['by_role'][$stat['role']] = $stat['count'];
        }
        
        // Users by status
        $statusStats = $this->db->fetchAll("SELECT status, COUNT(*) as count FROM users GROUP BY status");
        foreach ($statusStats as $stat) {
            $stats['by_status'][$stat['status']] = $stat['count'];
        }
        
        // Recent registrations (last 30 days)
        $stats['recent'] = $this->db->fetch("SELECT COUNT(*) as count FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)")['count'];
        
        return $stats;
    }
    
    /**
     * Get activity logs for user
     */
    public function getActivityLogs($userId, $limit = 50) {
        $sql = "SELECT * FROM activity_logs WHERE user_id = ? ORDER BY created_at DESC LIMIT ?";
        return $this->db->fetchAll($sql, [$userId, $limit]);
    }
    
    /**
     * Search users
     */
    public function search($query, $role = null) {
        $where = "(username LIKE ? OR email LIKE ? OR first_name LIKE ? OR last_name LIKE ?)";
        $params = ["%$query%", "%$query%", "%$query%", "%$query%"];
        
        if ($role) {
            $where .= " AND role = ?";
            $params[] = $role;
        }
        
        $sql = "SELECT * FROM users WHERE $where ORDER BY first_name, last_name LIMIT 20";
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Get user count for pagination
     */
    public function getCount($search = '', $role = '', $status = '') {
        $where = [];
        $params = [];
        
        if (!empty($search)) {
            $where[] = "(username LIKE ? OR email LIKE ? OR first_name LIKE ? OR last_name LIKE ?)";
            $searchParam = "%$search%";
            $params = array_merge($params, [$searchParam, $searchParam, $searchParam, $searchParam]);
        }
        
        if (!empty($role)) {
            $where[] = "role = ?";
            $params[] = $role;
        }
        
        if (!empty($status)) {
            $where[] = "status = ?";
            $params[] = $status;
        }
        
        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        
        $sql = "SELECT COUNT(*) as count FROM users $whereClause";
        $result = $this->db->fetch($sql, $params);
        
        return $result['count'];
    }
}