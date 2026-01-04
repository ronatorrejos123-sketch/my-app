<?php
require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/../../app/models/User.php";
require_once __DIR__ . "/../../includes/auth.php";

class AuthController extends BaseController {
    private $userModel;

    public function __construct() {
        $database = new Database();
        $db = $database->getConnection();
        $this->userModel = new UserModel($db);
    }

    /**
     * Handle login request
     */
    public function login() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = $_POST['username'];
            $password = $_POST['password'];

            $user = $this->userModel->findByLogin($username);

            if ($user && password_verify($password, $user['password_hash'])) {
                if ($user['status'] == 1) {
                    Auth::login($user);
                    $this->userModel->updateLastLogin($user['id']);
                    $this->redirect("/admin/dashboard.php");
                } else {
                    $error = "Account is disabled.";
                    $this->view('auth/login', ['error' => $error]);
                }
            } else {
                $error = "Invalid username or password.";
                $this->view('auth/login', ['error' => $error]);
            }
        } else {
            $this->view('auth/login');
        }
    }

    /**
     * Handle logout request
     */
    public function logout() {
        Auth::logout();
        $this->redirect("/login.php");
    }
}
?>
