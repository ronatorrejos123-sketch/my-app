<?php
/**
 * Application Configuration
 * 
 * General application settings and constants
 */

return [
    'app_name' => 'StreamHub',
    'app_url' => $_ENV['APP_URL'] ?? 'http://localhost',
    'environment' => $_ENV['APP_ENV'] ?? 'development', // development, production
    
    'security' => [
        'jwt_secret' => $_ENV['JWT_SECRET'] ?? 'change_this_secret_key_in_production',
        'jwt_expiry' => 86400, // 24 hours
        'password_cost' => 12, // bcrypt cost factor
        'session_lifetime' => 7200, // 2 hours
    ],
    
    'upload' => [
        'max_file_size' => 10485760, // 10MB in bytes
        'allowed_image_types' => ['image/jpeg', 'image/png', 'image/webp'],
        'allowed_video_types' => ['video/mp4', 'video/webm'],
        'allowed_subtitle_types' => ['text/vtt', 'text/plain'],
        'upload_path' => __DIR__ . '/../public/uploads',
    ],
    
    'pagination' => [
        'per_page' => 20,
        'admin_per_page' => 50,
    ],
    
    'cache' => [
        'enabled' => true,
        'ttl' => 3600, // 1 hour
        'path' => __DIR__ . '/../storage/cache',
    ],
    
    'logging' => [
        'enabled' => true,
        'path' => __DIR__ . '/../storage/logs',
        'level' => $_ENV['LOG_LEVEL'] ?? 'debug', // debug, info, warning, error
    ],
    
    'rate_limit' => [
        'enabled' => true,
        'max_attempts' => 60,
        'decay_minutes' => 1,
    ],
];
