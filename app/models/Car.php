<?php
require_once __DIR__ . "/../../includes/functions.php";

class CarModel extends BaseModel {
    protected $table_name = "cars";

    /**
     * Create a new car record
     */
    public function create($data) {
        $query = "INSERT INTO " . $this->table_name . " 
                  (brand, model, year, plate_number, daily_rate, fuel_type, transmission, seating_capacity, description, category_id) 
                  VALUES (:brand, :model, :year, :plate_number, :daily_rate, :fuel_type, :transmission, :seating_capacity, :description, :category_id)";
        
        $stmt = $this->db->prepare($query);
        
        // Sanitize and bind
        return $stmt->execute([
            ':brand' => htmlspecialchars(strip_tags($data['brand'])),
            ':model' => htmlspecialchars(strip_tags($data['model'])),
            ':year' => (int)$data['year'],
            ':plate_number' => htmlspecialchars(strip_tags($data['plate_number'])),
            ':daily_rate' => (float)$data['daily_rate'],
            ':fuel_type' => $data['fuel_type'],
            ':transmission' => $data['transmission'],
            ':seating_capacity' => (int)$data['seating_capacity'],
            ':description' => htmlspecialchars(strip_tags($data['description'])),
            ':category_id' => (int)$data['category_id']
        ]);
    }

    /**
     * Get available cars
     */
    public function getAvailable($filters = []) {
        $query = "SELECT c.*, cat.name as category_name 
                  FROM " . $this->table_name . " c
                  LEFT JOIN categories cat ON c.category_id = cat.id
                  WHERE c.status = 'Available'";
        
        // Add more filter logic here
        
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
?>
