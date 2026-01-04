<?php
require_once __DIR__ . "/../../includes/functions.php";

class DriverModel extends BaseModel {
    protected $table_name = "drivers";

    /**
     * Create a new driver record
     */
    public function create($data) {
        $query = "INSERT INTO " . $this->table_name . " 
                  (full_name, license_number, license_expiry, phone, email, address, commission_rate, commission_type) 
                  VALUES (:full_name, :license_number, :license_expiry, :phone, :email, :address, :commission_rate, :commission_type)";
        
        $stmt = $this->db->prepare($query);
        
        return $stmt->execute([
            ':full_name' => htmlspecialchars(strip_tags($data['full_name'])),
            ':license_number' => htmlspecialchars(strip_tags($data['license_number'])),
            ':license_expiry' => $data['license_expiry'],
            ':phone' => htmlspecialchars(strip_tags($data['phone'])),
            ':email' => htmlspecialchars(strip_tags($data['email'])),
            ':address' => htmlspecialchars(strip_tags($data['address'])),
            ':commission_rate' => (float)$data['commission_rate'],
            ':commission_type' => $data['commission_type']
        ]);
    }

    /**
     * Get active/available drivers
     */
    public function getActive() {
        $query = "SELECT * FROM " . $this->table_name . " WHERE status = 'Active'";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
?>
