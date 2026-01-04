<?php
/**
 * Database Configuration and Connection Class
 */
class Database {
    private $host = "localhost";
    private $db_name = "car_rental_db";
    private $username = "root";
    private $password = "";
    public $conn;

    /**
     * Get the database connection
     * @return PDO|null
     */
    public function getConnection() {
        $this->conn = null;

        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4",
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        } catch(PDOException $exception) {
            error_log("Connection error: " . $exception->getMessage());
            // In production, show a generic error message
            // die("System error. Please try again later.");
        }

        return $this->conn;
    }
}
?>
