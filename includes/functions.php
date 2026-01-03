<?php
/**
 * Global Helper Functions
 */

/**
 * Redirect to URL
 */
function redirect(string $url, int $statusCode = 302): void
{
    header("Location: {$url}", true, $statusCode);
    exit;
}

/**
 * JSON response
 */
function jsonResponse(array $data, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/**
 * Sanitize input
 */
function sanitize(string $input): string
{
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Validate email
 */
function isValidEmail(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate URL
 */
function isValidUrl(string $url): bool
{
    return filter_var($url, FILTER_VALIDATE_URL) !== false;
}

/**
 * Get base URL
 */
function baseUrl(string $path = ''): string
{
    return rtrim(APP_URL, '/') . '/' . ltrim($path, '/');
}

/**
 * Get asset URL
 */
function asset(string $path): string
{
    return baseUrl('public/assets/' . ltrim($path, '/'));
}

/**
 * Get upload URL
 */
function uploadUrl(string $path): string
{
    return baseUrl('public/uploads/' . ltrim($path, '/'));
}

/**
 * Escape HTML
 */
function e(string $string): string
{
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Format date
 */
function formatDate(string $date, string $format = 'Y-m-d'): string
{
    return date($format, strtotime($date));
}

/**
 * Time ago
 */
function timeAgo(string $datetime): string
{
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    
    if ($diff < 60) {
        return 'just now';
    } elseif ($diff < 3600) {
        $minutes = floor($diff / 60);
        return $minutes . ' minute' . ($minutes > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } else {
        return date('M j, Y', $timestamp);
    }
}

/**
 * Format runtime
 */
function formatRuntime(int $minutes): string
{
    $hours = floor($minutes / 60);
    $mins = $minutes % 60;
    
    if ($hours > 0) {
        return $hours . 'h ' . $mins . 'm';
    }
    
    return $mins . 'm';
}

/**
 * Truncate text
 */
function truncate(string $text, int $length = 100, string $suffix = '...'): string
{
    if (mb_strlen($text) <= $length) {
        return $text;
    }
    
    return mb_substr($text, 0, $length) . $suffix;
}

/**
 * Generate random string
 */
function randomString(int $length = 16): string
{
    return bin2hex(random_bytes($length / 2));
}

/**
 * Upload file
 */
function uploadFile(array $file, string $type = 'image'): ?string
{
    global $appConfig;
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    
    $allowedTypes = $appConfig['upload']['allowed_' . $type . '_types'] ?? [];
    
    if (!in_array($file['type'], $allowedTypes)) {
        return null;
    }
    
    if ($file['size'] > $appConfig['upload']['max_file_size']) {
        return null;
    }
    
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = randomString(32) . '.' . $extension;
    
    $subdir = ($type === 'image') ? 'posters' : (($type === 'video') ? 'videos' : 'subtitles');
    $uploadPath = UPLOAD_PATH . '/' . $subdir;
    
    if (!is_dir($uploadPath)) {
        mkdir($uploadPath, 0755, true);
    }
    
    $destination = $uploadPath . '/' . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return '/uploads/' . $subdir . '/' . $filename;
    }
    
    return null;
}

/**
 * Delete file
 */
function deleteFile(string $path): bool
{
    $fullPath = APP_ROOT . '/public' . $path;
    
    if (file_exists($fullPath) && is_file($fullPath)) {
        return unlink($fullPath);
    }
    
    return false;
}

/**
 * Paginate array
 */
function paginate(array $items, int $page = 1, int $perPage = 20): array
{
    $offset = ($page - 1) * $perPage;
    $totalItems = count($items);
    $totalPages = ceil($totalItems / $perPage);
    
    return [
        'items' => array_slice($items, $offset, $perPage),
        'pagination' => [
            'current_page' => $page,
            'per_page' => $perPage,
            'total_items' => $totalItems,
            'total_pages' => $totalPages,
            'has_prev' => $page > 1,
            'has_next' => $page < $totalPages,
        ]
    ];
}

/**
 * Cache get
 */
function cacheGet(string $key): mixed
{
    $cacheFile = CACHE_PATH . '/' . md5($key) . '.cache';
    
    if (!file_exists($cacheFile)) {
        return null;
    }
    
    $data = unserialize(file_get_contents($cacheFile));
    
    if ($data['expires'] < time()) {
        unlink($cacheFile);
        return null;
    }
    
    return $data['value'];
}

/**
 * Cache set
 */
function cacheSet(string $key, mixed $value, int $ttl = 3600): bool
{
    $cacheFile = CACHE_PATH . '/' . md5($key) . '.cache';
    
    $data = [
        'value' => $value,
        'expires' => time() + $ttl
    ];
    
    return file_put_contents($cacheFile, serialize($data)) !== false;
}

/**
 * Cache clear
 */
function cacheClear(string $key): bool
{
    $cacheFile = CACHE_PATH . '/' . md5($key) . '.cache';
    
    if (file_exists($cacheFile)) {
        return unlink($cacheFile);
    }
    
    return true;
}

/**
 * Log error
 */
function logError(string $message, array $context = []): void
{
    $logFile = LOG_PATH . '/error-' . date('Y-m-d') . '.log';
    $logMessage = sprintf(
        "[%s] %s %s\n",
        date('Y-m-d H:i:s'),
        $message,
        !empty($context) ? json_encode($context) : ''
    );
    
    file_put_contents($logFile, $logMessage, FILE_APPEND);
}

/**
 * Log info
 */
function logInfo(string $message, array $context = []): void
{
    $logFile = LOG_PATH . '/info-' . date('Y-m-d') . '.log';
    $logMessage = sprintf(
        "[%s] %s %s\n",
        date('Y-m-d H:i:s'),
        $message,
        !empty($context) ? json_encode($context) : ''
    );
    
    file_put_contents($logFile, $logMessage, FILE_APPEND);
}

/**
 * Rate limiting check
 */
function rateLimitCheck(string $key, int $maxAttempts = 60, int $decayMinutes = 1): bool
{
    $cacheKey = 'rate_limit_' . $key;
    $attempts = cacheGet($cacheKey) ?? 0;
    
    if ($attempts >= $maxAttempts) {
        return false;
    }
    
    cacheSet($cacheKey, $attempts + 1, $decayMinutes * 60);
    return true;
}

/**
 * Flash message
 */
function flash(string $key, ?string $message = null): mixed
{
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return null;
    }
    
    $message = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $message;
}

/**
 * Old input (for form repopulation)
 */
function old(string $key, mixed $default = null): mixed
{
    return $_SESSION['old'][$key] ?? $default;
}

/**
 * Set old input
 */
function setOldInput(array $data): void
{
    $_SESSION['old'] = $data;
}

/**
 * Clear old input
 */
function clearOldInput(): void
{
    unset($_SESSION['old']);
}

/**
 * Validation errors
 */
function errors(?string $key = null): mixed
{
    if ($key === null) {
        return $_SESSION['errors'] ?? [];
    }
    
    return $_SESSION['errors'][$key] ?? null;
}

/**
 * Set validation errors
 */
function setErrors(array $errors): void
{
    $_SESSION['errors'] = $errors;
}

/**
 * Clear validation errors
 */
function clearErrors(): void
{
    unset($_SESSION['errors']);
}
