<?php
/**
 * API Cars Endpoint
 * Car Rental Management System
 */

require_once '../includes/functions.php';
require_once '../models/Car.php';
header('Content-Type: application/json');

// Handle different request methods
$method = $_SERVER['REQUEST_METHOD'];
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
    case 'DELETE':
        handleDelete();
        break;
    default:
        createErrorResponse('Method not allowed', 405);
        break;
}

function handleGet() {
    global $carModel;
    
    $action = $_GET['action'] ?? 'list';
    
    switch ($action) {
        case 'list':
            $search = sanitize($_GET['search'] ?? '');
            $category = sanitize($_GET['category'] ?? '');
            $status = sanitize($_GET['status'] ?? '');
            $available = isset($_GET['available']);
            $limit = min(50, (int)($_GET['limit'] ?? 20));
            $offset = (int)($_GET['offset'] ?? 0);
            
            try {
                if ($available) {
                    // Get available cars for booking
                    $pickupDate = $_GET['pickup_date'] ?? date('Y-m-d H:i:s');
                    $returnDate = $_GET['return_date'] ?? date('Y-m-d H:i:s', strtotime('+1 day'));
                    
                    $cars = $carModel->getAvailable($pickupDate, $returnDate);
                } else {
                    // Get all cars with filters
                    $cars = $carModel->getAll($limit, $offset, $search, $category, $status);
                    
                    // Add images to each car
                    foreach ($cars as &$car) {
                        $car['images'] = $carModel->getImages($car['id']);
                        $primaryImage = $carModel->getPrimaryImage($car['id']);
                        $car['primary_image'] = $primaryImage ? '/uploads/cars/' . $primaryImage['filename'] : null;
                        $car['features'] = $car['features'] ? json_decode($car['features'], true) : [];
                    }
                }
                
                createSuccessResponse(['cars' => $cars]);
            } catch (Exception $e) {
                createErrorResponse('Failed to fetch cars: ' . $e->getMessage());
            }
            break;
            
        case 'detail':
            $id = (int)($_GET['id'] ?? 0);
            if (!$id) {
                createErrorResponse('Car ID is required');
            }
            
            try {
                $car = $carModel->getById($id);
                if (!$car) {
                    createErrorResponse('Car not found', 404);
                }
                
                $car['images'] = $carModel->getImages($id);
                $car['features'] = $car['features'] ? json_decode($car['features'], true) : [];
                
                createSuccessResponse(['car' => $car]);
            } catch (Exception $e) {
                createErrorResponse('Failed to fetch car details: ' . $e->getMessage());
            }
            break;
            
        case 'categories':
            try {
                $db = Database::getInstance();
                $categories = $db->fetchAll("SELECT * FROM car_categories ORDER BY name");
                createSuccessResponse(['categories' => $categories]);
            } catch (Exception $e) {
                createErrorResponse('Failed to fetch categories: ' . $e->getMessage());
            }
            break;
            
        case 'statistics':
            try {
                $stats = $carModel->getStatistics();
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
    global $carModel;
    
    // Require authentication for creating cars
    Auth::requireAuth();
    requirePermission('manage_cars');
    
    $action = $_POST['action'] ?? 'create';
    
    switch ($action) {
        case 'create':
            $carData = validateCarData($_POST);
            if (!$carData['valid']) {
                createErrorResponse($carData['message']);
            }
            
            try {
                $result = $carModel->create($carData['data']);
                if ($result['success']) {
                    createSuccessResponse(['car_id' => $result['car_id']], 'Car created successfully');
                } else {
                    createErrorResponse($result['message']);
                }
            } catch (Exception $e) {
                createErrorResponse('Failed to create car: ' . $e->getMessage());
            }
            break;
            
        case 'upload_image':
            $carId = (int)($_POST['car_id'] ?? 0);
            if (!$carId) {
                createErrorResponse('Car ID is required');
            }
            
            if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
                createErrorResponse('Image upload failed');
            }
            
            try {
                $uploadDir = __DIR__ . '/../uploads/cars/';
                $result = uploadFile($_FILES['image'], $uploadDir, ['image/jpeg', 'image/png', 'image/gif'], 5242880);
                
                if ($result['success']) {
                    // Save image to database
                    $db = Database::getInstance();
                    $stmt = $db->prepare("INSERT INTO car_images (car_id, filename, original_name, file_size, mime_type) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$carId, $result['filename'], $result['original_name'], $result['file_size'], $result['mime_type']]);
                    
                    createSuccessResponse(['image_id' => $db->lastInsertId()], 'Image uploaded successfully');
                } else {
                    createErrorResponse($result['message']);
                }
            } catch (Exception $e) {
                createErrorResponse('Failed to upload image: ' . $e->getMessage());
            }
            break;
            
        case 'set_primary_image':
            $carId = (int)($_POST['car_id'] ?? 0);
            $imageId = (int)($_POST['image_id'] ?? 0);
            
            if (!$carId || !$imageId) {
                createErrorResponse('Car ID and Image ID are required');
            }
            
            try {
                $result = $carModel->setPrimaryImage($carId, $imageId);
                if ($result['success']) {
                    createSuccessResponse(null, 'Primary image set successfully');
                } else {
                    createErrorResponse('Failed to set primary image');
                }
            } catch (Exception $e) {
                createErrorResponse('Failed to set primary image: ' . $e->getMessage());
            }
            break;
            
        default:
            createErrorResponse('Invalid action', 400);
            break;
    }
}

function handlePut() {
    global $carModel;
    
    // Require authentication for updating cars
    Auth::requireAuth();
    requirePermission('manage_cars');
    
    $carId = (int)($_GET['id'] ?? 0);
    if (!$carId) {
        createErrorResponse('Car ID is required');
    }
    
    $carData = validateCarData($_POST);
    if (!$carData['valid']) {
        createErrorResponse($carData['message']);
    }
    
    try {
        $result = $carModel->update($carId, $carData['data']);
        if ($result['success']) {
            createSuccessResponse(null, 'Car updated successfully');
        } else {
            createErrorResponse($result['message']);
        }
    } catch (Exception $e) {
        createErrorResponse('Failed to update car: ' . $e->getMessage());
    }
}

function handleDelete() {
    global $carModel;
    
    // Require authentication for deleting cars
    Auth::requireAuth();
    requirePermission('manage_cars');
    
    $carId = (int)($_GET['id'] ?? 0);
    if (!$carId) {
        createErrorResponse('Car ID is required');
    }
    
    try {
        $result = $carModel->delete($carId);
        if ($result['success']) {
            createSuccessResponse(null, 'Car deleted successfully');
        } else {
            createErrorResponse($result['message']);
        }
    } catch (Exception $e) {
        createErrorResponse('Failed to delete car: ' . $e->getMessage());
    }
}

function validateCarData($data) {
    $required = ['make', 'model', 'year', 'category_id', 'license_plate', 'vin', 'fuel_type', 'transmission', 'seats', 'doors', 'daily_rate'];
    
    foreach ($required as $field) {
        if (empty($data[$field])) {
            return ['valid' => false, 'message' => ucfirst(str_replace('_', ' ', $field)) . ' is required'];
        }
    }
    
    // Validate year
    $year = (int)$data['year'];
    if ($year < 1900 || $year > (date('Y') + 1)) {
        return ['valid' => false, 'message' => 'Invalid year'];
    }
    
    // Validate license plate uniqueness
    $db = Database::getInstance();
    $existing = $db->fetch("SELECT id FROM cars WHERE license_plate = ? AND id != ?", [$data['license_plate'], $data['id'] ?? 0]);
    if ($existing) {
        return ['valid' => false, 'message' => 'License plate already exists'];
    }
    
    // Validate VIN uniqueness
    $existing = $db->fetch("SELECT id FROM cars WHERE vin = ? AND id != ?", [$data['vin'], $data['id'] ?? 0]);
    if ($existing) {
        return ['valid' => false, 'message' => 'VIN already exists'];
    }
    
    // Validate numeric fields
    $numericFields = ['year', 'category_id', 'seats', 'doors', 'daily_rate', 'weekly_rate', 'monthly_rate', 'mileage'];
    foreach ($numericFields as $field) {
        if (isset($data[$field]) && $data[$field] !== '') {
            $data[$field] = (float)$data[$field];
        }
    }
    
    // Validate enums
    $validFuelTypes = ['gasoline', 'diesel', 'electric', 'hybrid'];
    if (!in_array($data['fuel_type'], $validFuelTypes)) {
        return ['valid' => false, 'message' => 'Invalid fuel type'];
    }
    
    $validTransmissions = ['manual', 'automatic'];
    if (!in_array($data['transmission'], $validTransmissions)) {
        return ['valid' => false, 'message' => 'Invalid transmission type'];
    }
    
    $validStatuses = ['available', 'rented', 'maintenance', 'out_of_service'];
    if (!empty($data['status']) && !in_array($data['status'], $validStatuses)) {
        return ['valid' => false, 'message' => 'Invalid status'];
    }
    
    // Process features if provided
    if (!empty($data['features'])) {
        if (is_string($data['features'])) {
            $data['features'] = array_map('trim', explode(',', $data['features']));
        }
        $data['features'] = json_encode($data['features']);
    }
    
    return ['valid' => true, 'data' => $data];
}