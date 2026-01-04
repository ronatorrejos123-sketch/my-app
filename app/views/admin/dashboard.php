<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Admin Panel</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="/assets/css/admin.css">
    <style>
        :root {
            --primary-color: #2563eb;
            --bg-color: #f8fafc;
        }
        body { font-family: 'Inter', sans-serif; background: var(--bg-color); margin: 0; display: flex; }
        .main-content { margin-left: 260px; flex: 1; padding: 2rem; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1.5rem; margin-bottom: 2rem; }
        .stat-card { background: white; padding: 1.5rem; border-radius: 0.75rem; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .stat-card h3 { margin: 0; color: #64748b; font-size: 0.875rem; text-transform: uppercase; }
        .stat-card .value { font-size: 1.875rem; font-weight: 700; margin-top: 0.5rem; color: #1e293b; }
        .chart-container { background: white; padding: 1.5rem; border-radius: 0.75rem; margin-top: 2rem; height: 300px; }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>

    <div class="main-content">
        <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
            <h1>Dashboard Overview</h1>
            <div class="user-profile">Hello, <?php echo htmlspecialchars($_SESSION['full_name']); ?></div>
        </header>

        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Revenue</h3>
                <div class="value">₱<?php echo number_format($totalRevenue ?? 0, 2); ?></div>
            </div>
            <div class="stat-card">
                <h3>Active Bookings</h3>
                <div class="value"><?php echo $activeBookings ?? 0; ?></div>
            </div>
            <div class="stat-card">
                <h3>Available Cars</h3>
                <div class="value"><?php echo $availableCars ?? 0; ?></div>
            </div>
            <div class="stat-card">
                <h3>System Status</h3>
                <div class="value" style="color: #166534; font-size: 1.25rem;">Online</div>
            </div>
        </div>

        <div class="chart-container">
            <canvas id="bookingChart"></canvas>
        </div>
    </div>

    <script>
        const ctx = document.getElementById('bookingChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                datasets: [{
                    label: 'Bookings this Week',
                    data: [12, 19, 3, 5, 2, 3, 7],
                    borderColor: '#2563eb',
                    tension: 0.4,
                    fill: true,
                    backgroundColor: 'rgba(37, 99, 235, 0.1)'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } }
            }
        });
    </script>
</body>
</html>
