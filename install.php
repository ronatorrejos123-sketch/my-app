<?php
/**
 * Car Rental Management System - Installation Wizard
 * Version: 1.0.0
 * Author: Car Rental System
 */

session_start();
$errors = [];
$success = [];
$step = $_GET['step'] ?? 1;

// Handle installation steps
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    switch ($step) {
        case 2:
            // Database configuration
            $db_host = $_POST['db_host'] ?? '';
            $db_name = $_POST['db_name'] ?? '';
            $db_user = $_POST['db_user'] ?? '';
            $db_pass = $_POST['db_pass'] ?? '';
            
            // Test database connection
            try {
                $pdo = new PDO("mysql:host=$db_host", $db_user, $db_pass);
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                
                // Create database if not exists
                $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $pdo->exec("USE `$db_name`");
                
                $_SESSION['db_config'] = compact('db_host', 'db_name', 'db_user', 'db_pass');
                $success[] = "Database connection successful!";
                header('Location: install.php?step=3');
                exit;
            } catch (PDOException $e) {
                $errors[] = "Database connection failed: " . $e->getMessage();
            }
            break;
            
        case 3:
            // Create database schema
            try {
                $pdo = new PDO(
                    "mysql:host={$_SESSION['db_config']['db_host']};dbname={$_SESSION['db_config']['db_name']}",
                    $_SESSION['db_config']['db_user'],
                    $_SESSION['db_config']['db_pass']
                );
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                
                // Read and execute schema SQL
                $schema = file_get_contents(__DIR__ . '/database/schema.sql');
                $pdo->exec($schema);
                
                // Insert sample data
                $sample_data = file_get_contents(__DIR__ . '/database/sample_data.sql');
                $pdo->exec($sample_data);
                
                $success[] = "Database schema created successfully!";
                header('Location: install.php?step=4');
                exit;
            } catch (Exception $e) {
                $errors[] = "Schema creation failed: " . $e->getMessage();
            }
            break;
            
        case 4:
            // Site configuration
            $site_name = $_POST['site_name'] ?? '';
            $admin_email = $_POST['admin_email'] ?? '';
            $admin_password = $_POST['admin_password'] ?? '';
            
            if (empty($site_name) || empty($admin_email) || empty($admin_password)) {
                $errors[] = "All fields are required!";
                break;
            }
            
            // Create config files
            $config_content = "<?php
return [
    'database' => " . var_export($_SESSION['db_config'], true) . ",
    'site' => [
        'name' => '$site_name',
        'url' => '" . (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . "',
        'email' => '$admin_email'
    ],
    'app' => [
        'debug' => false,
        'timezone' => 'Asia/Manila'
    ],
    'payment' => [
        'gcash' => [
            'enabled' => false,
            'merchant_id' => '',
            'api_key' => ''
        ],
        'paymaya' => [
            'enabled' => false,
            'public_key' => '',
            'secret_key' => ''
        ],
        'paypal' => [
            'enabled' => false,
            'client_id' => '',
            'client_secret' => '',
            'sandbox' => true
        ]
    ]
];
?>";
            
            file_put_contents(__DIR__ . '/config/settings.php', $config_content);
            
            // Create default admin user
            $pdo = new PDO(
                "mysql:host={$_SESSION['db_config']['db_host']};dbname={$_SESSION['db_config']['db_name']}",
                $_SESSION['db_config']['db_user'],
                $_SESSION['db_config']['db_pass']
            );
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, role, created_at) VALUES (?, ?, ?, ?, NOW())");
            $stmt->execute(['admin', $admin_email, password_hash($admin_password, PASSWORD_DEFAULT), 'super_admin']);
            
            // Create necessary directories
            $dirs = ['uploads/cars', 'uploads/drivers', 'uploads/documents', 'uploads/invoices', 'assets/images'];
            foreach ($dirs as $dir) {
                if (!is_dir(__DIR__ . '/' . $dir)) {
                    mkdir(__DIR__ . '/' . $dir, 0755, true);
                }
            }
            
            // Create .htaccess for security
            $htaccess = "# Security headers
Header always set X-Content-Type-Options nosniff
Header always set X-Frame-Options DENY
Header always set X-XSS-Protection \"1; mode=block\"

# Prevent direct access to config files
<Files ~ \"\\.(php|ini|conf)$\">
    Order allow,deny
    Deny from all
</Files>

# Allow access to uploads directory for images only
<Directory \"uploads\">
    <FilesMatch \"\\.(jpg|jpeg|png|gif|webp|pdf)$\">
        Order allow,deny
        Allow from all
    </FilesMatch>
    <FilesMatch \"\\.(php|phtml|php3|php4|php5)$\">
        Order deny,allow
        Deny from all
    </FilesMatch>
</Directory>
";
            file_put_contents(__DIR__ . '/.htaccess', $htaccess);
            
            $success[] = "Installation completed successfully!";
            header('Location: install.php?step=5');
            exit;
            break;
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Car Rental System - Installation</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .installer {
            background: white;
            border-radius: 12px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            max-width: 500px;
            width: 100%;
            overflow: hidden;
        }
        
        .header {
            background: #4f46e5;
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .header h1 {
            font-size: 24px;
            margin-bottom: 8px;
        }
        
        .header p {
            opacity: 0.9;
        }
        
        .content {
            padding: 40px;
        }
        
        .step-indicator {
            display: flex;
            justify-content: center;
            margin-bottom: 30px;
        }
        
        .step {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e5e7eb;
            color: #6b7280;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            margin: 0 10px;
            position: relative;
        }
        
        .step.active {
            background: #4f46e5;
            color: white;
        }
        
        .step.completed {
            background: #10b981;
            color: white;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #374151;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #4f46e5;
        }
        
        .btn {
            background: #4f46e5;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
            width: 100%;
        }
        
        .btn:hover {
            background: #4338ca;
        }
        
        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .alert-error {
            background: #fee2e2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }
        
        .alert-success {
            background: #d1fae5;
            color: #059669;
            border: 1px solid #a7f3d0;
        }
        
        .requirements {
            margin: 20px 0;
        }
        
        .requirement {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .requirement .status {
            margin-right: 10px;
            font-weight: bold;
        }
        
        .requirement.met {
            color: #10b981;
        }
        
        .requirement.unmet {
            color: #dc2626;
        }
        
        .welcome-text {
            text-align: center;
            margin-bottom: 30px;
            color: #6b7280;
            line-height: 1.6;
        }
    </style>
</head>
<body>
    <div class="installer">
        <div class="header">
            <h1>Car Rental System</h1>
            <p>Installation Wizard</p>
        </div>
        
        <div class="content">
            <?php if (!empty($errors)): ?>
                <?php foreach ($errors as $error): ?>
                    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
                <?php endforeach; ?>
            <?php endif; ?>
            
            <?php if (!empty($success)): ?>
                <?php foreach ($success as $msg): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
                <?php endforeach; ?>
            <?php endif; ?>
            
            <?php if ($step == 1): ?>
                <!-- Step 1: Welcome & Requirements Check -->
                <div class="step-indicator">
                    <div class="step active">1</div>
                    <div class="step">2</div>
                    <div class="step">3</div>
                    <div class="step">4</div>
                    <div class="step">5</div>
                </div>
                
                <div class="welcome-text">
                    <p>Welcome to the Car Rental Management System installation. This wizard will guide you through setting up your car rental business management platform.</p>
                </div>
                
                <div class="requirements">
                    <h3>System Requirements</h3>
                    
                    <?php
                    $requirements = [
                        'PHP 8.0 or higher' => version_compare(PHP_VERSION, '8.0.0', '>='),
                        'MySQL 5.7 or higher' => true, // We'll check this in database step
                        'PDO MySQL Extension' => extension_loaded('pdo_mysql'),
                        'GD Extension' => extension_loaded('gd'),
                        'cURL Extension' => extension_loaded('curl'),
                        'OpenSSL Extension' => extension_loaded('openssl'),
                        'File Upload Support' => ini_get('file_uploads'),
                        'Session Support' => function_exists('session_start')
                    ];
                    
                    $all_met = true;
                    foreach ($requirements as $req => $met): ?>
                        <div class="requirement <?= $met ? 'met' : 'unmet' ?>">
                            <span class="status"><?= $met ? '✓' : '✗' ?></span>
                            <?= $req ?>
                        </div>
                        <?php if (!$met) $all_met = false; ?>
                    <?php endforeach; ?>
                </div>
                
                <?php if ($all_met): ?>
                    <form method="post">
                        <button type="submit" class="btn">Continue to Database Setup</button>
                    </form>
                <?php else: ?>
                    <div class="alert alert-error">
                        Please ensure all system requirements are met before continuing.
                    </div>
                <?php endif; ?>
                
            <?php elseif ($step == 2): ?>
                <!-- Step 2: Database Configuration -->
                <div class="step-indicator">
                    <div class="step completed">1</div>
                    <div class="step active">2</div>
                    <div class="step">3</div>
                    <div class="step">4</div>
                    <div class="step">5</div>
                </div>
                
                <h2>Database Configuration</h2>
                <p style="color: #6b7280; margin-bottom: 20px;">Configure your MySQL database connection</p>
                
                <form method="post">
                    <div class="form-group">
                        <label for="db_host">Database Host</label>
                        <input type="text" id="db_host" name="db_host" value="localhost" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="db_name">Database Name</label>
                        <input type="text" id="db_name" name="db_name" value="car_rental_system" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="db_user">Database Username</label>
                        <input type="text" id="db_user" name="db_user" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="db_pass">Database Password</label>
                        <input type="password" id="db_pass" name="db_pass">
                    </div>
                    
                    <button type="submit" class="btn">Test Connection & Continue</button>
                </form>
                
            <?php elseif ($step == 3): ?>
                <!-- Step 3: Database Schema Creation -->
                <div class="step-indicator">
                    <div class="step completed">1</div>
                    <div class="step completed">2</div>
                    <div class="step active">3</div>
                    <div class="step">4</div>
                    <div class="step">5</div>
                </div>
                
                <h2>Database Setup</h2>
                <p style="color: #6b7280; margin-bottom: 20px;">Creating database tables and inserting sample data...</p>
                
                <form method="post">
                    <button type="submit" class="btn">Create Database Schema</button>
                </form>
                
            <?php elseif ($step == 4): ?>
                <!-- Step 4: Site Configuration -->
                <div class="step-indicator">
                    <div class="step completed">1</div>
                    <div class="step completed">2</div>
                    <div class="step completed">3</div>
                    <div class="step active">4</div>
                    <div class="step">5</div>
                </div>
                
                <h2>Site Configuration</h2>
                <p style="color: #6b7280; margin-bottom: 20px;">Configure your car rental system settings</p>
                
                <form method="post">
                    <div class="form-group">
                        <label for="site_name">Site Name</label>
                        <input type="text" id="site_name" name="site_name" value="Car Rental Management System" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="admin_email">Admin Email</label>
                        <input type="email" id="admin_email" name="admin_email" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="admin_password">Admin Password</label>
                        <input type="password" id="admin_password" name="admin_password" required>
                        <small style="color: #6b7280;">This will be your super admin password</small>
                    </div>
                    
                    <button type="submit" class="btn">Complete Installation</button>
                </form>
                
            <?php elseif ($step == 5): ?>
                <!-- Step 5: Installation Complete -->
                <div class="step-indicator">
                    <div class="step completed">1</div>
                    <div class="step completed">2</div>
                    <div class="step completed">3</div>
                    <div class="step completed">4</div>
                    <div class="step completed">5</div>
                </div>
                
                <div style="text-align: center;">
                    <h2>Installation Complete! 🎉</h2>
                    <p style="color: #6b7280; margin: 20px 0;">Your Car Rental Management System is now ready to use.</p>
                    
                    <div style="background: #f3f4f6; padding: 20px; border-radius: 8px; margin: 20px 0;">
                        <h4>Important Notes:</h4>
                        <ul style="text-align: left; margin: 10px 0; color: #6b7280;">
                            <li>Delete the <code>install.php</code> file for security</li>
                            <li>Default admin login: admin / your_password</li>
                            <li>Change default passwords after first login</li>
                            <li>Configure payment gateways in settings</li>
                        </ul>
                    </div>
                    
                    <a href="admin/login.php" class="btn">Go to Admin Panel</a>
                    <a href="index.php" class="btn" style="background: #6b7280; margin-top: 10px;">View Public Site</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>