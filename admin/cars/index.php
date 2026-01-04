<?php
/**
 * Cars Management - Index Page
 * Car Rental Management System
 */

require_once '../../includes/functions.php';
Auth::requireAuth();
requirePermission('manage_cars');

$carModel = new Car();

// Handle search and filters
$search = sanitize($_GET['search'] ?? '');
$category = sanitize($_GET['category'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

// Get cars
$cars = $carModel->getAll($limit, $offset, $search, $category, $status);
$totalCars = $carModel->getCount($search, $category, $status);
$pagination = paginate($totalCars, $limit);

// Get categories for filter
$db = Database::getInstance();
$categories = $db->fetchAll("SELECT * FROM car_categories ORDER BY name");

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'delete':
            if (isset($_POST['car_id'])) {
                $result = $carModel->delete((int)$_POST['car_id']);
                if ($result['success']) {
                    $success = 'Car deleted successfully';
                } else {
                    $error = $result['message'];
                }
            }
            break;
            
        case 'update_status':
            if (isset($_POST['car_id']) && isset($_POST['status'])) {
                $carData = $carModel->getById((int)$_POST['car_id']);
                if ($carData) {
                    $result = $carModel->update((int)$_POST['car_id'], [
                        'make' => $carData['make'],
                        'model' => $carData['model'],
                        'year' => $carData['year'],
                        'category_id' => $carData['category_id'],
                        'license_plate' => $carData['license_plate'],
                        'vin' => $carData['vin'],
                        'color' => $carData['color'],
                        'mileage' => $carData['mileage'],
                        'fuel_type' => $carData['fuel_type'],
                        'transmission' => $carData['transmission'],
                        'seats' => $carData['seats'],
                        'doors' => $carData['doors'],
                        'daily_rate' => $carData['daily_rate'],
                        'weekly_rate' => $carData['weekly_rate'],
                        'monthly_rate' => $carData['monthly_rate'],
                        'status' => $_POST['status'],
                        'description' => $carData['description'],
                        'features' => $carData['features']
                    ]);
                    
                    if ($result['success']) {
                        $success = 'Car status updated successfully';
                    } else {
                        $error = $result['message'];
                    }
                }
            }
            break;
    }
    
    // Refresh cars list after action
    $cars = $carModel->getAll($limit, $offset, $search, $category, $status);
    $totalCars = $carModel->getCount($search, $category, $status);
    $pagination = paginate($totalCars, $limit);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cars Management - Car Rental System</title>
    <link rel="stylesheet" href="../../assets/css/main.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    <?php include '../includes/sidebar.php'; ?>
    
    <main class="main">
        <div class="page-header">
            <div class="page-header-content">
                <h1>Cars Management</h1>
                <div class="page-actions">
                    <a href="new.php" class="btn btn-primary">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M12 5v14M5 12h14"/>
                        </svg>
                        Add New Car
                    </a>
                </div>
            </div>
        </div>
        
        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <!-- Filters -->
        <div class="card" style="margin-bottom: var(--spacing-lg);">
            <div class="card-body">
                <form method="get" class="flex gap-4" style="align-items: end;">
                    <div class="form-group" style="flex: 1;">
                        <label for="search" class="form-label">Search</label>
                        <input type="text" id="search" name="search" class="form-input" 
                               value="<?= htmlspecialchars($search) ?>" 
                               placeholder="Search by make, model, or license plate">
                    </div>
                    
                    <div class="form-group">
                        <label for="category" class="form-label">Category</label>
                        <select id="category" name="category" class="form-select">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= $category == $cat['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="status" class="form-label">Status</label>
                        <select id="status" name="status" class="form-select">
                            <option value="">All Status</option>
                            <option value="available" <?= $status === 'available' ? 'selected' : '' ?>>Available</option>
                            <option value="rented" <?= $status === 'rented' ? 'selected' : '' ?>>Rented</option>
                            <option value="maintenance" <?= $status === 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
                            <option value="out_of_service" <?= $status === 'out_of_service' ? 'selected' : '' ?>>Out of Service</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="index.php" class="btn btn-outline">Clear</a>
                </form>
            </div>
        </div>
        
        <!-- Cars Table -->
        <div class="card">
            <div class="card-body" style="padding: 0;">
                <?php if (empty($cars)): ?>
                    <div class="empty-state">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                            <path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9L18.4 10"/>
                            <path d="M13 17H9"/>
                            <circle cx="17" cy="17" r="1"/>
                            <circle cx="9" cy="17" r="1"/>
                            <path d="M21 13-2.05 3.02A2 2 0 0 0 17 7H7"/>
                            <path d="M3 22v-2a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4v2"/>
                        </svg>
                        <h3>No cars found</h3>
                        <p>Get started by adding your first car to the fleet.</p>
                        <a href="new.php" class="btn btn-primary">Add First Car</a>
                    </div>
                <?php else: ?>
                    <div style="overflow-x: auto;">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Car</th>
                                    <th>Category</th>
                                    <th>License Plate</th>
                                    <th>Status</th>
                                    <th>Daily Rate</th>
                                    <th>Mileage</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cars as $car): ?>
                                    <tr>
                                        <td>
                                            <div style="display: flex; align-items: center; gap: var(--spacing-sm);">
                                                <?php
                                                $primaryImage = $carModel->getPrimaryImage($car['id']);
                                                if ($primaryImage): ?>
                                                    <img src="../../uploads/cars/<?= htmlspecialchars($primaryImage['filename']) ?>" 
                                                         alt="<?= htmlspecialchars($car['make'] . ' ' . $car['model']) ?>"
                                                         style="width: 50px; height: 50px; object-fit: cover; border-radius: var(--radius-md);">
                                                <?php else: ?>
                                                    <div style="width: 50px; height: 50px; background: var(--gray-200); border-radius: var(--radius-md); display: flex; align-items: center; justify-content: center;">
                                                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                            <path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9L18.4 10"/>
                                                            <path d="M13 17H9"/>
                                                            <circle cx="17" cy="17" r="1"/>
                                                            <circle cx="9" cy="17" r="1"/>
                                                        </svg>
                                                    </div>
                                                <?php endif; ?>
                                                <div>
                                                    <div style="font-weight: 600;">
                                                        <?= htmlspecialchars($car['make'] . ' ' . $car['model']) ?>
                                                    </div>
                                                    <div style="font-size: var(--text-sm); color: var(--gray-600);">
                                                        <?= $car['year'] ?> • <?= htmlspecialchars($car['color']) ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?= htmlspecialchars($car['category_name']) ?></td>
                                        <td><?= htmlspecialchars($car['license_plate']) ?></td>
                                        <td>
                                            <span class="badge badge-<?= $car['status'] === 'available' ? 'success' : ($car['status'] === 'maintenance' ? 'warning' : 'secondary') ?>">
                                                <?= ucfirst(str_replace('_', ' ', $car['status'])) ?>
                                            </span>
                                        </td>
                                        <td><?= formatCurrency($car['daily_rate']) ?></td>
                                        <td><?= number_format($car['mileage']) ?> km</td>
                                        <td>
                                            <div style="display: flex; gap: var(--spacing-xs);">
                                                <a href="view.php?id=<?= $car['id'] ?>" class="btn btn-sm btn-outline" title="View">
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                                        <circle cx="12" cy="12" r="3"/>
                                                    </svg>
                                                </a>
                                                <a href="edit.php?id=<?= $car['id'] ?>" class="btn btn-sm btn-outline" title="Edit">
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                                    </svg>
                                                </a>
                                                <button onclick="confirmDelete(<?= $car['id'] ?>)" class="btn btn-sm btn-danger" title="Delete">
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <polyline points="3,6 5,6 21,6"/>
                                                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                                    </svg>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Pagination -->
        <?php if ($pagination['total_pages'] > 1): ?>
            <div class="pagination">
                <?php if ($pagination['has_prev']): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $pagination['prev_page']])) ?>">Previous</a>
                <?php endif; ?>
                
                <?php for ($i = max(1, $pagination['current_page'] - 2); $i <= min($pagination['total_pages'], $pagination['current_page'] + 2); $i++): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" 
                       class="<?= $i === $pagination['current_page'] ? 'current' : '' ?>">
                        <?= $i ?>
                    </a>
                <?php endfor; ?>
                
                <?php if ($pagination['has_next']): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $pagination['next_page']])) ?>">Next</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </main>
    
    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000 style="position: absolute; top: 50%; left;">
        <div: 50%; transform: translate(-50%, -50%); background: white; padding: var(--spacing-2xl); border-radius: var(--radius-lg); max-width: 400px; width: 90%;">
            <h3>Delete Car</h3>
            <p>Are you sure you want to delete this car? This action cannot be undone.</p>
            <form method="post" id="deleteForm">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="car_id" id="deleteCarId">
                <div style="display: flex; gap: var(--spacing-sm); justify-content: flex-end; margin-top: var(--spacing-lg);">
                    <button type="button" onclick="closeDeleteModal()" class="btn btn-outline">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function confirmDelete(carId) {
            document.getElementById('deleteCarId').value = carId;
            document.getElementById('deleteModal').style.display = 'block';
        }
        
        function closeDeleteModal() {
            document.getElementById('deleteModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        document.getElementById('deleteModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeDeleteModal();
            }
        });
    </script>
</body>
</html>