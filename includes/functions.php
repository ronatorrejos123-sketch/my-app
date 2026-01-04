<?php
/**
 * Base Model Class
 */
abstract class BaseModel {
    protected $db;
    protected $table_name;

    public function __construct($db) {
        $this->db = $db;
    }

    /**
     * Find by ID
     */
    public function find($id) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = ? LIMIT 0,1";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Get all records
     */
    public function all() {
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY created_at DESC";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}

/**
 * Base Controller Class
 */
abstract class BaseController {
    /**
     * Helper to render a view
     */
    protected function view($view, $data = []) {
        // Extract data to make variables available in the view
        extract($data);
        
        $viewPath = __DIR__ . "/../views/" . $view . ".php";
        if (file_exists($viewPath)) {
            require_once $viewPath;
        } else {
            die("View $view not found.");
        }
    }

    /**
     * Redirect helper
     */
    protected function redirect($url) {
        header("Location: " . $url);
        exit();
    }
    
    /**
     * CSRF protection helper
     */
    protected function generateToken() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    protected function verifyToken($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
}
?>
