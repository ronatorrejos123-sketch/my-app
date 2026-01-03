<?php

namespace App\Controllers;

use App\Models\User;

/**
 * User Controller
 * 
 * Handles user authentication and profile management
 */
class UserController
{
    private User $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    /**
     * Show login form
     */
    public function showLogin(): void
    {
        if (isLoggedIn()) {
            redirect('/');
        }

        $this->view('auth/login');
    }

    /**
     * Process login
     */
    public function login(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/login');
            return;
        }

        // Verify CSRF token
        if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            flash('error', 'Invalid request. Please try again.');
            redirect('/login');
            return;
        }

        // Rate limiting
        $ipKey = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        if (!rateLimitCheck('login_' . $ipKey, 5, 15)) {
            flash('error', 'Too many login attempts. Please try again later.');
            redirect('/login');
            return;
        }

        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']);

        $errors = [];

        if (empty($email)) {
            $errors['email'] = 'Email is required';
        }

        if (empty($password)) {
            $errors['password'] = 'Password is required';
        }

        if (!empty($errors)) {
            setErrors($errors);
            setOldInput(['email' => $email]);
            redirect('/login');
            return;
        }

        $user = $this->userModel->verifyCredentials($email, $password);

        if (!$user) {
            flash('error', 'Invalid credentials. Please try again.');
            setOldInput(['email' => $email]);
            redirect('/login');
            return;
        }

        if ($user['status'] !== 'active') {
            flash('error', 'Your account is suspended or banned.');
            redirect('/login');
            return;
        }

        loginUser($user, $remember);
        logActivity('user_login');

        flash('success', 'Welcome back, ' . $user['username'] . '!');
        redirect($_SESSION['redirect_after_login'] ?? '/');
        unset($_SESSION['redirect_after_login']);
    }

    /**
     * Show registration form
     */
    public function showRegister(): void
    {
        if (isLoggedIn()) {
            redirect('/');
        }

        $this->view('auth/register');
    }

    /**
     * Process registration
     */
    public function register(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/register');
            return;
        }

        // Verify CSRF token
        if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            flash('error', 'Invalid request. Please try again.');
            redirect('/register');
            return;
        }

        $username = sanitize($_POST['username'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        $errors = [];

        // Validation
        if (empty($username) || strlen($username) < 3) {
            $errors['username'] = 'Username must be at least 3 characters';
        } elseif ($this->userModel->usernameExists($username)) {
            $errors['username'] = 'Username already taken';
        }

        if (empty($email) || !isValidEmail($email)) {
            $errors['email'] = 'Valid email is required';
        } elseif ($this->userModel->emailExists($email)) {
            $errors['email'] = 'Email already registered';
        }

        if (empty($password) || strlen($password) < 8) {
            $errors['password'] = 'Password must be at least 8 characters';
        } elseif ($password !== $confirmPassword) {
            $errors['confirm_password'] = 'Passwords do not match';
        }

        if (!empty($errors)) {
            setErrors($errors);
            setOldInput(['username' => $username, 'email' => $email]);
            redirect('/register');
            return;
        }

        // Create user
        $userId = $this->userModel->createUser([
            'username' => $username,
            'email' => $email,
            'password' => $password,
            'role' => 'user',
            'status' => 'active',
        ]);

        if ($userId) {
            $user = $this->userModel->find($userId);
            loginUser($user);
            logActivity('user_register');

            flash('success', 'Registration successful! Welcome to StreamHub.');
            redirect('/');
        } else {
            flash('error', 'Registration failed. Please try again.');
            redirect('/register');
        }
    }

    /**
     * Logout
     */
    public function logout(): void
    {
        logActivity('user_logout');
        logoutUser();
        flash('success', 'You have been logged out.');
        redirect('/');
    }

    /**
     * User profile
     */
    public function profile(): void
    {
        requireAuth();

        $currentUser = getCurrentUser();
        $user = $this->userModel->find($currentUser['id']);

        $data = [
            'user' => $user,
            'watchlist' => $this->userModel->getWatchlist($currentUser['id']),
            'history' => $this->userModel->getViewingHistory($currentUser['id'], 10),
        ];

        $this->view('user/profile', $data);
    }

    /**
     * Update profile
     */
    public function updateProfile(): void
    {
        requireAuth();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/profile');
            return;
        }

        // Verify CSRF token
        if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            flash('error', 'Invalid request.');
            redirect('/profile');
            return;
        }

        $currentUser = getCurrentUser();
        $email = sanitize($_POST['email'] ?? '');
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        $errors = [];
        $updateData = [];

        // Validate email
        if ($email !== $currentUser['email']) {
            if (!isValidEmail($email)) {
                $errors['email'] = 'Valid email is required';
            } elseif ($this->userModel->emailExists($email)) {
                $errors['email'] = 'Email already in use';
            } else {
                $updateData['email'] = $email;
            }
        }

        // Update password if provided
        if (!empty($newPassword)) {
            if (strlen($newPassword) < 8) {
                $errors['new_password'] = 'Password must be at least 8 characters';
            } elseif ($newPassword !== $confirmPassword) {
                $errors['confirm_password'] = 'Passwords do not match';
            } else {
                $updateData['password_hash'] = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);
            }
        }

        if (!empty($errors)) {
            setErrors($errors);
            redirect('/profile');
            return;
        }

        if (!empty($updateData)) {
            $this->userModel->update($currentUser['id'], $updateData);
            flash('success', 'Profile updated successfully!');
            logActivity('profile_update');
        }

        redirect('/profile');
    }

    /**
     * User watchlist page
     */
    public function watchlist(): void
    {
        requireAuth();

        $currentUser = getCurrentUser();
        $type = $_GET['type'] ?? null;

        $data = [
            'watchlist' => $this->userModel->getWatchlist($currentUser['id'], $type),
            'type' => $type,
        ];

        $this->view('user/watchlist', $data);
    }

    /**
     * User viewing history page
     */
    public function history(): void
    {
        requireAuth();

        $currentUser = getCurrentUser();

        $data = [
            'history' => $this->userModel->getViewingHistory($currentUser['id'], 50),
        ];

        $this->view('user/history', $data);
    }

    /**
     * Render view
     */
    protected function view(string $view, array $data = []): void
    {
        extract($data);
        $viewFile = APP_ROOT . '/app/Views/' . $view . '.php';

        if (!file_exists($viewFile)) {
            die("View not found: {$view}");
        }

        require APP_ROOT . '/app/Views/layouts/header.php';
        require $viewFile;
        require APP_ROOT . '/app/Views/layouts/footer.php';
    }
}
