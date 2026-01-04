<?php
/**
 * Car Detail View Page
 * Car Rental Management System
 */

require_once '../../includes/functions.php';
Auth::requireAuth();
requirePermission('manage_cars');

$carId = (int)($_GET['id'] ?? 0);
if (!$carId) {
    header('Location: index.php');
    exit;
}

$carModel = new Car();
$car = $carModel->getById($carId);

if (!$car) {
    header('Location: index.php');
    exit;
}

$images = $carModel->getImages($carId);

// Get maintenance history
$db = Database::getInstance();
$maintenanceLogs = $db->fetchAll("
    SELECT ml.*, u.first_name, u.last_name 
    FROM maintenance_logs ml 
    LEFT JOIN users u ON ml.created_by = u.id 
    WHERE ml.car_id = ? 
    ORDER BY ml.service_date DESC 
    LIMIT 10
", [$carId]);

// Get booking history
$bookingHistory = $db->fetchAll("
    SELECT b.*, u.first_name, u.last_name, u.email,
           d.first_name as driver_first_name, d.last_name as driver_last_name
    FROM bookings b
    LEFT JOIN customers cs ON b.customer_id = cs.id
    LEFT JOIN users u ON cs.user_id = u.id
    LEFT JOIN drivers d ON b.driver_id = d.id
    LEFT JOIN users du ON d.user_id = du.id
    WHERE b.car_id = ?
    ORDER BY b.created_at DESC
    LIMIT 10
", [$carId]);

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $newStatus = $_POST['status'] ?? '';
    $allowedStatuses = ['available', 'rented', 'maintenance', 'out_of_service'];
    
    if (in_array($newStatus, $allowedStatuses)) {
        $result = $carModel->update($carId, [
            'make' => $car['make'],
            'model' => $car['model'],
            'year' => $car['year'],
            'category_id' => $car['category_id'],
            'license_plate' => $car['license_plate'],
            'vin' => $car['vin'],
            'color' => $car['color'],
            'mileage' => $car['mileage'],
            'fuel_type' => $car['fuel_type'],
            'transmission' => $car['transmission'],
            'seats' => $car['seats'],
            'doors' => $car['doors'],
            'daily_rate' => $car['daily_rate'],
            'weekly_rate' => $car['weekly_rate'],
            'monthly_rate' => $car['monthly_rate'],
            'status' => $newStatus,
            'description' => $car['description'],
            'features' => $car['features']
        ]);
        
        if ($result['success']) {
            $success = 'Car status updated successfully';
            $car = $carModel->getById($carId); // Refresh data
        } else {
            $error = $result['message'];
        }
    }
}

// Handle mileage update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_mileage') {
    $newMileage = (int)($_POST['mileage'] ?? 0);
    
    if ($newMileage > $car['mileage']) {
        $result = $carModel->updateMileage($carId, $newMileage);
        if ($result['success']) {
            $success = 'Car mileage updated successfully';
            $car = $carModel->getById($carId); // Refresh data
        } else {
            $error = $result['message'];
        }
    } else {
        $error = 'New mileage must be greater than current mileage';
    }
}

$features = $car['features'] ? json_decode($car['features'], true) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($car['make'] . ' ' . $car['model']) ?> - Car Rental System</title>
    <link rel="stylesheet" href="../../assets/css/main.css">
    <style>
        .car-header {
            background: white;
            border-radius: var(--radius-lg);
            padding: var(--spacing-xl);
            margin-bottom: var(--spacing-lg);
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--gray-200);
        }
        
        .car-images {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: var(--spacing-md);
            margin-bottom: var(--spacing-lg);
        }
        
        .car-image-main {
            aspect-ratio: 16/9;
            border-radius: var(--radius-lg);
            overflow: hidden;
            background: var(--gray-200);
        }
        
        .car-image-main img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .car-images-grid {
            display: grid;
            grid-template-rows: repeat(2, 1fr);
            gap: var(--spacing-md);
        }
        
        .car-image-thumb {
            aspect-ratio: 16/9;
            border-radius: var(--radius-md);
            overflow: hidden;
            background: var(--gray-200);
            cursor: pointer;
            transition: transform 0.2s ease;
        }
        
        .car-image-thumb:hover {
            transform: scale(1.02);
        }
        
        .car-image-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .car-info-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: var(--spacing-lg);
        }
        
        @media (min-width: 768px) {
            .car-info-grid {
                grid-template-columns: 2fr 1fr;
            }
        }
        
        .info-section {
            background: white;
            border-radius: var(--radius-lg);
            padding: var(--spacing-lg);
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--gray-200);
        }
        
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: var(--spacing-sm);
            margin-top: var(--spacing-sm);
        }
        
        .feature-item {
            display: flex;
            align-items: center;
            gap: var(--spacing-xs);
            padding: var(--spacing-xs) var(--spacing-sm);
            background: var(--gray-50);
            border-radius: var(--radius-md);
            font-size: var(--text-sm);
        }
        
        .status-badge {
            padding: var(--spacing-xs) var(--spacing-sm);
            border-radius: var(--radius-md);
            font-size: var(--text-sm);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .status-available { background: #dcfce7; color: #166534; }
        .status-rented { background: #fef3c7; color: #d97706; }
        .status-maintenance { background: #fee2e2; color: #dc2626; }
        .status-out_of_service { background: #f3f4f6; color: #6b7280; }
        
        .tabs {
            display: flex;
            border-bottom: 1px solid var(--gray-200);
            margin-bottom: var(--spacing-lg);
        }
        
        .tab {
            padding: var(--spacing-md) var(--spacing-lg);
            border: none;
            background: none;
            cursor: pointer;
            font-weight: 500;
            color: var(--gray-600);
            border-bottom: 2px solid transparent;
            transition: all 0.2s ease;
        }
        
        .tab.active {
            color: var(--primary-color);
            border-bottom-color: var(--primary-color);
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
        }
        
        .modal-content {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: white;
            padding: var(--spacing-2xl);
            border-radius: var(--radius-lg);
            max-width: 500px;
            width: 90%;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    <?php include '../includes/sidebar.php'; ?>
    
    <main class="main">
        <div class="car-header">
            <div style="display: flex; justify-content: between; align-items: start; margin-bottom: var(--spacing-lg);">
                <div>
                    <h1 style="margin: 0 0 var(--spacing-xs) 0;">
                        <?= htmlspecialchars($car['make'] . ' ' . $car['model']) ?>
                    </h1>
                    <p style="color: var(--gray-600); margin: 0;">
                        <?= $car['year'] ?> • <?= htmlspecialchars($car['color']) ?> • 
                        <?= htmlspecialchars($car['license_plate']) ?>
                    </p>
                </div>
                <div style="display: flex; gap: var(--spacing-sm);">
                    <a href="edit.php?id=<?= $car['id'] ?>" class="btn btn-outline">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                        </svg>
                        Edit
                    </a>
                </div>
            </div>
            
            <div style="display: flex; gap: var(--spacing-lg); align-items: center; flex-wrap: wrap;">
                <div>
                    <span class="status-badge status-<?= $car['status'] ?>">
                        <?= ucfirst(str_replace('_', ' ', $car['status'])) ?>
                    </span>
                </div>
                <div style="font-size: var(--text-2xl); font-weight: 700; color: var(--primary-color);">
                    <?= formatCurrency($car['daily_rate']) ?> / day
                </div>
                <div style="color: var(--gray-600);">
                    <?= number_format($car['mileage']) ?> km
                </div>
            </div>
        </div>
        
        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <!-- Car Images -->
        <div class="car-images">
            <div class="car-image-main">
                <?php if (!empty($images)): ?>
                    <img src="../../uploads/cars/<?= htmlspecialchars($images[0]['filename']) ?>" 
                         alt="<?= htmlspecialchars($car['make'] . ' ' . $car['model']) ?>"
                         id="mainImage">
                <?php else: ?>
                    <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; color: var(--gray-500);">
                        <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                            <path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9L18.4 10"/>
                            <path d="M13 17H9"/>
                            <circle cx="17" cy="17" r="1"/>
                            <circle cx="9" cy="17" r="1"/>
                        </svg>
                    </div>
                <?php endif; ?>
            </div>
            
            <?php if (count($images) > 1): ?>
                <div class="car-images-grid">
                    <?php foreach (array_slice($images, 1, 4) as $image): ?>
                        <div class="car-image-thumb" onclick="changeMainImage('<?= htmlspecialchars($image['filename']) ?>')">
                            <img src="../../uploads/cars/<?= htmlspecialchars($image['filename']) ?>" 
                                 alt="<?= htmlspecialchars($car['make'] . ' ' . $car['model']) ?>">
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Car Information -->
        <div class="car-info-grid">
            <div class="info-section">
                <h3>Car Details</h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: var(--spacing-md); margin-top: var(--spacing-md);">
                    <div>
                        <strong>Make & Model</strong><br>
                        <?= htmlspecialchars($car['make'] . ' ' . $car['model']) ?>
                    </div>
                    <div>
                        <strong>Year</strong><br>
                        <?= $car['year'] ?>
                    </div>
                    <div>
                        <strong>Category</strong><br>
                        <?= htmlspecialchars($car['category_name']) ?>
                    </div>
                    <div>
                        <strong>License Plate</strong><br>
                        <?= htmlspecialchars($car['license_plate']) ?>
                    </div>
                    <div>
                        <strong>VIN</strong><br>
                        <?= htmlspecialchars($car['vin']) ?>
                    </div>
                    <div>
                        <strong>Color</strong><br>
                        <?= htmlspecialchars($car['color']) ?>
                    </div>
                    <div>
                        <strong>Fuel Type</strong><br>
                        <?= ucfirst($car['fuel_type']) ?>
                    </div>
                    <div>
                        <strong>Transmission</strong><br>
                        <?= ucfirst($car['transmission']) ?>
                    </div>
                    <div>
                        <strong>Seats</strong><br>
                        <?= $car['seats'] ?> passengers
                    </div>
                    <div>
                        <strong>Doors</strong><br>
                        <?= $car['doors'] ?> doors
                    </div>
                </div>
                
                <?php if (!empty($features)): ?>
                    <div style="margin-top: var(--spacing-lg);">
                        <h4>Features</h4>
                        <div class="features-grid">
                            <?php foreach ($features as $feature): ?>
                                <div class="feature-item">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M9 12l2 2 4-4"/>
                                        <circle cx="12" cy="12" r="10"/>
                                    </svg>
                                    <?= htmlspecialchars($feature) ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($car['description'])): ?>
                    <div style="margin-top: var(--spacing-lg);">
                        <h4>Description</h4>
                        <p><?= nl2br(htmlspecialchars($car['description'])) ?></p>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Quick Actions -->
            <div class="info-section">
                <h3>Quick Actions</h3>
                
                <div style="margin-top: var(--spacing-md);">
                    <form method="post" style="margin-bottom: var(--spacing-md);">
                        <input type="hidden" name="action" value="update_status">
                        <div class="form-group">
                            <label for="status" class="form-label">Update Status</label>
                            <select id="status" name="status" class="form-select" onchange="this.form.submit()">
                                <option value="available" <?= $car['status'] === 'available' ? 'selected' : '' ?>>Available</option>
                                <option value="rented" <?= $car['status'] === 'rented' ? 'selected' : '' ?>>Rented</option>
                                <option value="maintenance" <?= $car['status'] === 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
                                <option value="out_of_service" <?= $car['status'] === 'out_of_service' ? 'selected' : '' ?>>Out of Service</option>
                            </select>
                        </div>
                    </form>
                    
                    <form method="post" style="margin-bottom: var(--spacing-md);">
                        <input type="hidden" name="action" value="update_mileage">
                        <div class="form-group">
                            <label for="mileage" class="form-label">Update Mileage</label>
                            <div style="display: flex; gap: var(--spacing-xs);">
                                <input type="number" id="mileage" name="mileage" class="form-input" 
                                       value="<?= $car['mileage'] ?>" min="<?= $car['mileage'] ?>">
                                <button type="submit" class="btn btn-primary">Update</button>
                            </div>
                            <small style="color: var(--gray-600);">Current: <?= number_format($car['mileage']) ?> km</small>
                        </div>
                    </form>
                    
                    <div style="display: flex; flex-direction: column; gap: var(--spacing-sm);">
                        <button onclick="showMaintenanceModal()" class="btn btn-outline">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="3"/>
                                <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>
                            </svg>
                            Schedule Maintenance
                        </button>
                        
                        <a href="../../bookings/new.php?car_id=<?= $car['id'] ?>" class="btn btn-primary">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                                <line x1="16" y1="2" x2="16" y2="6"/>
                                <line x1="8" y1="2" x2="8" y2="6"/>
                                <line x1="3" y1="10" x2="21" y2="10"/>
                            </svg>
                            Create Booking
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Tabs for History -->
        <div class="info-section" style="margin-top: var(--spacing-lg);">
            <div class="tabs">
                <button class="tab active" onclick="showTab('maintenance')">Maintenance History</button>
                <button class="tab" onclick="showTab('bookings')">Booking History</button>
            </div>
            
            <div id="maintenance" class="tab-content active">
                <?php if (empty($maintenanceLogs)): ?>
                    <div class="empty-state">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                            <circle cx="12" cy="12" r="10"/>
                            <path d="M12 6v6l4 2"/>
                        </svg>
                        <p>No maintenance records found</p>
                    </div>
                <?php else: ?>
                    <div style="overflow-x: auto;">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Service Type</th>
                                    <th>Description</th>
                                    <th>Cost</th>
                                    <th>Mileage</th>
                                    <th>Status</th>
                                    <th>Provider</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($maintenanceLogs as $log): ?>
                                    <tr>
                                        <td><?= formatDate($log['service_date']) ?></td>
                                        <td><?= htmlspecialchars($log['service_type']) ?></td>
                                        <td><?= htmlspecialchars($log['description']) ?></td>
                                        <td><?= $log['cost'] > 0 ? formatCurrency($log['cost']) : '-' ?></td>
                                        <td><?= $log['mileage'] ? number_format($log['mileage']) . ' km' : '-' ?></td>
                                        <td>
                                            <span class="badge badge-<?= $log['status'] === 'completed' ? 'success' : 'secondary' ?>">
                                                <?= ucfirst($log['status']) ?>
                                            </span>
                                        </td>
                                        <td><?= htmlspecialchars($log['provider']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
            
            <div id="bookings" class="tab-content">
                <?php if (empty($bookingHistory)): ?>
                    <div class="empty-state">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                            <line x1="16" y1="2" x2="16" y2="6"/>
                            <line x1="8" y1="2" x2="8" y2="6"/>
                            <line x1="3" y1="10" x2="21" y2="10"/>
                        </svg>
                        <p>No booking history found</p>
                    </div>
                <?php else: ?>
                    <div style="overflow-x: auto;">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Booking #</th>
                                    <th>Customer</th>
                                    <th>Driver</th>
                                    <th>Pickup Date</th>
                                    <th>Return Date</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($bookingHistory as $booking): ?>
                                    <tr>
                                        <td>
                                            <a href="../bookings/view.php?id=<?= $booking['id'] ?>" class="text-primary">
                                                <?= htmlspecialchars($booking['booking_number']) ?>
                                            </a>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($booking['first_name'] . ' ' . $booking['last_name']) ?>
                                            <div style="font-size: var(--text-xs); color: var(--gray-600);">
                                                <?= htmlspecialchars($booking['email']) ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($booking['driver_first_name']): ?>
                                                <?= htmlspecialchars($booking['driver_first_name'] . ' ' . $booking['driver_last_name']) ?>
                                            <?php else: ?>
                                                <span style="color: var(--gray-500);">Self-drive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= formatDateTime($booking['pickup_date']) ?></td>
                                        <td><?= formatDateTime($booking['return_date']) ?></td>
                                        <td><?= formatCurrency($booking['total_amount']) ?></td>
                                        <td>
                                            <span class="badge badge-<?= $booking['status'] === 'completed' ? 'success' : 'secondary' ?>">
                                                <?= ucfirst(str_replace('_', ' ', $booking['status'])) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
    
    <!-- Maintenance Modal -->
    <div id="maintenanceModal" class="modal">
        <div class="modal-content">
            <h3>Schedule Maintenance</h3>
            <form id="maintenanceForm">
                <div class="form-group">
                    <label for="service_type" class="form-label">Service Type</label>
                    <input type="text" id="service_type" name="service_type" class="form-input" required>
                </div>
                
                <div class="form-group">
                    <label for="service_date" class="form-label">Service Date</label>
                    <input type="date" id="service_date" name="service_date" class="form-input" required>
                </div>
                
                <div class="form-group">
                    <label for="description" class="form-label">Description</label>
                    <textarea id="description" name="description" class="form-textarea" rows="3"></textarea>
                </div>
                
                <div style="display: flex; gap: var(--spacing-sm); justify-content: flex-end; margin-top: var(--spacing-lg);">
                    <button type="button" onclick="closeMaintenanceModal()" class="btn btn-outline">Cancel</button>
                    <button type="submit" class="btn btn-primary">Schedule</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function changeMainImage(filename) {
            document.getElementById('mainImage').src = '../../uploads/cars/' + filename;
        }
        
        function showTab(tabName) {
            // Hide all tab contents
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            
            // Remove active class from all tabs
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Show selected tab content
            document.getElementById(tabName).classList.add('active');
            
            // Add active class to clicked tab
            event.target.classList.add('active');
        }
        
        function showMaintenanceModal() {
            document.getElementById('maintenanceModal').style.display = 'block';
        }
        
        function closeMaintenanceModal() {
            document.getElementById('maintenanceModal').style.display = 'none';
            document.getElementById('maintenanceForm').reset();
        }
        
        // Handle maintenance form submission
        document.getElementById('maintenanceForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            formData.append('car_id', <?= $carId ?>);
            
            fetch('../../api/maintenance.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Maintenance scheduled successfully');
                    closeMaintenanceModal();
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                alert('Error scheduling maintenance');
            });
        });
        
        // Close modal when clicking outside
        document.getElementById('maintenanceModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeMaintenanceModal();
            }
        });
    </script>
</body>
</html>