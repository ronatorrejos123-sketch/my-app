<?php
require_once __DIR__ . "/../../includes/functions.php";

class UserModel extends BaseModel {
    protected $table_name = "users";

    /**
     * Create user
     */
    public function create($data) {
        $query = "INSERT INTO " . $this->table_name . " 
                  (username, email, password_hash, role, full_name, phone) 
                  VALUES (:username, :email, :password_hash, :role, :full_name, :phone)";
        
        $stmt = $this->db->prepare($query);
        
        return $stmt->execute([
            ':username' => htmlspecialchars(strip_tags($data['username'])),
            ':email' => htmlspecialchars(strip_tags($data['email'])),
            ':password_hash' => password_hash($data['password'], PASSWORD_BCRYPT),
            ':role' => $data['role'] ?? 'Staff',
            ':full_name' => htmlspecialchars(strip_tags($data['full_name'])),
            ':phone' => htmlspecialchars(strip_tags($data['phone']))
        ]);
    }

    /**
     * Find by username or email
     */
    public function findByLogin($login) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE username = ? OR email = ? LIMIT 0,1";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$login, $login]);
        return $stmt->fetch();
    }

    /**
     * Update last login
     */
    public function updateLastLogin($id) {
        $query = "UPDATE " . $this->table_name . " SET last_login = NOW() WHERE id = ?";
        $stmt = $this->db->prepare($query);
        return $stmt->execute([$id]);
    }
}
?>
