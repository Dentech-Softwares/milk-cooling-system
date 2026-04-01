<?php
session_start();
require_once '../includes/config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../auth/login.php');
}

$business_name = getSetting('business_name');
$default_price = getSetting('default_price_per_liter');
$page_title = 'Settings';
$page_subtitle = 'Configure system preferences';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_settings'])) {
        $new_business_name = trim($_POST['business_name'] ?? '');
        $new_default_price = $_POST['default_price'] ?? '';
        
        if (empty($new_business_name) || empty($new_default_price)) {
            $error = 'Please fill in all fields';
        } else {
            $name_stmt = $conn->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = 'business_name'");
            $name_stmt->bind_param("s", $new_business_name);
            $name_stmt->execute();
            
            $price_stmt = $conn->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = 'default_price_per_liter'");
            $price_stmt->bind_param("s", $new_default_price);
            $price_stmt->execute();
            
            $success = 'Settings updated successfully!';
            $business_name = $new_business_name;
            $default_price = $new_default_price;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - <?php echo htmlspecialchars($business_name); ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
    <div class="app-container">
        <?php include 'sidebar.php'; ?>
        
        <div class="main-wrapper">
            <?php include 'header.php'; ?>
            
            <main class="main-content">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>
                
                <!-- Business Settings -->
                <div class="card">
                    <div class="card-header">
                        <h2>Business Settings</h2>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="" style="max-width: 500px;">
                            <div class="form-group">
                                <label for="business_name">Business Name</label>
                                <input type="text" id="business_name" name="business_name" class="form-control" value="<?php echo htmlspecialchars($business_name); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="default_price">Default Price Per Liter (KES)</label>
                                <input type="number" id="default_price" name="default_price" class="form-control" step="0.01" min="0.01" value="<?php echo htmlspecialchars($default_price); ?>" required>
                                <small style="color: var(--text-muted);">This price will be pre-filled when recording milk deliveries</small>
                            </div>
                            
                            <button type="submit" name="update_settings" class="btn btn-primary">Save Settings</button>
                        </form>
                    </div>
                </div>
                
                <!-- System Info -->
                <div class="card">
                    <div class="card-header">
                        <h2>System Information</h2>
                    </div>
                    <div class="card-body">
                        <div style="color: var(--text-muted); line-height: 2;">
                            <p><strong>System:</strong> Smart Dairy Milk Cooling System</p>
                            <p><strong>Version:</strong> 1.0.0</p>
                            <p><strong>Database:</strong> MySQL</p>
                            <p><strong>PHP Version:</strong> <?php echo phpversion(); ?></p>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <script src="../assets/js/main.js"></script>
</body>
</html>