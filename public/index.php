<?php
/**
 * Main Entry Point / Router
 */
session_start();

require_once __DIR__ . "/../includes/functions.php";
require_once __DIR__ . "/../includes/auth.php";

$url = isset($_GET['url']) ? rtrim($_GET['url'], '/') : '';
$parts = explode('/', $url);

// Simple Routing Logic
switch ($parts[0]) {
    case '':
        require_once __DIR__ . "/../app/controllers/BookingController.php";
        $controller = new BookingController();
        $controller->create();
        break;

    case 'login':
        require_once __DIR__ . "/../app/controllers/AuthController.php";
        $controller = new AuthController();
        $controller->login();
        break;

    case 'logout':
        require_once __DIR__ . "/../app/controllers/AuthController.php";
        $controller = new AuthController();
        $controller->logout();
        break;

    case 'admin':
        if (!Auth::isLoggedIn()) {
            header("Location: /login");
            exit();
        }
        
        $sub = $parts[1] ?? 'dashboard';
        switch ($sub) {
            case 'dashboard':
                require_once __DIR__ . "/../app/controllers/AdminController.php";
                $controller = new AdminController();
                $controller->dashboard();
                break;
            case 'cars':
                require_once __DIR__ . "/../app/controllers/CarController.php";
                $controller = new CarController();
                if (isset($parts[2]) && $parts[2] === 'create') {
                    $controller->create();
                } else {
                    $controller->index();
                }
                break;
            // Add other admin routes...
        }
        break;

    default:
        http_response_code(404);
        echo "404 Not Found";
        break;
}
?>
