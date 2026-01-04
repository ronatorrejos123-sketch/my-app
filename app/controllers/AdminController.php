<?php
require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/../../app/models/Booking.php";
require_once __DIR__ . "/../../app/models/Car.php";
require_once __DIR__ . "/../../includes/auth.php";

class AdminController extends BaseController {
    public function __construct() {
        Auth::requireRole('Staff');
    }

    public function dashboard() {
        $database = new Database();
        $db = $database->getConnection();
        
        // Fetch stats
        $stmt = $db->query("SELECT SUM(amount) FROM payments WHERE status = 'Success'");
        $totalRevenue = $stmt->fetchColumn();

        $stmt = $db->query("SELECT COUNT(*) FROM bookings WHERE status = 'Ongoing'");
        $activeBookings = $stmt->fetchColumn();

        $stmt = $db->query("SELECT COUNT(*) FROM cars WHERE status = 'Available'");
        $availableCars = $stmt->fetchColumn();

        $this->view('admin/dashboard', [
            'totalRevenue' => $totalRevenue,
            'activeBookings' => $activeBookings,
            'availableCars' => $availableCars,
            'active' => 'dashboard'
        ]);
    }
}
?>
