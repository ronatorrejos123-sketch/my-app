<?php
require_once __DIR__ . "/../../includes/functions.php";

class ReportModel extends BaseModel {
    /**
     * Get Revenue statistics for a period
     */
    public function getRevenueData($period = 'monthly') {
        $format = ($period === 'monthly') ? '%Y-%m' : '%Y';
        $query = "SELECT DATE_FORMAT(created_at, '$format') as label, SUM(amount) as total 
                  FROM payments 
                  WHERE status = 'Success' 
                  GROUP BY label 
                  ORDER BY label ASC";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Most profitable cars
     */
    public function getTopCars() {
        $query = "SELECT c.brand, c.model, SUM(b.total_amount) as earnings 
                  FROM bookings b
                  JOIN cars c ON b.car_id = c.id
                  WHERE b.status = 'Completed'
                  GROUP BY c.id
                  ORDER BY earnings DESC
                  LIMIT 5";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Utilization Rate
     */
    public function getCarUtilization() {
        $query = "SELECT status, COUNT(*) as count FROM cars GROUP BY status";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
?>
