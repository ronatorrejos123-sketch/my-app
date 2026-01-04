<?php
/**
 * Car Model
 * Car Rental Management System
 */

class Car {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Get all cars with pagination
     */
    public function getAll($limit = 20, $offset = 0, $search = '', $category = '', $status = '') {
        $where = [];
        $params = [];
        
        if (!empty($search)) {
            $where[] = "(make LIKE ? OR model LIKE ? OR license_plate LIKE ?)";
            $searchParam = "%$search%";
            $params = array_merge($params, [$searchParam, $searchParam, $searchParam]);
        }
        
        if (!empty($category)) {
            $where[] = "category_id = ?";
            $params[] = $category;
        }
        
        if (!empty($status)) {
            $where[] = "status = ?";
            $params[] = $status;
        }
        
        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        
        $sql = "SELECT c.*, cc.name as category_name 
                FROM cars c 
                LEFT JOIN car_categories cc ON c.category_id = cc.id 
                $whereClause 
                ORDER BY c.created_at DESC 
                LIMIT ? OFFSET ?";
        
        $params[] = $limit;
        $params[] = $offset;
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Get car by ID
     */
    public function getById($id) {
        $sql = "SELECT c.*, cc.name as category_name 
                FROM cars c 
                LEFT JOIN car_categories cc ON c.category_id = cc.id 
                WHERE c.id = ?";
        
        return $this->db->fetch($sql, [$id]);
    }
    
    /**
     * Get car images
     */
    public function getImages($carId) {
        $sql = "SELECT * FROM car_images WHERE car_id = ? ORDER BY sort_order, is_primary DESC, uploaded_at ASC";
        return $this->db->fetchAll($sql, [$carId]);
    }
    
    /**
     * Get primary image
     */
    public function getPrimaryImage($carId) {
        $sql = "SELECT * FROM car_images WHERE car_id = ? AND is_primary = 1 LIMIT 1";
        return $this->db->fetch($sql, [$carId]);
    }
    
    /**
     * Create new car
     */
    public function create($data) {
        $this->db->beginTransaction();
        
        try {
            // Insert car
            $sql = "INSERT INTO cars (make, model, year, category_id, license_plate, vin, color, mileage, 
                           fuel_type, transmission, seats, doors, daily_rate, weekly_rate, monthly_rate, 
                           status, description, features, insurance_provider, insurance_policy, 
                           insurance_expiry, registration_expiry, last_maintenance, next_maintenance, 
                           gps_device_id, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            
            $params = [
                $data['make'],
                $data['model'],
                $data['year'],
                $data['category_id'],
                $data['license_plate'],
                $data['vin'],
                $data['color'],
                $data['mileage'] ?? 0,
                $data['fuel_type'],
                $data['transmission'],
                $data['seats'],
                $data['doors'],
                $data['daily_rate'],
                $data['weekly_rate'] ?? null,
                $data['monthly_rate'] ?? null,
                $data['status'],
                $data['description'],
                isset($data['features']) ? json_encode($data['features']) : null,
                $data['insurance_provider'] ?? null,
                $data['insurance_policy'] ?? null,
                $data['insurance_expiry'] ?? null,
                $data['registration_expiry'] ?? null,
                $data['last_maintenance'] ?? null,
                $data['next_maintenance'] ?? null,
                $data['gps_device_id'] ?? null
            ];
            
            $carId = $this->db->lastInsertId();
            $this->db->query($sql, $params);
            
            // Handle image uploads
            if (!empty($data['images'])) {
                $this->saveImages($carId, $data['images']);
            }
            
            $this->db->commit();
            
            logActivity('create', 'cars', $carId, null, $data);
            
            return ['success' => true, 'car_id' => $carId];
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Update car
     */
    public function update($id, $data) {
        $oldData = $this->getById($id);
        if (!$oldData) {
            return ['success' => false, 'message' => 'Car not found'];
        }
        
        $this->db->beginTransaction();
        
        try {
            // Update car
            $sql = "UPDATE cars SET make = ?, model = ?, year = ?, category_id = ?, license_plate = ?, 
                           vin = ?, color = ?, mileage = ?, fuel_type = ?, transmission = ?, seats = ?, 
                           doors = ?, daily_rate = ?, weekly_rate = ?, monthly_rate = ?, status = ?, 
                           description = ?, features = ?, insurance_provider = ?, insurance_policy = ?, 
                           insurance_expiry = ?, registration_expiry = ?, last_maintenance = ?, 
                           next_maintenance = ?, gps_device_id = ?, updated_at = NOW() 
                    WHERE id = ?";
            
            $params = [
                $data['make'],
                $data['model'],
                $data['year'],
                $data['category_id'],
                $data['license_plate'],
                $data['vin'],
                $data['color'],
                $data['mileage'] ?? 0,
                $data['fuel_type'],
                $data['transmission'],
                $data['seats'],
                $data['doors'],
                $data['daily_rate'],
                $data['weekly_rate'] ?? null,
                $data['monthly_rate'] ?? null,
                $data['status'],
                $data['description'],
                isset($data['features']) ? json_encode($data['features']) : null,
                $data['insurance_provider'] ?? null,
                $data['insurance_policy'] ?? null,
                $data['insurance_expiry'] ?? null,
                $data['registration_expiry'] ?? null,
                $data['last_maintenance'] ?? null,
                $data['next_maintenance'] ?? null,
                $data['gps_device_id'] ?? null,
                $id
            ];
            
            $this->db->query($sql, $params);
            
            // Handle new images
            if (!empty($data['images'])) {
                $this->saveImages($id, $data['images']);
            }
            
            $this->db->commit();
            
            logActivity('update', 'cars', $id, $oldData, $data);
            
            return ['success' => true];
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Delete car
     */
    public function delete($id) {
        $oldData = $this->getById($id);
        if (!$oldData) {
            return ['success' => false, 'message' => 'Car not found'];
        }
        
        $this->db->beginTransaction();
        
        try {
            // Delete images from disk
            $images = $this->getImages($id);
            foreach ($images as $image) {
                $imagePath = __DIR__ . '/../uploads/cars/' . $image['filename'];
                if (file_exists($imagePath)) {
                    unlink($imagePath);
                }
            }
            
            // Delete car (images will be deleted via foreign key cascade)
            $this->db->query("DELETE FROM cars WHERE id = ?", [$id]);
            
            $this->db->commit();
            
            logActivity('delete', 'cars', $id, $oldData, null);
            
            return ['success' => true];
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Save car images
     */
    private function saveImages($carId, $images) {
        foreach ($images as $index => $imageData) {
            if (isset($imageData['filename'])) {
                $isPrimary = $index === 0 ? 1 : 0;
                
                $sql = "INSERT INTO car_images (car_id, filename, original_name, file_size, mime_type, is_primary, sort_order) 
                        VALUES (?, ?, ?, ?, ?, ?, ?)";
                
                $params = [
                    $carId,
                    $imageData['filename'],
                    $imageData['original_name'],
                    $imageData['file_size'],
                    $imageData['mime_type'],
                    $isPrimary,
                    $index
                ];
                
                $this->db->query($sql, $params);
            }
        }
    }
    
    /**
     * Set primary image
     */
    public function setPrimaryImage($carId, $imageId) {
        $this->db->beginTransaction();
        
        try {
            // Remove primary flag from all images
            $this->db->query("UPDATE car_images SET is_primary = 0 WHERE car_id = ?", [$carId]);
            
            // Set new primary image
            $this->db->query("UPDATE car_images SET is_primary = 1 WHERE id = ? AND car_id = ?", [$imageId, $carId]);
            
            $this->db->commit();
            
            return ['success' => true];
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Delete image
     */
    public function deleteImage($imageId) {
        $image = $this->db->fetch("SELECT * FROM car_images WHERE id = ?", [$imageId]);
        
        if (!$image) {
            return ['success' => false, 'message' => 'Image not found'];
        }
        
        // Delete from database
        $this->db->query("DELETE FROM car_images WHERE id = ?", [$imageId]);
        
        // Delete file from disk
        $imagePath = __DIR__ . '/../uploads/cars/' . $image['filename'];
        if (file_exists($imagePath)) {
            unlink($imagePath);
        }
        
        return ['success' => true];
    }
    
    /**
     * Get available cars for booking
     */
    public function getAvailable($pickupDate, $returnDate) {
        $sql = "SELECT DISTINCT c.*, cc.name as category_name 
                FROM cars c 
                LEFT JOIN car_categories cc ON c.category_id = cc.id 
                LEFT JOIN bookings b ON c.id = b.car_id 
                WHERE c.status = 'available' 
                AND c.id NOT IN (
                    SELECT car_id FROM bookings 
                    WHERE status NOT IN ('cancelled', 'completed') 
                    AND (
                        (pickup_date <= ? AND return_date >= ?)
                        OR (pickup_date <= ? AND return_date >= ?)
                        OR (pickup_date >= ? AND return_date <= ?)
                    )
                )";
        
        $params = [$returnDate, $pickupDate, $returnDate, $returnDate, $pickupDate, $returnDate];
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Get car statistics
     */
    public function getStatistics() {
        $stats = [];
        
        // Total cars
        $stats['total'] = $this->db->fetch("SELECT COUNT(*) as count FROM cars")['count'];
        
        // Cars by status
        $statusStats = $this->db->fetchAll("SELECT status, COUNT(*) as count FROM cars GROUP BY status");
        foreach ($statusStats as $stat) {
            $stats['by_status'][$stat['status']] = $stat['count'];
        }
        
        // Cars by category
        $categoryStats = $this->db->fetchAll("SELECT cc.name, COUNT(*) as count 
                                              FROM cars c 
                                              LEFT JOIN car_categories cc ON c.category_id = cc.id 
                                              GROUP BY c.category_id");
        foreach ($categoryStats as $stat) {
            $stats['by_category'][$stat['name']] = $stat['count'];
        }
        
        return $stats;
    }
    
    /**
     * Get maintenance alerts
     */
    public function getMaintenanceAlerts($days = 30) {
        $sql = "SELECT c.*, ml.next_service_date, ml.next_service_mileage 
                FROM cars c 
                LEFT JOIN maintenance_logs ml ON c.id = ml.car_id 
                WHERE (ml.next_service_date IS NOT NULL AND ml.next_service_date <= DATE_ADD(NOW(), INTERVAL ? DAY))
                OR (ml.next_service_mileage IS NOT NULL AND c.mileage >= ml.next_service_mileage)
                AND c.status != 'out_of_service'";
        
        return $this->db->fetchAll($sql, [$days]);
    }
    
    /**
     * Update car mileage
     */
    public function updateMileage($id, $newMileage) {
        $oldData = $this->getById($id);
        
        $sql = "UPDATE cars SET mileage = ?, updated_at = NOW() WHERE id = ?";
        $this->db->query($sql, [$newMileage, $id]);
        
        logActivity('update_mileage', 'cars', $id, ['mileage' => $oldData['mileage']], ['mileage' => $newMileage]);
        
        return ['success' => true];
    }
}