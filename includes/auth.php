<?php
/**
 * Authentication & Authorization Functions
 */

use App\Models\User;

/**
 * Generate JWT token
 */
function generateJWT(array $payload, string $secret, int $expiry = 86400): string
{
    $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);
    $payload['exp'] = time() + $expiry;
    $payload['iat'] = time();
    
    $base64UrlHeader = base64UrlEncode($header);
    $base64UrlPayload = base64UrlEncode(json_encode($payload));
    
    $signature = hash_hmac('sha256', $base64UrlHeader . "." . $base64UrlPayload, $secret, true);
    $base64UrlSignature = base64UrlEncode($signature);
    
    return $base64UrlHeader . "." . $base64UrlPayload . "." . $base64UrlSignature;
}

/**
 * Verify JWT token
 */
function verifyJWT(string $token, string $secret): ?array
{
    $tokenParts = explode('.', $token);
    
    if (count($tokenParts) !== 3) {
        return null;
    }
    
    [$header, $payload, $signature] = $tokenParts;
    
    $expectedSignature = base64UrlEncode(
        hash_hmac('sha256', $header . "." . $payload, $secret, true)
    );
    
    if ($signature !== $expectedSignature) {
        return null;
    }
    
    $payloadData = json_decode(base64UrlDecode($payload), true);
    
    if (!$payloadData || !isset($payloadData['exp']) || $payloadData['exp'] < time()) {
        return null;
    }
    
    return $payloadData;
}

/**
 * Base64 URL encode
 */
function base64UrlEncode(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

/**
 * Base64 URL decode
 */
function base64UrlDecode(string $data): string
{
    return base64_decode(strtr($data, '-_', '+/'));
}

/**
 * Start authenticated session
 */
function loginUser(array $user, bool $remember = false): void
{
    global $appConfig;
    
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['logged_in'] = true;
    $_SESSION['login_time'] = time();
    
    // Regenerate session ID for security
    session_regenerate_id(true);
    
    // Set JWT token cookie if remember me
    if ($remember) {
        $jwtPayload = [
            'user_id' => $user['id'],
            'username' => $user['username'],
            'role' => $user['role']
        ];
        
        $token = generateJWT($jwtPayload, $appConfig['security']['jwt_secret'], 2592000); // 30 days
        setcookie('remember_token', $token, time() + 2592000, '/', '', true, true);
    }
}

/**
 * Logout user
 */
function logoutUser(): void
{
    $_SESSION = [];
    
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    if (isset($_COOKIE['remember_token'])) {
        setcookie('remember_token', '', time() - 3600, '/', '', true, true);
    }
    
    session_destroy();
}

/**
 * Check if user is logged in
 */
function isLoggedIn(): bool
{
    return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
}

/**
 * Get current user data
 */
function getCurrentUser(): ?array
{
    if (!isLoggedIn()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['user_id'] ?? null,
        'username' => $_SESSION['username'] ?? null,
        'email' => $_SESSION['email'] ?? null,
        'role' => $_SESSION['role'] ?? 'user',
    ];
}

/**
 * Check if user has role
 */
function hasRole(string $role): bool
{
    if (!isLoggedIn()) {
        return false;
    }
    
    $userRole = $_SESSION['role'] ?? 'user';
    
    $roles = ['user' => 1, 'moderator' => 2, 'admin' => 3];
    
    return ($roles[$userRole] ?? 0) >= ($roles[$role] ?? 0);
}

/**
 * Require authentication
 */
function requireAuth(string $redirectUrl = '/login'): void
{
    if (!isLoggedIn()) {
        redirect($redirectUrl);
        exit;
    }
}

/**
 * Require specific role
 */
function requireRole(string $role, string $redirectUrl = '/'): void
{
    requireAuth();
    
    if (!hasRole($role)) {
        redirect($redirectUrl);
        exit;
    }
}

/**
 * Check remember me cookie and auto-login
 */
function checkRememberMe(): void
{
    global $appConfig;
    
    if (isLoggedIn() || !isset($_COOKIE['remember_token'])) {
        return;
    }
    
    $tokenData = verifyJWT($_COOKIE['remember_token'], $appConfig['security']['jwt_secret']);
    
    if (!$tokenData) {
        setcookie('remember_token', '', time() - 3600, '/', '', true, true);
        return;
    }
    
    $userModel = new User();
    $user = $userModel->find($tokenData['user_id']);
    
    if ($user && $user['status'] === 'active') {
        loginUser($user, true);
    }
}

/**
 * Generate CSRF token
 */
function generateCSRFToken(): string
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verifyCSRFToken(string $token): bool
{
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Get CSRF token input field
 */
function csrfField(): string
{
    $token = generateCSRFToken();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
}

/**
 * Log activity
 */
function logActivity(string $action, ?string $entityType = null, ?int $entityId = null, ?string $details = null): void
{
    global $db;
    
    $userId = $_SESSION['user_id'] ?? null;
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
    
    $sql = "INSERT INTO activity_logs (user_id, action, entity_type, entity_id, ip_address, user_agent, details)
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    
    try {
        $stmt = $db->prepare($sql);
        $stmt->execute([$userId, $action, $entityType, $entityId, $ipAddress, $userAgent, $details]);
    } catch (Exception $e) {
        error_log("Activity log error: " . $e->getMessage());
    }
}
