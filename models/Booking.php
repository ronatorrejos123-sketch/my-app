<?php
/**
 * Booking Model
 * Car Rental Management System
 */

class Booking {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Get all bookings with pagination
     */
    public function getAll($limit = 20, $offset = 0, $search = '', $status = '', $customerId = null) {
        $where = [];
        $params = [];
        
        if (!empty($search)) {
            $where[] = "(b.booking_number LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR c.make LIKE ? OR c.model LIKE ?)";
            $searchParam = "%$search%";
            $params = array_merge($params, [$searchParam, $searchParam, $searchParam, $searchParam, $searchParam]);
        }
        
        if (!empty($status)) {
            $where[] = "b.status = ?";
            $params[] = $status;
        }
        
        if ($customerId) {
            $where[] = "b.customer_id = ?";
            $params[] = $customerId;
        }
        
        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        
        $sql = "SELECT b.*, u.first_name, u.last_name, u.email, c.make, c.model, c.license_plate,
                       dr.first_name as driver_first_name, dr.last_name as driver_last_name
                FROM bookings b
                LEFT JOIN customers cs ON b.customer_id = cs.id
                LEFT JOIN users u ON cs.user_id = u.id
                LEFT JOIN cars c ON b.car_id = c.id
                LEFT JOIN drivers d ON b.driver_id = d.id
                LEFT JOIN users dr ON d.user_id = dr.id
                $whereClause
                ORDER BY b.created_at DESC
                LIMIT ? OFFSET ?";
        
        $params[] = $limit;
        $params[] = $offset;
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Get booking by ID
     */
    public function getById($id) {
        $sql = "SELECT b.*, u.first_name, u.last_name, u.email, u.phone,
                       c.make, c.model, c.license_plate, c.year as car_year,
                       cs.company_name, cs.tax_id,
                       d.first_name as driver_first_name, d.last_name as driver_last_name,
                       dr.license_number as driver_license
                FROM bookings b
                LEFT JOIN customers cs ON b.customer_id = cs.id
                LEFT JOIN users u ON cs.user_id = u.id
                LEFT JOIN cars c ON b.car_id = c.id
                LEFT JOIN drivers d ON b.driver_id = d.id
                LEFT JOIN users dr ON d.user_id = dr.id
                WHERE b.id = ?";
        
        return $this->db->fetch($sql, [$id]);
    }
    
    /**
     * Create new booking
     */
    public function create($data) {
        $this->db->beginTransaction();
        
        try {
            // Validate booking data
            if (strtotime($data['pickup_date']) <= time()) {
                throw new Exception('Pickup date must be in the future');
            }
            
            if (strtotime($data['return_date']) <= strtotime($data['pickup_date'])) {
                throw new Exception('Return date must be after pickup date');
            }
            
            // Check car availability
            if ($data['car_id'] && !isCarAvailable($data['car_id'], $data['pickup_date'], $data['return_date'])) {
                throw new Exception('Car is not available for the selected dates');
            }
            
            // Get car details for pricing
            $car = null;
            if ($data['car_id']) {
                $carModel = new Car();
                $car = $carModel->getById($data['car_id']);
                if (!$car) {
                    throw new Exception('Car not found');
                }
            }
            
            // Calculate total amount
            $totalAmount = 0;
            if ($car) {
                $totalAmount = calculateRentalAmount(
                    $car['daily_rate'],
                    $data['pickup_date'],
                    $data['return_date'],
                    $car['weekly_rate'],
                    $car['monthly_rate']
                );
            }
            
            // Generate booking number
            $bookingNumber = generateBookingNumber();
            
            // Insert booking
            $sql = "INSERT INTO bookings (booking_number, customer_id, car_id, driver_id, pickup_date, 
                                          return_date, pickup_location, return_location, pickup_notes, 
                                          status, total_amount, created_at, created_by) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)";
            
            $params = [
                $bookingNumber,
                $data['customer_id'],
                $data['car_id'],
                $data['driver_id'] ?? null,
                $data['pickup_date'],
                $data['return_date'],
                $data['pickup_location'],
                $data['return_location'],
                $data['pickup_notes'] ?? null,
                $data['status'] ?? 'pending',
                $totalAmount,
                getCurrentUserId()
            ];
            
            $bookingId = $this->db->lastInsertId();
            $this->db->query($sql, $params);
            
            // Create invoice
            $this->createInvoice($bookingId);
            
            $this->db->commit();
            
            logActivity('create', 'bookings', $bookingId, null, $data);
            
            return ['success' => true, 'booking_id' => $bookingId, 'booking_number' => $bookingNumber];
        } catch (Exception $e) {
            $this->db->rollback();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    /**
     * Update booking
     */
    public function update($id, $data) {
        $oldData = $this->getById($id);
        if (!$oldData) {
            return ['success' => false, 'message' => 'Booking not found'];
        }
        
        $this->db->beginTransaction();
        
        try {
            // Check if car is available (if changing car)
            if (isset($data['car_id']) && $data['car_id'] != $oldData['car_id']) {
                if (!isCarAvailable($data['car_id'], $data['pickup_date'] ?? $oldData['pickup_date'], 
                                   $data['return_date'] ?? $oldData['return_date'], $id)) {
                    throw new Exception('Car is not available for the selected dates');
                }
            }
            
            // Recalculate amount if dates or car changed
            $totalAmount = $oldData['total_amount'];
            if (isset($data['car_id']) || isset($data['pickup_date']) || isset($data['return_date'])) {
                $carId = $data['car_id'] ?? $oldData['car_id'];
                if ($carId) {
                    $carModel = new Car();
                    $car = $carModel->getById($carId);
                    if ($car) {
                        $pickupDate = $data['pickup_date'] ?? $oldData['pickup_date'];
                        $returnDate = $data['return_date'] ?? $oldData['return_date'];
                        $totalAmount = calculateRentalAmount(
                            $car['daily_rate'],
                            $pickupDate,
                            $returnDate,
                            $car['weekly_rate'],
                            $car['monthly_rate']
                        );
                    }
                }
            }
            
            // Update booking
            $sql = "UPDATE bookings SET car_id = ?, driver_id = ?, pickup_date = ?, return_date = ?, 
                           pickup_location = ?, return_location = ?, pickup_notes = ?, return_notes = ?, 
                           status = ?, total_amount = ?, updated_at = NOW() 
                    WHERE id = ?";
            
            $params = [
                $data['car_id'] ?? $oldData['car_id'],
                $data['driver_id'] ?? $oldData['driver_id'],
                $data['pickup_date'] ?? $oldData['pickup_date'],
                $data['return_date'] ?? $oldData['return_date'],
                $data['pickup_location'] ?? $oldData['pickup_location'],
                $data['return_location'] ?? $oldData['return_location'],
                $data['pickup_notes'] ?? $oldData['pickup_notes'],
                $data['return_notes'] ?? $oldData['return_notes'],
                $data['status'] ?? $oldData['status'],
                $totalAmount,
                $id
            ];
            
            $this->db->query($sql, $params);
            
            // Update invoice amount
            $this->updateInvoiceAmount($id, $totalAmount);
            
            $this->db->commit();
            
            logActivity('update', 'bookings', $id, $oldData, $data);
            
            return ['success' => true];
        } catch (Exception $e) {
            $this->db->rollback();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    /**
     * Cancel booking
     */
    public function cancel($id, $reason) {
        $oldData = $this->getById($id);
        if (!$oldData) {
            return ['success' => false, 'message' => 'Booking not found'];
        }
        
        // Calculate cancellation fee
        $hoursUntilPickup = (strtotime($oldData['pickup_date']) - time()) / 3600;
        $cancellationFee = 0;
        
        if ($hoursUntilPickup < 24) {
            $cancellationFee = $oldData['total_amount'] * 0.5; // 50% fee
        } elseif ($hoursUntilPickup < 48) {
            $cancellationFee = $oldData['total_amount'] * 0.25; // 25% fee
        }
        
        $this->db->beginTransaction();
        
        try {
            // Update booking status
            $sql = "UPDATE bookings SET status = 'cancelled', cancellation_reason = ?, 
                           cancellation_fee = ?, updated_at = NOW() 
                    WHERE id = ?";
            
            $this->db->query($sql, [$reason, $cancellationFee, $id]);
            
            // Update invoice
            $this->updateInvoiceCancellation($id, $cancellationFee);
            
            $this->db->commit();
            
            logActivity('cancel', 'bookings', $id, $oldData, ['reason' => $reason, 'fee' => $cancellationFee]);
            
            return ['success' => true, 'cancellation_fee' => $cancellationFee];
        } catch (Exception $e) {
            $this->db->rollback();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    /**
     * Create invoice for booking
     */
    private function createInvoice($bookingId) {
        $booking = $this->getById($bookingId);
        $invoiceNumber = generateInvoiceNumber();
        $taxRate = getSystemSetting('tax_rate', 10);
        $subtotal = $booking['total_amount'];
        $taxAmount = ($subtotal * $taxRate) / 100;
        $totalAmount = $subtotal + $taxAmount;
        
        $sql = "INSERT INTO invoices (invoice_number, booking_id, customer_id, issue_date, due_date, 
                                      subtotal, tax_rate, tax_amount, total_amount, status, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'draft', NOW())";
        
        $params = [
            $invoiceNumber,
            $bookingId,
            $booking['customer_id'],
            date('Y-m-d'),
            date('Y-m-d', strtotime('+30 days')),
            $subtotal,
            $taxRate,
            $taxAmount,
            $totalAmount
        ];
        
        $this->db->query($sql, $params);
    }
    
    /**
     * Update invoice amount when booking changes
     */
    private function updateInvoiceAmount($bookingId, $newTotal) {
        $booking = $this->getById($bookingId);
        $taxRate = getSystemSetting('tax_rate', 10);
        $subtotal = $newTotal;
        $taxAmount = ($subtotal * $taxRate) / 100;
        $totalAmount = $subtotal + $taxAmount;
        
        $sql = "UPDATE invoices SET subtotal = ?, tax_amount = ?, total_amount = ? WHERE booking_id = ?";
        $this->db->query($sql, [$subtotal, $taxAmount, $totalAmount, $bookingId]);
    }
    
    /**
     * Update invoice for cancellation
     */
    private function updateInvoiceCancellation($bookingId, $cancellationFee) {
        $sql = "UPDATE invoices SET total_amount = ?, status = 'cancelled' WHERE booking_id = ?";
        $this->db->query($sql, [$cancellationFee, $bookingId]);
    }
    
    /**
     * Check in car (pickup)
     */
    public function checkIn($id, $data) {
        $oldData = $this->getById($id);
        if (!$oldData) {
            return ['success' => false, 'message' => 'Booking not found'];
        }
        
        $sql = "UPDATE bookings SET status = 'picked_up', fuel_level_pickup = ?, 
                       mileage_pickup = ?, pickup_notes = ?, updated_at = NOW() 
                WHERE id = ?";
        
        $params = [
            $data['fuel_level_pickup'],
            $data['mileage_pickup'],
            $data['pickup_notes'] ?? $oldData['pickup_notes'],
            $id
        ];
        
        $this->db->query($sql, $params);
        
        logActivity('check_in', 'bookings', $id, $oldData, $data);
        
        return ['success' => true];
    }
    
    /**
     * Check out car (return)
     */
    public function checkOut($id, $data) {
        $oldData = $this->getById($id);
        if (!$oldData) {
            return ['success' => false, 'message' => 'Booking not found'];
        }
        
        // Calculate additional charges (late return, damage, etc.)
        $additionalCharges = 0;
        
        if (!empty($data['damage_cost'])) {
            $additionalCharges += $data['damage_cost'];
        }
        
        if (!empty($data['late_fee'])) {
            $additionalCharges += $data['late_fee'];
        }
        
        // Update total amount
        $newTotal = $oldData['total_amount'] + $additionalCharges;
        
        $sql = "UPDATE bookings SET status = 'returned', fuel_level_return = ?, 
                       mileage_return = ?, damage_notes = ?, updated_at = NOW() 
                WHERE id = ?";
        
        $params = [
            $data['fuel_level_return'],
            $data['mileage_return'],
            $data['damage_notes'],
            $id
        ];
        
        $this->db->query($sql, $params);
        
        // Update invoice with additional charges
        if ($additionalCharges > 0) {
            $this->updateInvoiceAmount($id, $newTotal);
        }
        
        // Update car mileage
        if (!empty($data['mileage_return'])) {
            $carModel = new Car();
            $carModel->updateMileage($oldData['car_id'], $data['mileage_return']);
        }
        
        logActivity('check_out', 'bookings', $id, $oldData, $data);
        
        return ['success' => true, 'additional_charges' => $additionalCharges];
    }
    
    /**
     * Get booking statistics
     */
    public function getStatistics($dateFrom = null, $dateTo = null) {
        $where = [];
        $params = [];
        
        if ($dateFrom) {
            $where[] = "DATE(created_at) >= ?";
            $params[] = $dateFrom;
        }
        
        if ($dateTo) {
            $where[] = "DATE(created_at) <= ?";
            $params[] = $dateTo;
        }
        
        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        
        $stats = [];
        
        // Total bookings
        $stats['total'] = $this->db->fetch("SELECT COUNT(*) as count FROM bookings $whereClause", $params)['count'];
        
        // Bookings by status
        $statusStats = $this->db->fetchAll("SELECT status, COUNT(*) as count FROM bookings $whereClause GROUP BY status", $params);
        foreach ($statusStats as $stat) {
            $stats['by_status'][$stat['status']] = $stat['count'];
        }
        
        // Revenue
        $stats['revenue'] = $this->db->fetch("SELECT SUM(total_amount) as total FROM bookings $whereClause AND status != 'cancelled'", $params)['total'] ?? 0;
        
        // Average booking value
        $stats['average_booking'] = $this->db->fetch("SELECT AVG(total_amount) as avg FROM bookings $whereClause AND status != 'cancelled'", $params)['avg'] ?? 0;
        
        // Monthly trend
        $stats['monthly'] = $this->db->fetchAll("SELECT DATE_FORMAT(created_at, '%Y-%m') as month, 
                                                       COUNT(*) as bookings, SUM(total_amount) as revenue 
                                                FROM bookings $whereClause 
                                                GROUP BY DATE_FORMAT(created_at, '%Y-%m') 
                                                ORDER BY month DESC LIMIT 12", $params);
        
        return $stats;
    }
    
    /**
     * Get bookings for calendar
     */
    public function getCalendarBookings($startDate, $endDate) {
        $sql = "SELECT b.*, u.first_name, u.last_name, c.make, c.model
                FROM bookings b
                LEFT JOIN customers cs ON b.customer_id = cs.id
                LEFT JOIN users u ON cs.user_id = u.id
                LEFT JOIN cars c ON b.car_id = c.id
                WHERE (b.pickup_date BETWEEN ? AND ?) OR (b.return_date BETWEEN ? AND ?)
                ORDER BY b.pickup_date";
        
        return $this->db->fetchAll($sql, [$startDate, $endDate, $startDate, $endDate]);
    }
    
    /**
     * Get booking count for pagination
     */
    public function getCount($search = '', $status = '', $customerId = null) {
        $where = [];
        $params = [];
        
        if (!empty($search)) {
            $where[] = "(b.booking_number LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR c.make LIKE ? OR c.model LIKE ?)";
            $searchParam = "%$search%";
            $params = array_merge($params, [$searchParam, $searchParam, $searchParam, $searchParam, $searchParam]);
        }
        
        if (!empty($status)) {
            $where[] = "b.status = ?";
            $params[] = $status;
        }
        
        if ($customerId) {
            $where[] = "b.customer_id = ?";
            $params[] = $customerId;
        }
        
        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        
        $sql = "SELECT COUNT(*) as count 
                FROM bookings b
                LEFT JOIN customers cs ON b.customer_id = cs.id
                LEFT JOIN users u ON cs.user_id = u.id
                LEFT JOIN cars c ON b.car_id = c.id
                $whereClause";
        
        $result = $this->db->fetch($sql, $params);
        
        return $result['count'];
    }
}