<?php
/**
 * Installation Wizard for Car Rental System
 */
session_start();

$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;
$error = "";
$success = "";

// Simple server requirement check
$requirements = [
    'PHP version >= 8.0' => version_compare(PHP_VERSION, '8.0.0', '>='),
    'PDO Extension' => extension_loaded('pdo'),
    'PDO MySQL Extension' => extension_loaded('pdo_mysql'),
    'Write Permissions (config/)' => is_writable(__DIR__ . '/config'),
    'Write Permissions (uploads/)' => is_writable(__DIR__ . '/uploads'),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 2) {
    $db_host = $_POST['db_host'];
    $db_name = $_POST['db_name'];
    $db_user = $_POST['db_user'];
    $db_pass = $_POST['db_pass'];

    try {
        $pdo = new PDO("mysql:host=$db_host", $db_user, $db_pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        
        // Create Database
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `$db_name` text");

        // Run Schema
        $schema = file_get_contents(__DIR__ . '/documentation/schema.sql');
        $pdo->exec($schema);

        // Insert Sample Data (Simplified for brevity)
        $pdo->exec("INSERT IGNORE INTO categories (name) VALUES ('Economy'), ('Compact'), ('SUV'), ('Premium')");
        
        // Generate config file
        $config_content = "<?php\n"
                        . "define('DB_HOST', '$db_host');\n"
                        . "define('DB_NAME', '$db_name');\n"
                        . "define('DB_USER', '$db_user');\n"
                        . "define('DB_PASS', '$db_pass');\n";
        file_put_contents(__DIR__ . '/config/settings.php', $config_content);

        header("Location: install.php?step=3");
        exit();
    } catch (PDOException $e) {
        $error = "Database Error: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installation Wizard | Car Rental System</title>
    <style>
        :root { --primary: #2563eb; --bg: #f3f4f6; }
        body { font-family: system-ui, -apple-system, sans-serif; background: var(--bg); display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
        .card { background: white; padding: 2rem; border-radius: 0.5rem; box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1); width: 100%; max-width: 500px; }
        .status { padding: 0.5rem; margin: 0.25rem 0; border-radius: 0.25rem; }
        .success { background: #dcfce7; color: #166534; }
        .fail { background: #fee2e2; color: #991b1b; }
        input { width: 100%; padding: 0.5rem; margin: 0.5rem 0; border: 1px solid #d1d5db; border-radius: 0.25rem; box-sizing: border-box; }
        button { background: var(--primary); color: white; border: none; padding: 0.75rem 1rem; border-radius: 0.25rem; cursor: pointer; width: 100%; font-weight: 600; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Car Rental Setup</h1>
        
        <?php if ($step === 1): ?>
            <h2>Step 1: System Requirements</h2>
            <?php foreach ($requirements as $name => $met): ?>
                <div class="status <?php echo $met ? 'success' : 'fail'; ?>">
                    <?php echo $name; ?>: <?php echo $met ? 'OK' : 'MISSING'; ?>
                </div>
            <?php endforeach; ?>
            <br>
            <button onclick="window.location.href='?step=2'">Continue to Database Setup</button>

        <?php elseif ($step === 2): ?>
            <h2>Step 2: Database Configuration</h2>
            <?php if ($error): ?><div class="status fail"><?php echo $error; ?></div><?php endif; ?>
            <form method="POST">
                <input type="text" name="db_host" placeholder="Database Host (e.g. localhost)" required>
                <input type="text" name="db_name" placeholder="Database Name" required>
                <input type="text" name="db_user" placeholder="Database Username" required>
                <input type="password" name="db_pass" placeholder="Database Password">
                <button type="submit">Install Database & Schema</button>
            </form>

        <?php elseif ($step === 3): ?>
            <div class="status success">
                <h2>Installation Successful!</h2>
                <p>The system has been configured and the database is ready.</p>
                <p><strong>Note:</strong> Please delete <code>install.php</code> before going live.</p>
                <button onclick="window.location.href='admin/dashboard.php'">Go to Dashboard</button>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
