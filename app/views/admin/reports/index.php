<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics | CarRental Pro</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 2rem; margin-top: 2rem; }
        .card { background: white; padding: 1.5rem; border-radius: 0.75rem; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        h3 { margin-top: 0; color: #1e293b; border-bottom: 1px solid #f1f5f9; padding-bottom: 0.75rem; }
    </style>
</head>
<body style="display: flex; background: #f8fafc; margin: 0; font-family: sans-serif;">
    <?php include __DIR__ . '/../../partials/sidebar.php'; ?>

    <main style="flex: 1; padding: 2rem; margin-left: 260px;">
        <h1>Reports & Analytics</h1>

        <div class="grid">
            <div class="card">
                <h3>Revenue Trends</h3>
                <canvas id="revenueChart"></canvas>
            </div>
            <div class="card">
                <h3>Car Utilization</h3>
                <canvas id="utilizationChart"></canvas>
            </div>
            <div class="card" style="grid-column: span 2;">
                <h3>Top Performing Vehicles</h3>
                <table width="100%" style="border-collapse: collapse; margin-top: 1rem;">
                    <thead>
                        <tr style="text-align: left; color: #64748b; font-size: 0.875rem;">
                            <th style="padding: 1rem;">Vehicle</th>
                            <th style="padding: 1rem; text-align: right;">Total Earnings</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($topCars as $car): ?>
                            <tr style="border-top: 1px solid #f1f5f9;">
                                <td style="padding: 1rem;"><?php echo $car['brand'] . ' ' . $car['model']; ?></td>
                                <td style="padding: 1rem; text-align: right; font-weight: 600;">₱<?php echo number_format($car['earnings'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script>
        // Revenue Chart
        new Chart(document.getElementById('revenueChart'), {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_column($revenue, 'label')); ?>,
                datasets: [{
                    label: 'Monthly Revenue (₱)',
                    data: <?php echo json_encode(array_column($revenue, 'total')); ?>,
                    backgroundColor: '#2563eb'
                }]
            }
        });

        // Utilization Chart
        new Chart(document.getElementById('utilizationChart'), {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode(array_column($utilization, 'status')); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($utilization, 'count')); ?>,
                    backgroundColor: ['#dcfce7', '#fee2e2', '#fef9c3', '#f1f5f9']
                }]
            }
        });
    </script>
</body>
</html>
