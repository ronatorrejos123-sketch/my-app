<?php
/**
 * API Authentication Endpoint
 * Car Rental Management System
 */

require_once '../includes/functions.php';
header('Content-Type: application/json');

// Handle different request methods
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'POST':
        handlePost();
        break;
    default:
        createErrorResponse('Method not allowed', 405);
        break;
}

function handlePost() {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'login':
            handleLogin();
            break;
        case 'register':
            handleRegister();
            break;
        default:
            createErrorResponse('Invalid action', 400);
            break;
    }
}

function handleLogin() {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    if (empty($email) || empty($password)) {
        createErrorResponse('Email and password are required');
    }
    
    $result = Auth::login($email, $password);
    
    if ($result['success']) {
        $user = $result['user'];
        
        // Check user role and redirect appropriately
        $redirect = 'index.php';
        if (in_array($user['role'], ['super_admin', 'admin', 'manager', 'staff'])) {
            $redirect = 'admin/dashboard.php';
        }
        
        createSuccessResponse([
            'user' => [
                'id' => $user['id'],
                'name' => $user['first_name'] . ' ' . $user['last_name'],
                'email' => $user['email'],
                'role' => $user['role']
            ],
            'redirect' => $redirect
        ]);
    } else {
        createErrorResponse($result['message']);
    }
}

function handleRegister() {
    $required = ['first_name', 'last_name', 'email', 'password'];
    
    foreach ($required as $field) {
        if (empty($_POST[$field])) {
            createErrorResponse(ucfirst(str_replace('_', ' ', $field)) . ' is required');
        }
    }
    
    $data = [
        'username' => sanitize($_POST['email']), // Use email as username
        'email' => sanitize($_POST['email']),
        'password' => $_POST['password'],
        'first_name' => sanitize($_POST['first_name']),
        'last_name' => sanitize($_POST['last_name']),
        'phone' => sanitize($_POST['phone'] ?? ''),
        'role' => 'customer'
    ];
    
    // Validate email
    if (!isValidEmail($data['email'])) {
        createErrorResponse('Invalid email address');
    }
    
    // Validate phone if provided
    if (!empty($data['phone']) && !isValidPhoneNumber($data['phone'])) {
        createErrorResponse('Invalid phone number format');
    }
    
    // Check password strength
    if (!Auth::isPasswordStrong($data['password'])) {
        createErrorResponse('Password must be at least 8 characters with uppercase, lowercase, and number');
    }
    
    $result = Auth::register($data);
    
    if ($result['success']) {
        createSuccessResponse(['message' => 'Registration successful']);
    } else {
        createErrorResponse($result['message']);
    }
}