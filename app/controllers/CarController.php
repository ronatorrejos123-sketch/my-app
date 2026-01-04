<?php
require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/../../app/models/Car.php";
require_once __DIR__ . "/../../includes/auth.php";

class CarController extends BaseController {
    private $carModel;

    public function __construct() {
        Auth::requireRole('Admin');
        $database = new Database();
        $db = $database->getConnection();
        $this->carModel = new CarModel($db);
    }

    /**
     * List all cars
     */
    public function index() {
        $cars = $this->carModel->all();
        $this->view('admin/cars/index', ['cars' => $cars]);
    }

    /**
     * Show create form
     */
    public function create() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Handle image upload logic
            $image_path = "";
            if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                $target_dir = "../../uploads/cars/";
                if (!is_dir($target_dir)) mkdir($target_dir, 0755, true);
                $file_ext = pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION);
                $file_name = uniqid() . "." . $file_ext;
                $target_file = $target_dir . $file_name;
                
                if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
                    $image_path = $file_name;
                }
            }

            $data = $_POST;
            $data['image'] = $image_path;
            
            if ($this->carModel->create($data)) {
                $this->redirect("/admin/cars/index.php?success=1");
            } else {
                $this->view('admin/cars/create', ['error' => "Failed to create car."]);
            }
        } else {
            $this->view('admin/cars/create');
        }
    }

    /**
     * Edit car
     */
    public function edit($id) {
        $car = $this->carModel->find($id);
        if (!$car) $this->redirect("/admin/cars/index.php");

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Update logic here
        } else {
            $this->view('admin/cars/edit', ['car' => $car]);
        }
    }
}
?>
