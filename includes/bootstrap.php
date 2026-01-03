<?php
/**
 * Application Bootstrap
 * 
 * Initialize core application components
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load environment variables from .env file
if (file_exists(__DIR__ . '/../.env')) {
    $lines = file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        list($name, $value) = explode('=', $line, 2);
        $_ENV[trim($name)] = trim($value);
    }
}

// Load configurations
$dbConfig = require __DIR__ . '/../config/database.php';
$apiConfig = require __DIR__ . '/../config/api_keys.php';
$appConfig = require __DIR__ . '/../config/app_config.php';

// Define global constants
define('APP_ROOT', dirname(__DIR__));
define('APP_URL', $appConfig['app_url']);
define('UPLOAD_PATH', $appConfig['upload']['upload_path']);
define('CACHE_PATH', $appConfig['cache']['path']);
define('LOG_PATH', $appConfig['logging']['path']);

// Create necessary directories if they don't exist
$directories = [
    UPLOAD_PATH,
    UPLOAD_PATH . '/posters',
    UPLOAD_PATH . '/thumbnails',
    UPLOAD_PATH . '/subtitles',
    CACHE_PATH,
    LOG_PATH,
];

foreach ($directories as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

// Set error reporting based on environment
if ($appConfig['environment'] === 'production') {
    error_reporting(0);
    ini_set('display_errors', 0);
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}

// Set timezone
date_default_timezone_set('UTC');

// Load autoloader
require __DIR__ . '/autoloader.php';

// Return configurations for use in application
return [
    'db' => $dbConfig,
    'api' => $apiConfig,
    'app' => $appConfig,
];
