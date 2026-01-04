<?php
/**
 * Admin Dashboard View
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Admin Panel</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --sidebar-width: 260px;
            --primary-color: #2563eb;
            --secondary-color: #64748b;
            --bg-color: #f8fafc;
        }
        body { font-family: 'Inter', sans-serif; background: var(--bg-color); margin: 0; display: flex; }
        .sidebar { width: var(--sidebar-width); background: #1e293b; color: white; min-height: 100vh; position: fixed; }
        .main-content { margin-left: var(--sidebar-width); flex: 1; padding: 2rem; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1.5rem; margin-bottom: 2rem; }
        .stat-card { background: white; padding: 1.5rem; border-radius: 0.75rem; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .stat-card h3 { margin: 0; color: var(--secondary-color); font-size: 0.875rem; text-transform: uppercase; }
        .stat-card .value { font-size: 1.875rem; font-weight: 700; margin-top: 0.5rem; color: #1e293b; }
        .chart-container { background: white; padding: 1.5rem; border-radius: 0.75rem; margin-top: 2rem; }
        
        /* Mobile Responsiveness */
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); transition: 0.3s; }
            .main-content { margin-left: 0; }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div style="padding: 1.5rem; font-size: 1.25rem; font-weight: bold; border-bottom: 1px solid #334155;">
            CarRental Pro
        </div>
        <nav style="padding: 1rem;">
            <!-- Menu items would go here -->
            <a href="#" style="display: block; padding: 0.75rem; color: white; text-decoration: none;">Dashboard</a>
            <a href="#" style="display: block; padding: 0.75rem; color: #94a3b8; text-decoration: none;">Cars</a>
            <a href="#" style="display: block; padding: 0.75rem; color: #94a3b8; text-decoration: none;">Bookings</a>
        </nav>
    </div>

    <div class="main-content">
        <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
            <h1>Admin Dashboard</h1>
            <div class="user-profile">Admin User</div>
        </header>

        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Revenue</h3>
                <div class="value">₱1,250,400</div>
            </div>
            <div class="stat-card">
                <h3>Active Bookings</h3>
                <div class="value">42</div>
            </div>
            <div class="stat-card">
                <h3>Available Cars</h3>
                <div class="value">15 / 24</div>
            </div>
            <div class="stat-card">
                <h3>Driver Performance</h3>
                <div class="value">4.8 ★</div>
            </div>
        </div>

        <div class="chart-container">
            <h3>Monthly Booking Trends</h3>
            <canvas id="bookingChart"></canvas>
        </div>
    </div>

    <script>
        const ctx = document.getElementById('bookingChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                datasets: [{
                    label: 'Bookings 2024',
                    data: [65, 59, 80, 81, 56, 95],
                    borderColor: '#2563eb',
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });
    </script>
</body>
</html>
