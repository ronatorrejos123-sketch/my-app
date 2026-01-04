<?php
require_once __DIR__ . "/../../includes/functions.php";

class BookingModel extends BaseModel {
    protected $table_name = "bookings";

    /**
     * Create a new booking
     */
    public function create($data) {
        $booking_code = 'BK-' . strtoupper(bin2hex(random_bytes(4)));
        
        $query = "INSERT INTO " . $this->table_name . " 
                  (booking_code, user_id, car_id, driver_id, pickup_datetime, return_datetime, pickup_location, return_location, total_amount, tax_amount) 
                  VALUES (:booking_code, :user_id, :car_id, :driver_id, :pickup_datetime, :return_datetime, :pickup_location, :return_location, :total_amount, :tax_amount)";
        
        $stmt = $this->db->prepare($query);
        
        $stmt->execute([
            ':booking_code' => $booking_code,
            ':user_id' => $data['user_id'] ?? null,
            ':car_id' => $data['car_id'],
            ':driver_id' => $data['driver_id'] ?? null,
            ':pickup_datetime' => $data['pickup_datetime'],
            ':return_datetime' => $data['return_datetime'],
            ':pickup_location' => htmlspecialchars(strip_tags($data['pickup_location'])),
            ':return_location' => htmlspecialchars(strip_tags($data['return_location'])),
            ':total_amount' => (float)$data['total_amount'],
            ':tax_amount' => (float)($data['tax_amount'] ?? 0)
        ]);

        return $this->db->lastInsertId();
    }

    /**
     * Get booking details with car and driver info
     */
    public function getDetails($id) {
        $query = "SELECT b.*, c.brand, c.model, c.plate_number, d.full_name as driver_name 
                  FROM " . $this->table_name . " b
                  JOIN cars c ON b.car_id = c.id
                  LEFT JOIN drivers d ON b.driver_id = d.id
                  WHERE b.id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Check car availability for date range
     */
    public function isCarAvailable($car_id, $start, $end) {
        $query = "SELECT COUNT(*) FROM " . $this->table_name . " 
                  WHERE car_id = ? 
                  AND status NOT IN ('Cancelled', 'Refunded')
                  AND ((pickup_datetime BETWEEN ? AND ?) OR (return_datetime BETWEEN ? AND ?))";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$car_id, $start, $end, $start, $end]);
        return $stmt->fetchColumn() == 0;
    }
}
?>
