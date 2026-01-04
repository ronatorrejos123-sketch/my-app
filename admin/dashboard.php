<?php
/**
 * Admin Dashboard
 * Car Rental Management System
 */

require_once '../includes/functions.php';
Auth::requireAuth();

// Get dashboard statistics
$carModel = new Car();
$bookingModel = new Booking();
$userModel = new User();

$carStats = $carModel->getStatistics();
$bookingStats = $bookingModel->getStatistics();
$userStats = $userModel->getStatistics();

// Get recent activities
$db = Database::getInstance();
$recentBookings = $bookingModel->getAll(5, 0);
$recentUsers = $userModel->getAll(5, 0);
$maintenanceAlerts = $carModel->getMaintenanceAlerts(7);

// Get monthly revenue data for chart
$monthlyRevenue = $db->fetchAll("
    SELECT DATE_FORMAT(created_at, '%Y-%m') as month, 
           SUM(total_amount) as revenue,
           COUNT(*) as bookings
    FROM bookings 
    WHERE status != 'cancelled' 
    AND created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m') 
    ORDER BY month ASC
");

// Get today's summary
$todayBookings = $db->fetch("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
        SUM(CASE WHEN status = 'picked_up' THEN 1 ELSE 0 END) as active,
        SUM(CASE WHEN DATE(pickup_date) = CURDATE() THEN total_amount ELSE 0 END) as today_revenue
    FROM bookings 
    WHERE DATE(pickup_date) = CURDATE()
");

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Car Rental System</title>
    <link rel="stylesheet" href="../assets/css/main.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .dashboard-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: var(--spacing-2xl);
        }
        
        .dashboard-header h1 {
            margin: 0;
        }
        
        .quick-actions {
            display: flex;
            gap: var(--spacing-sm);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: var(--spacing-lg);
            margin-bottom: var(--spacing-2xl);
        }
        
        .stat-card {
            background: white;
            padding: var(--spacing-lg);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--gray-200);
        }
        
        .stat-card h3 {
            font-size: var(--text-sm);
            color: var(--gray-600);
            margin-bottom: var(--spacing-sm);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .stat-value {
            font-size: var(--text-3xl);
            font-weight: 700;
            color: var(--gray-900);
            margin-bottom: var(--spacing-xs);
        }
        
        .stat-change {
            font-size: var(--text-sm);
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: var(--spacing-xs);
        }
        
        .stat-change.positive {
            color: var(--success-color);
        }
        
        .stat-change.negative {
            color: var(--danger-color);
        }
        
        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: var(--spacing-lg);
        }
        
        @media (min-width: 1024px) {
            .dashboard-grid {
                grid-template-columns: 2fr 1fr;
            }
        }
        
        .chart-container {
            background: white;
            padding: var(--spacing-lg);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--gray-200);
            height: 400px;
        }
        
        .recent-activities {
            background: white;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--gray-200);
        }
        
        .activities-header {
            padding: var(--spacing-lg);
            border-bottom: 1px solid var(--gray-200);
            background-color: var(--gray-50);
        }
        
        .activities-list {
            max-height: 400px;
            overflow-y: auto;
        }
        
        .activity-item {
            padding: var(--spacing-md) var(--spacing-lg);
            border-bottom: 1px solid var(--gray-100);
            display: flex;
            align-items: center;
            gap: var(--spacing-sm);
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: var(--text-sm);
            font-weight: 600;
            flex-shrink: 0;
        }
        
        .activity-icon.booking {
            background-color: #dbeafe;
            color: #1e40af;
        }
        
        .activity-icon.user {
            background-color: #dcfce7;
            color: #166534;
        }
        
        .activity-icon.car {
            background-color: #fef3c7;
            color: #d97706;
        }
        
        .activity-content {
            flex: 1;
        }
        
        .activity-title {
            font-weight: 500;
            margin-bottom: var(--spacing-xs);
        }
        
        .activity-time {
            font-size: var(--text-xs);
            color: var(--gray-500);
        }
        
        .alerts-section {
            background: #fef3c7;
            border: 1px solid #fed7aa;
            border-radius: var(--radius-lg);
            padding: var(--spacing-lg);
            margin-bottom: var(--spacing-lg);
        }
        
        .alerts-header {
            display: flex;
            align-items: center;
            gap: var(--spacing-sm);
            margin-bottom: var(--spacing-sm);
        }
        
        .alerts-header h3 {
            margin: 0;
            color: #d97706;
        }
        
        .alert-item {
            display: flex;
            align-items: center;
            gap: var(--spacing-sm);
            margin-bottom: var(--spacing-xs);
        }
        
        .alert-item:last-child {
            margin-bottom: 0;
        }
        
        .alert-icon {
            color: #d97706;
        }
        
        .empty-state {
            text-align: center;
            padding: var(--spacing-2xl);
            color: var(--gray-500);
        }
        
        .empty-state svg {
            width: 48px;
            height: 48px;
            margin: 0 auto var(--spacing-md);
            opacity: 0.5;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    <?php include 'includes/sidebar.php'; ?>
    
    <main class="main">
        <div class="dashboard-header">
            <h1>Dashboard</h1>
            <div class="quick-actions">
                <a href="bookings/new.php" class="btn btn-primary">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 5v14M5 12h14"/>
                    </svg>
                    New Booking
                </a>
                <a href="cars/new.php" class="btn btn-outline">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/>
                        <polyline points="14,2 14,8 20,8"/>
                    </svg>
                    Add Car
                </a>
            </div>
        </div>
        
        <?php if (!empty($maintenanceAlerts)): ?>
            <div class="alerts-section">
                <div class="alerts-header">
                    <svg class="alert-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                        <line x1="12" y1="9" x2="12" y2="13"/>
                        <line x1="12" y1="17" x2="12.01" y2="17"/>
                    </svg>
                    <h3>Maintenance Alerts</h3>
                </div>
                <?php foreach ($maintenanceAlerts as $alert): ?>
                    <div class="alert-item">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"/>
                            <line x1="12" y1="8" x2="12" y2="12"/>
                            <line x1="12" y1="16" x2="12.01" y2="16"/>
                        </svg>
                        <span>
                            <strong><?= htmlspecialchars($alert['make'] . ' ' . $alert['model']) ?></strong> 
                            (<?= htmlspecialchars($alert['license_plate']) ?>) needs maintenance
                            <?php if ($alert['next_service_date']): ?>
                                due on <?= formatDate($alert['next_service_date']) ?>
                            <?php endif; ?>
                        </span>
                        <a href="cars/view.php?id=<?= $alert['id'] ?>" class="btn btn-sm btn-outline">View</a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Revenue</h3>
                <div class="stat-value"><?= formatCurrency($bookingStats['revenue']) ?></div>
                <div class="stat-change positive">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="m7 11 5-5 5 5"/>
                        <path d="M11 13h4"/>
                    </svg>
                    +12% from last month
                </div>
            </div>
            
            <div class="stat-card">
                <h3>Active Bookings</h3>
                <div class="stat-value"><?= $todayBookings['active'] ?></div>
                <div class="stat-change positive">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="m7 11 5-5 5 5"/>
                        <path d="M11 13h4"/>
                    </svg>
                    <?= $todayBookings['confirmed'] ?> confirmed for today
                </div>
            </div>
            
            <div class="stat-card">
                <h3>Available Cars</h3>
                <div class="stat-value"><?= $carStats['by_status']['available'] ?? 0 ?></div>
                <div class="stat-change">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                        <polyline points="9,22 9,12 15,12 15,22"/>
                    </svg>
                    of <?= $carStats['total'] ?> total cars
                </div>
            </div>
            
            <div class="stat-card">
                <h3>Total Customers</h3>
                <div class="stat-value"><?= $userStats['by_role']['customer'] ?? 0 ?></div>
                <div class="stat-change positive">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="m7 11 5-5 5 5"/>
                        <path d="M11 13h4"/>
                    </svg>
                    <?= $userStats['recent'] ?> new this month
                </div>
            </div>
        </div>
        
        <div class="dashboard-grid">
            <!-- Revenue Chart -->
            <div class="chart-container">
                <h3 style="margin-bottom: var(--spacing-lg);">Monthly Revenue</h3>
                <canvas id="revenueChart"></canvas>
            </div>
            
            <!-- Recent Activities -->
            <div class="recent-activities">
                <div class="activities-header">
                    <h3>Recent Activities</h3>
                </div>
                <div class="activities-list">
                    <?php if (empty($recentBookings) && empty($recentUsers)): ?>
                        <div class="empty-state">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                                <path d="M9 12l2 2 4-4"/>
                                <circle cx="12" cy="12" r="10"/>
                            </svg>
                            <p>No recent activities</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recentBookings as $booking): ?>
                            <div class="activity-item">
                                <div class="activity-icon booking">BK</div>
                                <div class="activity-content">
                                    <div class="activity-title">
                                        New booking: <?= htmlspecialchars($booking['first_name'] . ' ' . $booking['last_name']) ?>
                                    </div>
                                    <div class="activity-time">
                                        <?= htmlspecialchars($booking['make'] . ' ' . $booking['model']) ?> • 
                                        <?= formatDateTime($booking['created_at']) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        
                        <?php foreach ($recentUsers as $user): ?>
                            <div class="activity-item">
                                <div class="activity-icon user">U</div>
                                <div class="activity-content">
                                    <div class="activity-title">
                                        New user registered: <?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?>
                                    </div>
                                    <div class="activity-time">
                                        <?= ucfirst($user['role']) ?> • <?= formatDateTime($user['created_at']) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
    
    <script>
        // Revenue Chart
        const revenueData = <?= json_encode($monthlyRevenue) ?>;
        const ctx = document.getElementById('revenueChart').getContext('2d');
        
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: revenueData.map(item => {
                    const date = new Date(item.month + '-01');
                    return date.toLocaleDateString('en-US', { month: 'short', year: 'numeric' });
                }),
                datasets: [{
                    label: 'Revenue',
                    data: revenueData.map(item => parseFloat(item.revenue)),
                    borderColor: '#4f46e5',
                    backgroundColor: 'rgba(79, 70, 229, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '₱' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
        
        // Auto-refresh dashboard every 5 minutes
        setTimeout(function() {
            window.location.reload();
        }, 300000);
    </script>
</body>
</html>