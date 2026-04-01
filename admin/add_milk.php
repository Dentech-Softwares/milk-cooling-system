<?php
session_start();
require_once '../includes/config.php';

if (!isLoggedIn()) {
    redirect('../auth/login.php');
}

$business_name = getSetting('business_name');
$default_price = getSetting('default_price_per_liter');

$page_title = 'Record Milk';
$page_subtitle = 'Add new milk delivery';

$error = '';
$success = '';

// Get all farmers for dropdown
$farmer_stmt = $conn->prepare("SELECT id, name, phone FROM farmers ORDER BY name");
$farmer_stmt->execute();
$farmers = $farmer_stmt->get_result();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
                
                <!-- Form Card -->
                <div class="card">
                    <div class="card-header">
                        <h2>New Milk Delivery</h2>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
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
                            
                            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 20px;">
                                Record Delivery
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Today's Collections -->
                <div class="card">
                    <div class="card-header">
                        <h2>Today's Collections</h2>
                        <a href="milk_records.php" class="btn btn-secondary btn-sm">View All</a>
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <?php
                        $today = date('Y-m-d');
                        $today_start = $today . ' 00:00:00';
                        $today_end = $today . ' 23:59:59';
                        
                        $today_stmt = $conn->prepare("SELECT mr.*, f.name as farmer_name, u.name as recorded_by FROM milk_records mr JOIN farmers f ON mr.farmer_id = f.id JOIN users u ON mr.user_id = u.id WHERE mr.collection_date BETWEEN ? AND ? ORDER BY mr.collection_date DESC");
                        $today_stmt->bind_param("ss", $today_start, $today_end);
                        $today_stmt->execute();
                        $today_records = $today_stmt->get_result();
                        ?>
                        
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
                                    <?php if ($today_records->num_rows > 0): ?>
                                        <?php while ($record = $today_records->fetch_assoc()): ?>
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