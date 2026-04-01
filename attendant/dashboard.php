<?php
session_start();
require_once '../includes/config.php';

if (!isLoggedIn() || !isAttendant()) {
    redirect('../auth/login.php');
}

$business_name = getSetting('business_name');
$default_price = getSetting('default_price_per_liter');
$page_title = 'Record Milk';
$page_subtitle = 'Record new milk delivery';

$error = '';
$success = '';

$today = date('Y-m-d');
$today_start = $today . ' 00:00:00';
$today_end = $today . ' 23:59:59';

$stmt = $conn->prepare("SELECT COALESCE(SUM(liters), 0) as total_liters, COUNT(DISTINCT farmer_id) as total_farmers, COALESCE(SUM(total_amount), 0) as total_amount FROM milk_records WHERE collection_date BETWEEN ? AND ?");
$stmt->bind_param("ss", $today_start, $today_end);
$stmt->execute();
$today_stats = $stmt->get_result()->fetch_assoc();

$recent_stmt = $conn->prepare("SELECT mr.*, f.name as farmer_name, u.name as recorded_by FROM milk_records mr JOIN farmers f ON mr.farmer_id = f.id JOIN users u ON mr.user_id = u.id ORDER BY mr.collection_date DESC LIMIT 10");
$recent_stmt->execute();
$recent_records = $recent_stmt->get_result();

$farmer_stmt = $conn->prepare("SELECT id, name, phone FROM farmers ORDER BY name");
$farmer_stmt->execute();
$farmers = $farmer_stmt->get_result();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['record_milk'])) {
    $farmer_id = $_POST['farmer_id'] ?? '';
    $liters = $_POST['liters'] ?? '';
    $price_per_liter = $_POST['price_per_liter'] ?? '';
    
    if (empty($farmer_id) || empty($liters) || empty($price_per_liter)) {
        $error = 'Please fill in all fields';
    } elseif ($liters <= 0) {
        $error = 'Liters must be greater than 0';
    } else {
        $total_amount = $liters * $price_per_liter;
        $collection_date = date('Y-m-d H:i:s');
        
        $insert_stmt = $conn->prepare("INSERT INTO milk_records (farmer_id, user_id, liters, price_per_liter, total_amount, collection_date) VALUES (?, ?, ?, ?, ?, ?)");
        $insert_stmt->bind_param("idddds", $farmer_id, $_SESSION['user_id'], $liters, $price_per_liter, $total_amount, $collection_date);
        
        if ($insert_stmt->execute()) {
            $success = 'Milk recorded successfully!';
            $stmt->execute();
            $today_stats = $stmt->get_result()->fetch_assoc();
            $recent_stmt->execute();
            $recent_records = $recent_stmt->get_result();
        } else {
            $error = 'Failed to record milk. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Record Milk - <?php echo htmlspecialchars($business_name); ?></title>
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
                
                <!-- Stats -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-card-header">
                            <div class="stat-card-icon green">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="3" rx="2"/></svg>
                            </div>
                        </div>
                        <h3>Today's Collection</h3>
                        <div class="value"><?php echo number_format($today_stats['total_liters'], 2); ?> L</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-card-header">
                            <div class="stat-card-icon blue">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                            </div>
                        </div>
                        <h3>Farmers Served</h3>
                        <div class="value"><?php echo $today_stats['total_farmers']; ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-card-header">
                            <div class="stat-card-icon orange">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"/><path d="M12 18V6"/></svg>
                            </div>
                        </div>
                        <h3>Total Value</h3>
                        <div class="value">KES <?php echo number_format($today_stats['total_amount'], 0); ?></div>
                    </div>
                </div>
                
                <!-- Record Form -->
                <div class="card">
                    <div class="card-header">
                        <h2>New Milk Delivery</h2>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="" style="max-width: 500px;">
                            <div class="form-group">
                                <label for="farmer_id">Select Farmer</label>
                                <select id="farmer_id" name="farmer_id" class="form-control" required>
                                    <option value="">-- Select Farmer --</option>
                                    <?php while ($farmer = $farmers->fetch_assoc()): ?>
                                        <option value="<?php echo $farmer['id']; ?>">
                                            <?php echo htmlspecialchars($farmer['name'] . ' - ' . $farmer['phone']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="liters">Liters Delivered</label>
                                <input type="number" id="liters" name="liters" class="form-control" step="0.01" min="0.01" placeholder="Enter liters" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="price_per_liter">Price Per Liter (KES)</label>
                                <input type="number" id="price_per_liter" name="price_per_liter" class="form-control" step="0.01" min="0.01" value="<?php echo htmlspecialchars($default_price); ?>" required>
                                <small style="color: var(--text-muted);">Default price: KES <?php echo number_format($default_price, 2); ?></small>
                            </div>
                            
                            <div class="form-group">
                                <label>Total Amount</label>
                                <div style="font-size: 28px; font-weight: 700; color: var(--primary);" id="total_display">
                                    KES 0.00
                                </div>
                                <input type="hidden" id="total_amount" name="total_amount" value="0">
                            </div>
                            
                            <button type="submit" name="record_milk" class="btn btn-primary" style="width: 100%; margin-top: 20px;">
                                Record Delivery
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Recent Records -->
                <div class="card">
                    <div class="card-header">
                        <h2>Today's Collections</h2>
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <div class="table-container">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Time</th>
                                        <th>Farmer</th>
                                        <th>Liters</th>
                                        <th>Total</th>
                                        <th>Recorded By</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($recent_records->num_rows > 0): ?>
                                        <?php while ($record = $recent_records->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo date('g:i A', strtotime($record['collection_date'])); ?></td>
                                                <td><?php echo htmlspecialchars($record['farmer_name']); ?></td>
                                                <td><?php echo number_format($record['liters'], 2); ?> L</td>
                                                <td><strong>KES <?php echo number_format($record['total_amount'], 0); ?></strong></td>
                                                <td><small><?php echo htmlspecialchars($record['recorded_by']); ?></small></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" style="text-align: center; color: var(--text-muted); padding: 40px;">No collections today</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <script src="../assets/js/main.js"></script>
</body>
</html>