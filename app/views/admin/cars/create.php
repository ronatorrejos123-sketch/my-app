<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Car | CarRental Pro</title>
    <link rel="stylesheet" href="/assets/css/admin.css">
    <style>
        .form-card { background: white; padding: 2rem; border-radius: 0.75rem; box-shadow: 0 1px 3px rgba(0,0,0,0.1); max-width: 800px; margin-top: 2rem; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; }
        label { display: block; margin-bottom: 0.5rem; font-weight: 500; color: #475569; }
        .btn-submit { background: #2563eb; color: white; border: none; padding: 0.75rem 1.5rem; border-radius: 0.5rem; cursor: pointer; font-weight: 600; }
    </style>
</head>
<body style="display: flex; background: #f8fafc; margin: 0; font-family: sans-serif;">
    <?php include __DIR__ . '/../../partials/sidebar.php'; ?>

    <main style="flex: 1; padding: 2rem; margin-left: 260px;">
        <header>
            <a href="/admin/cars/" style="color: #64748b; text-decoration: none;">← Back to List</a>
            <h1 style="margin-top: 0.5rem;">Add New Vehicle</h1>
        </header>

        <div class="form-card">
            <form action="/admin/cars/create" method="POST" enctype="multipart/form-data">
                <div class="grid-2">
                    <div>
                        <label>Brand</label>
                        <input type="text" name="brand" class="form-control" placeholder="e.g. Toyota" required>
                    </div>
                    <div>
                        <label>Model</label>
                        <input type="text" name="model" class="form-control" placeholder="e.g. Vios" required>
                    </div>
                    <div>
                        <label>Year</label>
                        <input type="number" name="year" class="form-control" value="<?php echo date('Y'); ?>" required>
                    </div>
                    <div>
                        <label>Plate Number</label>
                        <input type="text" name="plate_number" class="form-control" placeholder="ABC-1234" required>
                    </div>
                    <div>
                        <label>Daily Rate (₱)</label>
                        <input type="number" step="0.01" name="daily_rate" class="form-control" required>
                    </div>
                    <div>
                        <label>Category</label>
                        <select name="category_id" class="form-control">
                            <option value="1">Economy</option>
                            <option value="2">SUV</option>
                            <option value="3">Premium</option>
                        </select>
                    </div>
                </div>

                <div style="margin-top: 1.5rem;">
                    <label>Description</label>
                    <textarea name="description" class="form-control" rows="4"></textarea>
                </div>

                <div style="margin-top: 1.5rem;">
                    <label>Vehicle Photo</label>
                    <input type="file" name="image" accept="image/*">
                </div>

                <div style="margin-top: 2rem;">
                    <button type="submit" class="btn-submit">Save Vehicle</button>
                </div>
            </form>
        </div>
    </main>
</body>
</html>
