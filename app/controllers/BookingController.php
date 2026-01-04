<?php
require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/../../app/models/Booking.php";
require_once __DIR__ . "/../../app/models/Car.php";
require_once __DIR__ . "/../../app/models/Driver.php";
require_once __DIR__ . "/../../includes/auth.php";

class BookingController extends BaseController {
    private $bookingModel;
    private $carModel;
    private $driverModel;

    public function __construct() {
        $database = new Database();
        $db = $database->getConnection();
        $this->bookingModel = new BookingModel($db);
        $this->carModel = new CarModel($db);
        $this->driverModel = new DriverModel($db);
    }

    /**
     * Admin view of all bookings
     */
    public function adminIndex() {
        Auth::requireRole('Staff');
        $bookings = $this->bookingModel->all();
        $this->view('admin/bookings/index', ['bookings' => $bookings]);
    }

    /**
     * Public booking page
     */
    public function create() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $car_id = $_POST['car_id'];
            $start = $_POST['pickup_datetime'];
            $end = $_POST['return_datetime'];

            // Validate availability
            if (!$this->bookingModel->isCarAvailable($car_id, $start, $end)) {
                $error = "The selected car is not available for these dates.";
                $cars = $this->carModel->getAvailable();
                $this->view('bookings/create', ['error' => $error, 'cars' => $cars]);
                return;
            }

            // Calculate total amount
            $car = $this->carModel->find($car_id);
            $days = (strtotime($end) - strtotime($start)) / (60 * 60 * 24);
            $days = max(1, ceil($days));
            $total = $days * $car['daily_rate'];

            $bookingData = $_POST;
            $bookingData['total_amount'] = $total;

            $bookingId = $this->bookingModel->create($bookingData);
            if ($bookingId) {
                $this->redirect("/booking/confirmation.php?id=" . $bookingId);
            }
        } else {
            $cars = $this->carModel->getAvailable();
            $this->view('bookings/create', ['cars' => $cars]);
        }
    }
}
?>
