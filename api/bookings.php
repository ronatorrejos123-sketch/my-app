<?php
/**
 * API Bookings Endpoint
 * Car Rental Management System
 */

require_once '../includes/functions.php';
require_once '../models/Booking.php';
require_once '../models/Car.php';
header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$bookingModel = new Booking();
$carModel = new Car();

switch ($method) {
    case 'GET':
        handleGet();
        break;
    case 'POST':
        handlePost();
        break;
    case 'PUT':
        handlePut();
        break;
    default:
        createErrorResponse('Method not allowed', 405);
        break;
}

function handleGet() {
    global $bookingModel;
    
    $action = $_GET['action'] ?? 'list';
    
    switch ($action) {
        case 'list':
            // Require authentication for booking list
            Auth::requireAuth();
            
            $search = sanitize($_GET['search'] ?? '');
            $status = sanitize($_GET['status'] ?? '');
            $limit = min(50, (int)($_GET['limit'] ?? 20));
            $offset = (int)($_GET['offset'] ?? 0);
            
            try {
                $currentUser = Auth::getCurrentUser();
                $customerId = null;
                
                // If user is a customer, only show their bookings
                if ($currentUser['role'] === 'customer') {
                    $db = Database::getInstance();
                    $customer = $db->fetch("SELECT id FROM customers WHERE user_id = ?", [$currentUser['id']]);
                    $customerId = $customer ? $customer['id'] : null;
                }
                
                $bookings = $bookingModel->getAll($limit, $offset, $search, $status, $customerId);
                createSuccessResponse(['bookings' => $bookings]);
            } catch (Exception $e) {
                createErrorResponse('Failed to fetch bookings: ' . $e->getMessage());
            }
            break;
            
        case 'detail':
            $id = (int)($_GET['id'] ?? 0);
            if (!$id) {
                createErrorResponse('Booking ID is required');
            }
            
            try {
                $booking = $bookingModel->getById($id);
                if (!$booking) {
                    createErrorResponse('Booking not found', 404);
                }
                
                // Check if user can view this booking
                $currentUser = Auth::getCurrentUser();
                if ($currentUser['role'] === 'customer') {
                    $db = Database::getInstance();
                    $customer = $db->fetch("SELECT id FROM customers WHERE user_id = ?", [$currentUser['id']]);
                    if ($customer && $booking['customer_id'] != $customer['id']) {
                        createErrorResponse('Access denied', 403);
                    }
                }
                
                createSuccessResponse(['booking' => $booking]);
            } catch (Exception $e) {
                createErrorResponse('Failed to fetch booking details: ' . $e->getMessage());
            }
            break;
            
        case 'availability':
            $carId = (int)($_GET['car_id'] ?? 0);
            $pickupDate = $_GET['pickup_date'] ?? '';
            $returnDate = $_GET['return_date'] ?? '';
            
            if (!$carId || !$pickupDate || !$returnDate) {
                createErrorResponse('Car ID, pickup date, and return date are required');
            }
            
            try {
                $available = isCarAvailable($carId, $pickupDate, $returnDate);
                createSuccessResponse(['available' => $available]);
            } catch (Exception $e) {
                createErrorResponse('Failed to check availability: ' . $e->getMessage());
            }
            break;
            
        case 'statistics':
            // Require authentication and permission
            Auth::requireAuth();
            requirePermission('view_reports');
            
            $dateFrom = $_GET['date_from'] ?? null;
            $dateTo = $_GET['date_to'] ?? null;
            
            try {
                $stats = $bookingModel->getStatistics($dateFrom, $dateTo);
                createSuccessResponse(['statistics' => $stats]);
            } catch (Exception $e) {
                createErrorResponse('Failed to fetch statistics: ' . $e->getMessage());
            }
            break;
            
        default:
            createErrorResponse('Invalid action', 400);
            break;
    }
}

function handlePost() {
    global $bookingModel;
    
    $action = $_POST['action'] ?? 'create';
    
    switch ($action) {
        case 'create':
            // Allow both authenticated and guest bookings
            $bookingData = validateBookingData($_POST);
            if (!$bookingData['valid']) {
                createErrorResponse($bookingData['message']);
            }
            
            try {
                $result = $bookingModel->create($bookingData['data']);
                if ($result['success']) {
                    // Send confirmation email if user is logged in
                    $currentUser = Auth::getCurrentUser();
                    if ($currentUser) {
                        sendBookingConfirmationEmail($result['booking_id']);
                    }
                    
                    createSuccessResponse([
                        'booking_id' => $result['booking_id'],
                        'booking_number' => $result['booking_number']
                    ], 'Booking created successfully');
                } else {
                    createErrorResponse($result['message']);
                }
            } catch (Exception $e) {
                createErrorResponse('Failed to create booking: ' . $e->getMessage());
            }
            break;
            
        case 'cancel':
            // Require authentication for cancellation
            Auth::requireAuth();
            
            $bookingId = (int)($_POST['booking_id'] ?? 0);
            $reason = sanitize($_POST['reason'] ?? '');
            
            if (!$bookingId || !$reason) {
                createErrorResponse('Booking ID and reason are required');
            }
            
            try {
                $result = $bookingModel->cancel($bookingId, $reason);
                if ($result['success']) {
                    createSuccessResponse(['cancellation_fee' => $result['cancellation_fee']], 'Booking cancelled successfully');
                } else {
                    createErrorResponse($result['message']);
                }
            } catch (Exception $e) {
                createErrorResponse('Failed to cancel booking: ' . $e->getMessage());
            }
            break;
            
        case 'check_in':
            // Require authentication and permission
            Auth::requireAuth();
            requirePermission('manage_bookings');
            
            $bookingId = (int)($_POST['booking_id'] ?? 0);
            $checkInData = validateCheckInData($_POST);
            
            if (!$bookingId || !$checkInData['valid']) {
                createErrorResponse($checkInData['message'] ?? 'Invalid check-in data');
            }
            
            try {
                $result = $bookingModel->checkIn($bookingId, $checkInData['data']);
                if ($result['success']) {
                    createSuccessResponse(null, 'Car checked in successfully');
                } else {
                    createErrorResponse('Failed to check in car');
                }
            } catch (Exception $e) {
                createErrorResponse('Failed to check in car: ' . $e->getMessage());
            }
            break;
            
        case 'check_out':
            // Require authentication and permission
            Auth::requireAuth();
            requirePermission('manage_bookings');
            
            $bookingId = (int)($_POST['booking_id'] ?? 0);
            $checkOutData = validateCheckOutData($_POST);
            
            if (!$bookingId || !$checkOutData['valid']) {
                createErrorResponse($checkOutData['message'] ?? 'Invalid check-out data');
            }
            
            try {
                $result = $bookingModel->checkOut($bookingId, $checkOutData['data']);
                if ($result['success']) {
                    createSuccessResponse(['additional_charges' => $result['additional_charges']], 'Car checked out successfully');
                } else {
                    createErrorResponse('Failed to check out car');
                }
            } catch (Exception $e) {
                createErrorResponse('Failed to check out car: ' . $e->getMessage());
            }
            break;
            
        default:
            createErrorResponse('Invalid action', 400);
            break;
    }
}

function handlePut() {
    global $bookingModel;
    
    // Require authentication for updating bookings
    Auth::requireAuth();
    requirePermission('manage_bookings');
    
    $bookingId = (int)($_GET['id'] ?? 0);
    if (!$bookingId) {
        createErrorResponse('Booking ID is required');
    }
    
    $bookingData = validateBookingData($_POST);
    if (!$bookingData['valid']) {
        createErrorResponse($bookingData['message']);
    }
    
    try {
        $result = $bookingModel->update($bookingId, $bookingData['data']);
        if ($result['success']) {
            createSuccessResponse(null, 'Booking updated successfully');
        } else {
            createErrorResponse($result['message']);
        }
    } catch (Exception $e) {
        createErrorResponse('Failed to update booking: ' . $e->getMessage());
    }
}

function validateBookingData($data) {
    $required = ['pickup_date', 'return_date', 'pickup_location', 'return_location'];
    
    foreach ($required as $field) {
        if (empty($data[$field])) {
            return ['valid' => false, 'message' => ucfirst(str_replace('_', ' ', $field)) . ' is required'];
        }
    }
    
    // Validate dates
    $pickupDate = strtotime($data['pickup_date']);
    $returnDate = strtotime($data['return_date']);
    $now = time();
    
    if ($pickupDate <= $now) {
        return ['valid' => false, 'message' => 'Pickup date must be in the future'];
    }
    
    if ($returnDate <= $pickupDate) {
        return ['valid' => false, 'message' => 'Return date must be after pickup date'];
    }
    
    // Calculate duration (minimum 1 hour)
    $duration = ($returnDate - $pickupDate) / 3600;
    if ($duration < 1) {
        return ['valid' => false, 'message' => 'Minimum booking duration is 1 hour'];
    }
    
    // Get or create customer
    $currentUser = Auth::getCurrentUser();
    if ($currentUser) {
        $db = Database::getInstance();
        $customer = $db->fetch("SELECT id FROM customers WHERE user_id = ?", [$currentUser['id']]);
        if (!$customer) {
            // Create customer record for existing user
            $customerId = createCustomerFromUser($currentUser);
        } else {
            $customerId = $customer['id'];
        }
    } else {
        // For guest bookings, require customer info
        $guestRequired = ['first_name', 'last_name', 'email', 'phone'];
        foreach ($guestRequired as $field) {
            if (empty($data[$field])) {
                return ['valid' => false, 'message' => ucfirst($field) . ' is required for guest booking'];
            }
        }
        
        // Create guest customer
        $customerId = createGuestCustomer($data);
    }
    
    // Validate car if provided
    if (!empty($data['car_id'])) {
        $carId = (int)$data['car_id'];
        $carModel = new Car();
        $car = $carModel->getById($carId);
        if (!$car) {
            return ['valid' => false, 'message' => 'Selected car not found'];
        }
        
        // Check availability
        if (!isCarAvailable($carId, $data['pickup_date'], $data['return_date'])) {
            return ['valid' => false, 'message' => 'Selected car is not available for the chosen dates'];
        }
    }
    
    $validatedData = [
        'customer_id' => $customerId,
        'car_id' => $data['car_id'] ?? null,
        'driver_id' => $data['driver_id'] ?? null,
        'pickup_date' => $data['pickup_date'],
        'return_date' => $data['return_date'],
        'pickup_location' => sanitize($data['pickup_location']),
        'return_location' => sanitize($data['return_location']),
        'pickup_notes' => sanitize($data['pickup_notes'] ?? ''),
        'status' => 'pending'
    ];
    
    return ['valid' => true, 'data' => $validatedData];
}

function validateCheckInData($data) {
    $required = ['fuel_level_pickup', 'mileage_pickup'];
    
    foreach ($required as $field) {
        if (empty($data[$field])) {
            return ['valid' => false, 'message' => ucfirst(str_replace('_', ' ', $field)) . ' is required'];
        }
    }
    
    // Validate fuel level
    $validFuelLevels = ['empty', 'quarter', 'half', 'three_quarter', 'full'];
    if (!in_array($data['fuel_level_pickup'], $validFuelLevels)) {
        return ['valid' => false, 'message' => 'Invalid fuel level'];
    }
    
    // Validate mileage
    $mileage = (int)$data['mileage_pickup'];
    if ($mileage < 0) {
        return ['valid' => false, 'message' => 'Mileage must be a positive number'];
    }
    
    return [
        'valid' => true,
        'data' => [
            'fuel_level_pickup' => $data['fuel_level_pickup'],
            'mileage_pickup' => $mileage,
            'pickup_notes' => sanitize($data['pickup_notes'] ?? '')
        ]
    ];
}

function validateCheckOutData($data) {
    $required = ['fuel_level_return', 'mileage_return'];
    
    foreach ($required as $field) {
        if (empty($data[$field])) {
            return ['valid' => false, 'message' => ucfirst(str_replace('_', ' ', $field)) . ' is required'];
        }
    }
    
    // Validate fuel level
    $validFuelLevels = ['empty', 'quarter', 'half', 'three_quarter', 'full'];
    if (!in_array($data['fuel_level_return'], $validFuelLevels)) {
        return ['valid' => false, 'message' => 'Invalid fuel level'];
    }
    
    // Validate mileage
    $mileage = (int)$data['mileage_return'];
    if ($mileage < 0) {
        return ['valid' => false, 'message' => 'Mileage must be a positive number'];
    }
    
    // Validate additional charges
    $additionalCharges = [
        'damage_cost' => 0,
        'late_fee' => 0
    ];
    
    if (!empty($data['damage_cost'])) {
        $additionalCharges['damage_cost'] = (float)$data['damage_cost'];
    }
    
    if (!empty($data['late_fee'])) {
        $additionalCharges['late_fee'] = (float)$data['late_fee'];
    }
    
    return [
        'valid' => true,
        'data' => [
            'fuel_level_return' => $data['fuel_level_return'],
            'mileage_return' => $mileage,
            'damage_notes' => sanitize($data['damage_notes'] ?? ''),
            'damage_cost' => $additionalCharges['damage_cost'],
            'late_fee' => $additionalCharges['late_fee']
        ]
    ];
}

function createCustomerFromUser($user) {
    $db = Database::getInstance();
    $stmt = $db->prepare("INSERT INTO customers (user_id, created_at) VALUES (?, NOW())");
    $stmt->execute([$user['id']]);
    return $db->lastInsertId();
}

function createGuestCustomer($data) {
    $db = Database::getInstance();
    
    // Create user account for guest
    $username = 'guest_' . uniqid();
    $hashedPassword = password_hash(generateRandomString(8), PASSWORD_DEFAULT);
    
    $userStmt = $db->prepare("INSERT INTO users (username, email, password_hash, first_name, last_name, phone, role, status, created_at) 
                             VALUES (?, ?, ?, ?, ?, ?, 'customer', 'active', NOW())");
    $userStmt->execute([
        $username,
        $data['email'],
        $hashedPassword,
        $data['first_name'],
        $data['last_name'],
        $data['phone']
    ]);
    
    $userId = $db->lastInsertId();
    
    // Create customer record
    $customerStmt = $db->prepare("INSERT INTO customers (user_id, created_at) VALUES (?, NOW())");
    $customerStmt->execute([$userId]);
    
    return $db->lastInsertId();
}

function sendBookingConfirmationEmail($bookingId) {
    try {
        $db = Database::getInstance();
        $booking = $db->fetch("
            SELECT b.*, c.make, c.model, u.email, u.first_name, u.last_name
            FROM bookings b
            LEFT JOIN cars c ON b.car_id = c.id
            LEFT JOIN customers cs ON b.customer_id = cs.id
            LEFT JOIN users u ON cs.user_id = u.id
            WHERE b.id = ?
        ", [$bookingId]);
        
        if ($booking && $booking['email']) {
            $subject = 'Booking Confirmation - ' . $booking['booking_number'];
            $message = "
                Dear {$booking['first_name']} {$booking['last_name']},
                
                Your car rental booking has been confirmed!
                
                Booking Details:
                - Booking Number: {$booking['booking_number']}
                - Car: {$booking['make']} {$booking['model']}
                - Pickup: " . formatDateTime($booking['pickup_date']) . "
                - Return: " . formatDateTime($booking['return_date']) . "
                - Total Amount: " . formatCurrency($booking['total_amount']) . "
                
                Please bring a valid driver's license and credit card for the pickup.
                
                Thank you for choosing our car rental service!
                
                Best regards,
                Car Rental Team
            ";
            
            $headers = [
                'From: noreply@rental.com',
                'Reply-To: info@rental.com',
                'Content-Type: text/plain; charset=UTF-8'
            ];
            
            sendEmail($booking['email'], $subject, $message, $headers);
        }
    } catch (Exception $e) {
        // Log error but don't fail the booking process
        error_log('Failed to send booking confirmation email: ' . $e->getMessage());
    }
}