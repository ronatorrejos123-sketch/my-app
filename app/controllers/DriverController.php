<?php
require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/../../app/models/Driver.php";
require_once __DIR__ . "/../../includes/auth.php";

class DriverController extends BaseController {
    private $driverModel;

    public function __construct() {
        Auth::requireRole('Admin');
        $database = new Database();
        $db = $database->getConnection();
        $this->driverModel = new DriverModel($db);
    }

    public function index() {
        $drivers = $this->driverModel->all();
        $this->view('admin/drivers/index', ['drivers' => $drivers]);
    }

    public function create() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if ($this->driverModel->create($_POST)) {
                $this->redirect("/admin/drivers/index.php?success=1");
            } else {
                $this->view('admin/drivers/create', ['error' => "Failed to add driver."]);
            }
        } else {
            $this->view('admin/drivers/create');
        }
    }
}
?>
