<?php
/**
 * Car Rental Management System
 * Main Entry Point
 */

// Set error reporting for development
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set timezone
date_default_timezone_set('Asia/Manila');

// Start session
session_start();

// Define application constants
define('APP_NAME', 'Car Rental Management System');
define('APP_VERSION', '1.0.0');
define('UPLOAD_PATH', __DIR__ . '/uploads/');
define('ASSETS_PATH', __DIR__ . '/assets/');

// Include core files
require_once 'includes/functions.php';

// Get current page
$currentPage = basename($_SERVER['PHP_SELF']);
$currentUser = Auth::getCurrentUser();

// Check if user is accessing admin area
$isAdminPage = strpos($_SERVER['REQUEST_URI'], '/admin/') === 0;
$isApiPage = strpos($_SERVER['REQUEST_URI'], '/api/') === 0;

// Redirect to login if accessing protected admin pages
if ($isAdminPage && !in_array($currentPage, ['login.php', 'install.php']) && !Auth::isLoggedIn()) {
    header('Location: admin/login.php');
    exit;
}

// Redirect to admin if accessing public pages while logged in as admin
if (!$isAdminPage && !$isApiPage && Auth::isLoggedIn() && in_array($currentUser['role'] ?? '', ['super_admin', 'admin', 'manager', 'staff'])) {
    header('Location: admin/dashboard.php');
    exit;
}

// Handle logout
if (isset($_GET['logout'])) {
    Auth::logout();
    header('Location: index.php');
    exit;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= APP_NAME ?></title>
    <meta name="description" content="Professional car rental management system with comprehensive booking, payment, and fleet management features.">
    <meta name="keywords" content="car rental, fleet management, booking system, payment processing">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="assets/images/favicon.ico">
    
    <!-- CSS -->
    <link rel="stylesheet" href="assets/css/main.css">
    
    <!-- Open Graph Meta Tags -->
    <meta property="og:title" content="<?= APP_NAME ?>">
    <meta property="og:description" content="Professional car rental management system">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] ?>">
    
    <!-- Preload critical resources -->
    <link rel="preload" href="assets/css/main.css" as="style">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-content">
            <a href="index.php" class="logo">
                <?= APP_NAME ?>
            </a>
            
            <nav class="main-nav">
                <a href="index.php" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">Home</a>
                <a href="cars.php" class="<?= $currentPage === 'cars.php' ? 'active' : '' ?>">Our Fleet</a>
                <a href="booking.php" class="<?= $currentPage === 'booking.php' ? 'active' : '' ?>">Book Now</a>
                <a href="about.php" class="<?= $currentPage === 'about.php' ? 'active' : '' ?>">About</a>
                <a href="contact.php" class="<?= $currentPage === 'contact.php' ? 'active' : '' ?>">Contact</a>
            </nav>
            
            <div class="header-actions">
                <?php if (Auth::isLoggedIn()): ?>
                    <div class="user-menu">
                        <span>Welcome, <?= htmlspecialchars($currentUser['first_name'] ?? 'User') ?>!</span>
                        <a href="profile.php" class="btn btn-sm btn-outline">Profile</a>
                        <a href="?logout=1" class="btn btn-sm btn-danger">Logout</a>
                    </div>
                <?php else: ?>
                    <a href="login.php" class="btn btn-outline">Login</a>
                    <a href="register.php" class="btn btn-primary">Register</a>
                <?php endif; ?>
                
                <button class="mobile-menu-toggle" onclick="toggleMobileMenu()">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 12h18M3 6h18M3 18h18"/>
                    </svg>
                </button>
            </div>
        </div>
    </header>
    
    <!-- Main Content -->
    <main class="main-content">
        <?php if ($currentPage === 'index.php'): ?>
            <!-- Homepage -->
            <section class="hero">
                <div class="container">
                    <div class="hero-content">
                        <h1 class="hero-title">Premium Car Rental Services</h1>
                        <p class="hero-subtitle">Experience luxury and reliability with our premium fleet of vehicles. Book your perfect ride today.</p>
                        <div class="hero-actions">
                            <a href="booking.php" class="btn btn-primary btn-lg">Book Now</a>
                            <a href="cars.php" class="btn btn-outline btn-lg">View Fleet</a>
                        </div>
                    </div>
                </div>
            </section>
            
            <section class="features">
                <div class="container">
                    <h2 class="section-title">Why Choose Us?</h2>
                    <div class="features-grid">
                        <div class="feature-card">
                            <div class="feature-icon">
                                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                                    <path d="M12 2L2 7l10 5 10-5-10-5z"/>
                                    <path d="M2 17l10 5 10-5"/>
                                    <path d="M2 12l10 5 10-5"/>
                                </svg>
                            </div>
                            <h3>Premium Fleet</h3>
                            <p>Choose from our wide selection of premium vehicles, from economy to luxury cars.</p>
                        </div>
                        
                        <div class="feature-card">
                            <div class="feature-icon">
                                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                                    <circle cx="12" cy="12" r="10"/>
                                    <polyline points="12,6 12,12 16,14"/>
                                </svg>
                            </div>
                            <h3>24/7 Support</h3>
                            <p>Our customer support team is available around the clock to assist you.</p>
                        </div>
                        
                        <div class="feature-card">
                            <div class="feature-icon">
                                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                                    <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
                                    <polyline points="7.5,4.21 12,6.81 16.5,4.21"/>
                                    <polyline points="7.5,19.79 7.5,14.6 3,12"/>
                                    <polyline points="21,12 16.5,14.6 16.5,19.79"/>
                                    <polyline points="3.27,6.96 12,12.01 20.73,6.96"/>
                                    <line x1="12" y1="22.08" x2="12" y2="12"/>
                                </svg>
                            </div>
                            <h3>Secure Payments</h3>
                            <p>Multiple payment options with bank-level security for your peace of mind.</p>
                        </div>
                        
                        <div class="feature-card">
                            <div class="feature-icon">
                                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                                    <circle cx="9" cy="7" r="4"/>
                                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                                </svg>
                            </div>
                            <h3>Professional Drivers</h3>
                            <p>Our experienced and licensed drivers ensure safe and comfortable journeys.</p>
                        </div>
                    </div>
                </div>
            </section>
            
            <section class="cta-section">
                <div class="container">
                    <div class="cta-content">
                        <h2>Ready to Get Started?</h2>
                        <p>Join thousands of satisfied customers who trust our car rental services.</p>
                        <a href="booking.php" class="btn btn-primary btn-lg">Start Your Journey</a>
                    </div>
                </div>
            </section>
            
        <?php elseif ($currentPage === 'cars.php'): ?>
            <!-- Fleet Page -->
            <section class="page-header">
                <div class="container">
                    <h1>Our Fleet</h1>
                    <p>Choose from our premium collection of vehicles</p>
                </div>
            </section>
            
            <section class="cars-grid">
                <div class="container">
                    <!-- Car filters will be loaded here -->
                    <div id="carsContainer">
                        <!-- Cars will be loaded via AJAX -->
                    </div>
                </div>
            </section>
            
        <?php elseif ($currentPage === 'booking.php'): ?>
            <!-- Booking Page -->
            <section class="page-header">
                <div class="container">
                    <h1>Book Your Car</h1>
                    <p>Select your vehicle and schedule your rental</p>
                </div>
            </section>
            
            <section class="booking-form">
                <div class="container">
                    <div class="booking-steps">
                        <div class="step active" data-step="1">1. Vehicle Selection</div>
                        <div class="step" data-step="2">2. Details</div>
                        <div class="step" data-step="3">3. Payment</div>
                        <div class="step" data-step="4">4. Confirmation</div>
                    </div>
                    
                    <div id="bookingContent">
                        <!-- Booking form will be loaded here -->
                    </div>
                </div>
            </section>
            
        <?php elseif ($currentPage === 'login.php'): ?>
            <!-- Login Page -->
            <section class="auth-page">
                <div class="container">
                    <div class="auth-card">
                        <h1>Welcome Back</h1>
                        <p>Sign in to your account to continue</p>
                        
                        <form id="loginForm" class="auth-form">
                            <div class="form-group">
                                <label for="email">Email Address</label>
                                <input type="email" id="email" name="email" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="password">Password</label>
                                <input type="password" id="password" name="password" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="checkbox-label">
                                    <input type="checkbox" name="remember"> Remember me
                                </label>
                                <a href="forgot-password.php" class="forgot-link">Forgot password?</a>
                            </div>
                            
                            <button type="submit" class="btn btn-primary btn-full">Sign In</button>
                        </form>
                        
                        <div class="auth-footer">
                            <p>Don't have an account? <a href="register.php">Sign up here</a></p>
                        </div>
                    </div>
                </div>
            </section>
            
        <?php elseif ($currentPage === 'register.php'): ?>
            <!-- Registration Page -->
            <section class="auth-page">
                <div class="container">
                    <div class="auth-card">
                        <h1>Create Account</h1>
                        <p>Join our car rental community</p>
                        
                        <form id="registerForm" class="auth-form">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="first_name">First Name</label>
                                    <input type="text" id="first_name" name="first_name" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="last_name">Last Name</label>
                                    <input type="text" id="last_name" name="last_name" required>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="email">Email Address</label>
                                <input type="email" id="email" name="email" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="phone">Phone Number</label>
                                <input type="tel" id="phone" name="phone" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="password">Password</label>
                                <input type="password" id="password" name="password" required>
                                <small>Must be at least 8 characters with uppercase, lowercase, and number</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="confirm_password">Confirm Password</label>
                                <input type="password" id="confirm_password" name="confirm_password" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="checkbox-label">
                                    <input type="checkbox" name="terms" required> 
                                    I agree to the <a href="terms.php">Terms of Service</a> and <a href="privacy.php">Privacy Policy</a>
                                </label>
                            </div>
                            
                            <button type="submit" class="btn btn-primary btn-full">Create Account</button>
                        </form>
                        
                        <div class="auth-footer">
                            <p>Already have an account? <a href="login.php">Sign in here</a></p>
                        </div>
                    </div>
                </div>
            </section>
            
        <?php else: ?>
            <!-- Default Content -->
            <section class="page-header">
                <div class="container">
                    <h1>Welcome to <?= APP_NAME ?></h1>
                    <p>Professional car rental management system</p>
                </div>
            </section>
            
            <section class="content-section">
                <div class="container">
                    <div class="content-grid">
                        <div class="content-card">
                            <h3>Quick Actions</h3>
                            <div class="action-buttons">
                                <a href="booking.php" class="btn btn-primary">Book a Car</a>
                                <a href="cars.php" class="btn btn-outline">View Fleet</a>
                                <?php if (!Auth::isLoggedIn()): ?>
                                    <a href="login.php" class="btn btn-outline">Login</a>
                                    <a href="register.php" class="btn btn-secondary">Register</a>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="content-card">
                            <h3>System Information</h3>
                            <p><strong>Version:</strong> <?= APP_VERSION ?></p>
                            <p><strong>Environment:</strong> Production</p>
                            <p><strong>Database:</strong> Connected</p>
                            <p><strong>Features:</strong> Active</p>
                        </div>
                    </div>
                </div>
            </section>
        <?php endif; ?>
    </main>
    
    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h4><?= APP_NAME ?></h4>
                    <p>Professional car rental management system with comprehensive booking, payment, and fleet management features.</p>
                </div>
                
                <div class="footer-section">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="index.php">Home</a></li>
                        <li><a href="cars.php">Our Fleet</a></li>
                        <li><a href="booking.php">Book Now</a></li>
                        <li><a href="about.php">About Us</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Support</h4>
                    <ul>
                        <li><a href="help.php">Help Center</a></li>
                        <li><a href="contact.php">Contact Us</a></li>
                        <li><a href="terms.php">Terms of Service</a></li>
                        <li><a href="privacy.php">Privacy Policy</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Contact Info</h4>
                    <p>Email: info@rental.com</p>
                    <p>Phone: +63 2 8123 4567</p>
                    <p>Address: 123 Business District, Manila, Philippines</p>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?= date('Y') ?> <?= APP_NAME ?>. All rights reserved.</p>
                <div class="footer-links">
                    <a href="admin/">Admin Panel</a>
                </div>
            </div>
        </div>
    </footer>
    
    <!-- Scripts -->
    <script src="assets/js/main.js"></script>
    
    <?php if ($currentPage === 'cars.php'): ?>
        <script>
            // Load cars for fleet page
            document.addEventListener('DOMContentLoaded', function() {
                loadCars();
            });
        </script>
    <?php endif; ?>
    
    <?php if ($currentPage === 'booking.php'): ?>
        <script>
            // Initialize booking system
            document.addEventListener('DOMContentLoaded', function() {
                initializeBooking();
            });
        </script>
    <?php endif; ?>
    
    <?php if (in_array($currentPage, ['login.php', 'register.php'])): ?>
        <script>
            // Initialize authentication forms
            document.addEventListener('DOMContentLoaded', function() {
                initializeAuthForms();
            });
        </script>
    <?php endif; ?>
    
    <!-- Analytics (placeholder) -->
    <script>
        // Google Analytics or other tracking code would go here
        console.log('Car Rental Management System loaded successfully');
    </script>
</body>
</html>