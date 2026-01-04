<?php
/**
 * Core Functions
 * Car Rental Management System
 */

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/auth.php';

/**
 * Sanitize input data
 */
function sanitize($input) {
    if (is_array($input)) {
        return array_map('sanitize', $input);
    }
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Generate CSRF token
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Generate booking number
 */
function generateBookingNumber() {
    $prefix = 'BK';
    $timestamp = time();
    $random = sprintf('%03d', rand(1, 999));
    return $prefix . $timestamp . $random;
}

/**
 * Generate invoice number
 */
function generateInvoiceNumber() {
    $prefix = 'INV';
    $timestamp = time();
    $random = sprintf('%04d', rand(1, 9999));
    return $prefix . $timestamp . $random;
}

/**
 * Calculate rental duration in hours
 */
function calculateRentalHours($pickupDate, $returnDate) {
    $pickup = new DateTime($pickupDate);
    $return = new DateTime($returnDate);
    $diff = $return->diff($pickup);
    
    $hours = $diff->h;
    $hours += ($diff->days * 24);
    
    return max($hours, 1); // Minimum 1 hour
}

/**
 * Calculate rental amount
 */
function calculateRentalAmount($dailyRate, $pickupDate, $returnDate, $weeklyRate = null, $monthlyRate = null) {
    $hours = calculateRentalHours($pickupDate, $returnDate);
    $days = ceil($hours / 24);
    
    // Calculate based on duration and available rates
    if ($days >= 30 && $monthlyRate) {
        $months = floor($days / 30);
        $remainingDays = $days % 30;
        
        $amount = ($months * $monthlyRate) + ($remainingDays * $dailyRate);
    } elseif ($days >= 7 && $weeklyRate) {
        $weeks = floor($days / 7);
        $remainingDays = $days % 7;
        
        $amount = ($weeks * $weeklyRate) + ($remainingDays * $dailyRate);
    } else {
        $amount = $days * $dailyRate;
    }
    
    return $amount;
}

/**
 * Format currency
 */
function formatCurrency($amount, $currency = 'PHP') {
    return number_format($amount, 2) . ' ' . $currency;
}

/**
 * Format date for display
 */
function formatDate($date, $format = 'M d, Y') {
    return date($format, strtotime($date));
}

/**
 * Format datetime for display
 */
function formatDateTime($datetime, $format = 'M d, Y h:i A') {
    return date($format, strtotime($datetime));
}

/**
 * Check if car is available for booking
 */
function isCarAvailable($carId, $pickupDate, $returnDate, $excludeBookingId = null) {
    $db = Database::getInstance();
    
    $sql = "SELECT COUNT(*) as conflict_count FROM bookings 
            WHERE car_id = ? 
            AND status NOT IN ('cancelled', 'completed') 
            AND (
                (pickup_date <= ? AND return_date >= ?)
                OR (pickup_date <= ? AND return_date >= ?)
                OR (pickup_date >= ? AND return_date <= ?)
            )";
    
    $params = [$carId, $returnDate, $pickupDate, $returnDate, $returnDate, $pickupDate, $returnDate];
    
    if ($excludeBookingId) {
        $sql .= " AND id != ?";
        $params[] = $excludeBookingId;
    }
    
    $result = $db->fetch($sql, $params);
    return $result['conflict_count'] == 0;
}

/**
 * Upload file with validation
 */
function uploadFile($file, $uploadDir, $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'], $maxSize = 5242880) {
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['success' => false, 'message' => 'Invalid file upload'];
    }
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'File upload error: ' . $file['error']];
    }
    
    if ($file['size'] > $maxSize) {
        return ['success' => false, 'message' => 'File size exceeds limit'];
    }
    
    if (!in_array($file['type'], $allowedTypes)) {
        return ['success' => false, 'message' => 'Invalid file type'];
    }
    
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    
    if (!in_array($mimeType, $allowedTypes)) {
        return ['success' => false, 'message' => 'Invalid file type (MIME)'];
    }
    
    $fileExtension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $fileName = uniqid() . '_' . time() . '.' . $fileExtension;
    $uploadPath = $uploadDir . '/' . $fileName;
    
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
        return [
            'success' => true,
            'filename' => $fileName,
            'original_name' => $file['name'],
            'file_size' => $file['size'],
            'mime_type' => $mimeType,
            'upload_path' => $uploadPath
        ];
    }
    
    return ['success' => false, 'message' => 'Failed to move uploaded file'];
}

/**
 * Log activity
 */
function logActivity($action, $tableName = null, $recordId = null, $oldValues = null, $newValues = null) {
    $userId = getCurrentUserId();
    
    $db = Database::getInstance();
    $sql = "INSERT INTO activity_logs (user_id, action, table_name, record_id, old_values, new_values, ip_address, user_agent) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    
    $params = [
        $userId,
        $action,
        $tableName,
        $recordId,
        $oldValues ? json_encode($oldValues) : null,
        $newValues ? json_encode($newValues) : null,
        $_SERVER['REMOTE_ADDR'] ?? null,
        $_SERVER['HTTP_USER_AGENT'] ?? null
    ];
    
    $db->query($sql, $params);
}

/**
 * Send email
 */
function sendEmail($to, $subject, $message, $headers = []) {
    $defaultHeaders = [
        'From: noreply@rental.com',
        'Reply-To: info@rental.com',
        'X-Mailer: PHP/' . phpversion(),
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8'
    ];
    
    $allHeaders = array_merge($defaultHeaders, $headers);
    
    return mail($to, $subject, $message, implode("\r\n", $allHeaders));
}

/**
 * Generate password reset token
 */
function generatePasswordResetToken($email) {
    $token = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
    
    $db = Database::getInstance();
    
    // Delete existing tokens for this email
    $db->query("DELETE FROM password_resets WHERE email = ?", [$email]);
    
    // Insert new token
    $sql = "INSERT INTO password_resets (email, token, created_at) VALUES (?, ?, NOW())";
    $db->query($sql, [$email, $token]);
    
    return $token;
}

/**
 * Verify password reset token
 */
function verifyPasswordResetToken($email, $token) {
    $db = Database::getInstance();
    
    $sql = "SELECT * FROM password_resets WHERE email = ? AND token = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)";
    $result = $db->fetch($sql, [$email, $token]);
    
    return $result !== false;
}

/**
 * Delete password reset token
 */
function deletePasswordResetToken($email, $token) {
    $db = Database::getInstance();
    $db->query("DELETE FROM password_resets WHERE email = ? AND token = ?", [$email, $token]);
}

/**
 * Get system setting
 */
function getSystemSetting($key, $default = null) {
    $db = Database::getInstance();
    $result = $db->fetch("SELECT setting_value, setting_type FROM system_settings WHERE setting_key = ?", [$key]);
    
    if (!$result) {
        return $default;
    }
    
    switch ($result['setting_type']) {
        case 'integer':
            return (int) $result['setting_value'];
        case 'boolean':
            return filter_var($result['setting_value'], FILTER_VALIDATE_BOOLEAN);
        case 'json':
            return json_decode($result['setting_value'], true);
        default:
            return $result['setting_value'];
    }
}

/**
 * Set system setting
 */
function setSystemSetting($key, $value, $type = 'string') {
    $db = Database::getInstance();
    
    $sql = "INSERT INTO system_settings (setting_key, setting_value, setting_type) 
            VALUES (?, ?, ?) 
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), setting_type = VALUES(setting_type)";
    
    switch ($type) {
        case 'boolean':
            $value = $value ? 'true' : 'false';
            break;
        case 'json':
            $value = json_encode($value);
            break;
    }
    
    $db->query($sql, [$key, $value, $type]);
}

/**
 * Calculate distance between two points (Haversine formula)
 */
function calculateDistance($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6371; // Earth's radius in kilometers
    
    $lat1 = deg2rad($lat1);
    $lon1 = deg2rad($lon1);
    $lat2 = deg2rad($lat2);
    $lon2 = deg2rad($lon2);
    
    $dlat = $lat2 - $lat1;
    $dlon = $lon2 - $lon1;
    
    $a = sin($dlat/2) * sin($dlat/2) + cos($lat1) * cos($lat2) * sin($dlon/2) * sin($dlon/2);
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    
    return $earthRadius * $c;
}

/**
 * Generate random string
 */
function generateRandomString($length = 10) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    return $randomString;
}

/**
 * Validate email address
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate phone number (Philippines format)
 */
function isValidPhoneNumber($phone) {
    $phone = preg_replace('/\D/', '', $phone);
    return preg_match('/^(63|0)9\d{9}$/', $phone);
}

/**
 * Format phone number for display
 */
function formatPhoneNumber($phone) {
    $phone = preg_replace('/\D/', '', $phone);
    if (preg_match('/^(63)(\d{10})$/', $phone, $matches)) {
        return '+63 ' . substr($matches[2], 0, 3) . ' ' . substr($matches[2], 3, 3) . ' ' . substr($matches[2], 6);
    } elseif (preg_match('/^0(\d{3})(\d{3})(\d{4})$/', $phone, $matches)) {
        return $matches[1] . '-' . $matches[2] . '-' . $matches[3];
    }
    return $phone;
}

/**
 * Create error response
 */
function createErrorResponse($message, $code = 400) {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => $message]);
    exit;
}

/**
 * Create success response
 */
function createSuccessResponse($data = null, $message = 'Success') {
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => $message, 'data' => $data]);
    exit;
}

/**
 * Check if user has permission
 */
function hasPermission($permission) {
    $user = getCurrentUser();
    if (!$user) return false;
    
    $rolePermissions = [
        'super_admin' => ['*'], // All permissions
        'admin' => ['manage_cars', 'manage_drivers', 'manage_bookings', 'view_reports', 'manage_users'],
        'manager' => ['manage_cars', 'manage_drivers', 'manage_bookings', 'view_reports'],
        'staff' => ['manage_bookings', 'view_reports'],
        'driver' => ['view_own_bookings', 'update_availability'],
        'customer' => ['create_bookings', 'view_own_bookings']
    ];
    
    $permissions = $rolePermissions[$user['role']] ?? [];
    
    return in_array('*', $permissions) || in_array($permission, $permissions);
}

/**
 * Require permission
 */
function requirePermission($permission) {
    if (!hasPermission($permission)) {
        createErrorResponse('Insufficient permissions', 403);
    }
}

/**
 * Get current page URL for pagination
 */
function getCurrentUrl() {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    return $protocol . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
}

/**
 * Remove query parameters from URL
 */
function removeQueryParams($url, $paramsToRemove) {
    $urlParts = parse_url($url);
    parse_str($urlParts['query'] ?? '', $query);
    
    foreach ($paramsToRemove as $param) {
        unset($query[$param]);
    }
    
    $urlParts['query'] = http_build_query($query);
    
    return $urlParts['scheme'] . '://' . $urlParts['host'] . $urlParts['path'] . 
           ($urlParts['query'] ? '?' . $urlParts['query'] : '') . 
           ($urlParts['fragment'] ? '#' . $urlParts['fragment'] : '');
}

/**
 * Paginate results
 */
function paginate($totalRecords, $recordsPerPage = 20) {
    $currentPage = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $offset = ($currentPage - 1) * $recordsPerPage;
    
    $totalPages = ceil($totalRecords / $recordsPerPage);
    
    return [
        'current_page' => $currentPage,
        'total_pages' => $totalPages,
        'total_records' => $totalRecords,
        'records_per_page' => $recordsPerPage,
        'offset' => $offset,
        'has_prev' => $currentPage > 1,
        'has_next' => $currentPage < $totalPages,
        'prev_page' => $currentPage > 1 ? $currentPage - 1 : null,
        'next_page' => $currentPage < $totalPages ? $currentPage + 1 : null
    ];
}