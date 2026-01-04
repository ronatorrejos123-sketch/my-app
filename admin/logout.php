<?php
/**
 * Admin Logout
 * Car Rental Management System
 */

require_once '../includes/functions.php';

if (Auth::isLoggedIn()) {
    // Log the logout activity
    logActivity('logout', 'users', getCurrentUserId());
    
    // Clear session
    Auth::logout();
}

// Clear remember me cookie if exists
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/', '', true, true);
}

// Redirect to login page
header('Location: login.php');
exit;