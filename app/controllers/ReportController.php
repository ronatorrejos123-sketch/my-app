<?php
require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/../../app/models/Report.php";
require_once __DIR__ . "/../../includes/auth.php";

class ReportController extends BaseController {
    private $reportModel;

    public function __construct() {
        Auth::requireRole('Admin');
        $database = new Database();
        $db = $database->getConnection();
        $this->reportModel = new ReportModel($db);
    }

    public function index() {
        $revenue = $this->reportModel->getRevenueData();
        $topCars = $this->reportModel->getTopCars();
        $utilization = $this->reportModel->getCarUtilization();

        $this->view('admin/reports/index', [
            'revenue' => $revenue,
            'topCars' => $topCars,
            'utilization' => $utilization,
            'active' => 'reports'
        ]);
    }
}
?>
