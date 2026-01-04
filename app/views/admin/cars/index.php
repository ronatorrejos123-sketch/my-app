<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Cars | CarRental Pro</title>
    <link rel="stylesheet" href="/assets/css/admin.css">
    <style>
        .table-container { background: white; border-radius: 0.75rem; box-shadow: 0 1px 3px rgba(0,0,0,0.1); overflow: hidden; margin-top: 2rem; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #f8fafc; text-align: left; padding: 1rem; color: #64748b; font-size: 0.875rem; text-transform: uppercase; }
        td { padding: 1rem; border-top: 1px solid #f1f5f9; color: #1e293b; }
        .badge { padding: 0.25rem 0.5rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-warning { background: #fef9c3; color: #854d0e; }
        .btn { padding: 0.5rem 1rem; border-radius: 0.5rem; font-weight: 500; text-decoration: none; display: inline-block; }
        .btn-primary { background: #2563eb; color: white; }
    </style>
</head>
<body style="display: flex; background: #f8fafc; margin: 0;">
    <?php include __DIR__ . '/../../partials/sidebar.php'; ?>

    <main style="flex: 1; padding: 2rem; margin-left: 260px;">
        <header style="display: flex; justify-content: space-between; align-items: center;">
            <h1>Manage Cars</h1>
            <a href="/admin/cars/create.php" class="btn btn-primary">+ Add New Car</a>
        </header>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Car</th>
                        <th>Plate No.</th>
                        <th>Category</th>
                        <th>Rate/Day</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($cars)): ?>
                        <tr><td colspan="6" style="text-align: center; padding: 2rem; color: #94a3b8;">No cars found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($cars as $car): ?>
                            <tr>
                                <td>
                                    <div style="font-weight: 600;"><?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?></div>
                                    <div style="font-size: 0.875rem; color: #64748b;"><?php echo $car['year']; ?></div>
                                </td>
                                <td><code><?php echo htmlspecialchars($car['plate_number']); ?></code></td>
                                <td><?php echo htmlspecialchars($car['category_name'] ?? 'N/A'); ?></td>
                                <td>₱<?php echo number_format($car['daily_rate'], 2); ?></td>
                                <td>
                                    <span class="badge <?php echo $car['status'] === 'Available' ? 'badge-success' : 'badge-warning'; ?>">
                                        <?php echo $car['status']; ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="/admin/cars/edit.php?id=<?php echo $car['id']; ?>" style="color: #2563eb; text-decoration: none; font-size: 0.875rem;">Edit</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>
