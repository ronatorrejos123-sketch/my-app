<?php
/**
 * StreamHub - Main Application Entry Point
 * 
 * This file handles all HTTP requests and routes them to appropriate controllers
 */

// Load bootstrap
$config = require __DIR__ . '/../includes/bootstrap.php';

// Load includes
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/api_helpers.php';

// Initialize database
App\Core\Database::init($config['db']);
$db = App\Core\Database::getInstance();

// Initialize API helpers
$apis = initAPIs($config['api']);

// Store configs in global scope
$appConfig = $config['app'];
$apiConfig = $config['api'];

// Check remember me cookie
checkRememberMe();

// Get request URI and method
$requestUri = $_SERVER['REQUEST_URI'];
$requestMethod = $_SERVER['REQUEST_METHOD'];

// Remove query string
$requestUri = strtok($requestUri, '?');

// Remove trailing slash except for root
if ($requestUri !== '/' && substr($requestUri, -1) === '/') {
    $requestUri = rtrim($requestUri, '/');
}

// Simple routing
try {
    switch (true) {
        // Home
        case $requestUri === '/' || $requestUri === '/home':
            $controller = new App\Controllers\HomeController();
            $controller->index();
            break;

        // Movies
        case $requestUri === '/movies':
            $controller = new App\Controllers\HomeController();
            $controller->movies();
            break;

        case preg_match('#^/movie/([a-z0-9\-]+)$#', $requestUri, $matches):
            $controller = new App\Controllers\MovieController();
            $controller->show($matches[1]);
            break;

        case preg_match('#^/watch/movie/([a-z0-9\-]+)$#', $requestUri, $matches):
            $controller = new App\Controllers\MovieController();
            $controller->watch($matches[1]);
            break;

        // TV Series
        case $requestUri === '/series':
            $controller = new App\Controllers\HomeController();
            $controller->series();
            break;

        case preg_match('#^/series/([a-z0-9\-]+)$#', $requestUri, $matches):
            $controller = new App\Controllers\SeriesController();
            $controller->show($matches[1]);
            break;

        case preg_match('#^/watch/series/([a-z0-9\-]+)/s(\d+)/e(\d+)$#', $requestUri, $matches):
            $controller = new App\Controllers\SeriesController();
            $controller->watchEpisode($matches[1], (int)$matches[2], (int)$matches[3]);
            break;

        // Live TV
        case $requestUri === '/live-tv':
            $controller = new App\Controllers\HomeController();
            $controller->liveTV();
            break;

        case preg_match('#^/live-tv/([a-z0-9\-]+)$#', $requestUri, $matches):
            $controller = new App\Controllers\LiveTVController();
            $controller->watch($matches[1]);
            break;

        // Search
        case $requestUri === '/search':
            $controller = new App\Controllers\HomeController();
            $controller->search();
            break;

        // Genre
        case preg_match('#^/genre/([a-z0-9\-]+)$#', $requestUri, $matches):
            $controller = new App\Controllers\HomeController();
            $controller->genre($matches[1]);
            break;

        // Authentication
        case $requestUri === '/login' && $requestMethod === 'GET':
            $controller = new App\Controllers\UserController();
            $controller->showLogin();
            break;

        case $requestUri === '/login' && $requestMethod === 'POST':
            $controller = new App\Controllers\UserController();
            $controller->login();
            break;

        case $requestUri === '/register' && $requestMethod === 'GET':
            $controller = new App\Controllers\UserController();
            $controller->showRegister();
            break;

        case $requestUri === '/register' && $requestMethod === 'POST':
            $controller = new App\Controllers\UserController();
            $controller->register();
            break;

        case $requestUri === '/logout':
            $controller = new App\Controllers\UserController();
            $controller->logout();
            break;

        // User Profile
        case $requestUri === '/profile':
            $controller = new App\Controllers\UserController();
            $controller->profile();
            break;

        case $requestUri === '/profile/update' && $requestMethod === 'POST':
            $controller = new App\Controllers\UserController();
            $controller->updateProfile();
            break;

        case $requestUri === '/watchlist':
            $controller = new App\Controllers\UserController();
            $controller->watchlist();
            break;

        case $requestUri === '/history':
            $controller = new App\Controllers\UserController();
            $controller->history();
            break;

        // AJAX Endpoints
        case $requestUri === '/api/movie/add-to-watchlist' && $requestMethod === 'POST':
            $controller = new App\Controllers\MovieController();
            $controller->addToWatchlist();
            break;

        case $requestUri === '/api/movie/remove-from-watchlist' && $requestMethod === 'POST':
            $controller = new App\Controllers\MovieController();
            $controller->removeFromWatchlist();
            break;

        case $requestUri === '/api/movie/update-progress' && $requestMethod === 'POST':
            $controller = new App\Controllers\MovieController();
            $controller->updateProgress();
            break;

        case $requestUri === '/api/series/add-to-watchlist' && $requestMethod === 'POST':
            $controller = new App\Controllers\SeriesController();
            $controller->addToWatchlist();
            break;

        case $requestUri === '/api/series/remove-from-watchlist' && $requestMethod === 'POST':
            $controller = new App\Controllers\SeriesController();
            $controller->removeFromWatchlist();
            break;

        // Admin Panel
        case preg_match('#^/admin#', $requestUri):
            require __DIR__ . '/../app/admin_routes.php';
            break;

        // 404 Not Found
        default:
            http_response_code(404);
            require APP_ROOT . '/app/Views/layouts/header.php';
            require APP_ROOT . '/app/Views/errors/404.php';
            require APP_ROOT . '/app/Views/layouts/footer.php';
            break;
    }
} catch (Exception $e) {
    // Log error
    logError('Application Error: ' . $e->getMessage(), [
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => $e->getTraceAsString()
    ]);

    // Show error page
    if ($appConfig['environment'] === 'development') {
        echo '<h1>Error</h1>';
        echo '<p>' . $e->getMessage() . '</p>';
        echo '<pre>' . $e->getTraceAsString() . '</pre>';
    } else {
        http_response_code(500);
        require APP_ROOT . '/app/Views/layouts/header.php';
        require APP_ROOT . '/app/Views/errors/500.php';
        require APP_ROOT . '/app/Views/layouts/footer.php';
    }
}
