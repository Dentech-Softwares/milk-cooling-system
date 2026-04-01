<?php
session_start();
require_once '../includes/config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../auth/login.php');
}

$business_name = getSetting('business_name');
$default_price = getSetting('default_price_per_liter');

$page_title = 'Dashboard';
$page_subtitle = 'Welcome back, ' . htmlspecialchars($_SESSION['name']);

// Today's stats
$today = date('Y-m-d');
$today_start = $today . ' 00:00:00';
$today_end = $today . ' 23:59:59';

$stmt = $conn->prepare("SELECT COALESCE(SUM(liters), 0) as total_liters, COUNT(DISTINCT farmer_id) as total_farmers, COALESCE(SUM(total_amount), 0) as total_amount FROM milk_records WHERE collection_date BETWEEN ? AND ?");
$stmt->bind_param("ss", $today_start, $today_end);
$stmt->execute();
$today_stats = $stmt->get_result()->fetch_assoc();

// Get recent milk records (today only)
$recent_stmt = $conn->prepare("SELECT mr.*, f.name as farmer_name FROM milk_records mr JOIN farmers f ON mr.farmer_id = f.id WHERE mr.collection_date BETWEEN ? AND ? ORDER BY mr.collection_date DESC");
$recent_stmt->bind_param("ss", $today_start, $today_end);
$recent_stmt->execute();
$recent_records = $recent_stmt->get_result();

// Get pending payments
$pending_stmt = $conn->prepare("SELECT SUM(amount) as pending_amount FROM payments WHERE payment_status = 'pending'");
$pending_stmt->execute();
$pending_amount = $pending_stmt->get_result()->fetch_assoc()['pending_amount'] ?? 0;

// Get total farmers count
$farmer_count_stmt = $conn->prepare("SELECT COUNT(*) as total FROM farmers");
$farmer_count_stmt->execute();
$total_farmers = $farmer_count_stmt->get_result()->fetch_assoc()['total'] ?? 0;

// Get yesterday stats for comparison
$yesterday = date('Y-m-d', strtotime('-1 day'));
$yesterday_start = $yesterday . ' 00:00:00';
$yesterday_end = $yesterday . ' 23:59:59';

$yesterday_stmt = $conn->prepare("SELECT COALESCE(SUM(liters), 0) as total_liters FROM milk_records WHERE collection_date BETWEEN ? AND ?");
$yesterday_stmt->bind_param("ss", $yesterday_start, $yesterday_end);
$yesterday_stmt->execute();
$yesterday_stats = $yesterday_stmt->get_result()->fetch_assoc();

$liters_change = $yesterday_stats['total_liters'] > 0 ? (($today_stats['total_liters'] - $yesterday_stats['total_liters']) / $yesterday_stats['total_liters']) * 100 : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo htmlspecialchars($business_name); ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
    <div class="app-container">
        <?php include 'sidebar.php'; ?>
        
        <div class="main-wrapper">
            <?php include 'header.php'; ?>
            
            <main class="main-content">
                <!-- Stats Grid -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-card-header">
                            <div class="stat-card-icon green">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 9h18"/><path d="M3 15h18"/></svg>
                            </div>
                            <div class="stat-card-trend <?php echo $liters_change >= 0 ? 'up' : 'down'; ?>">
                                <?php echo $liters_change >= 0 ? '+' : ''; ?><?php echo number_format($liters_change, 1); ?>%
                            </div>
                        </div>
                        <h3>Today's Collection</h3>
                        <div class="value"><?php echo number_format($today_stats['total_liters'], 2); ?> L</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-card-header">
                            <div class="stat-card-icon blue">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            </div>
                        </div>
                        <h3>Farmers Served</h3>
                        <div class="value"><?php echo $today_stats['total_farmers']; ?></div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-card-header">
                            <div class="stat-card-icon orange">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"/><path d="M12 18V6"/></svg>
                            </div>
                        </div>
                        <h3>Estimated Payout</h3>
                        <div class="value">KES <?php echo number_format($today_stats['total_amount'], 0); ?></div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-card-header">
                            <div class="stat-card-icon red">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/></svg>
                            </div>
                        </div>
                        <h3>Pending Payments</h3>
                        <div class="value">KES <?php echo number_format($pending_amount, 0); ?></div>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="quick-actions">
                    <a href="add_milk.php" class="quick-action-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20M2 12h20"/><circle cx="12" cy="12" r="10"/></svg>
                        <span>Record Milk</span>
                    </a>
                    <a href="farmers.php" class="quick-action-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        <span>Manage Farmers</span>
                    </a>
                    <a href="payments.php" class="quick-action-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"/><path d="M2 10h20"/></svg>
                        <span>Payments</span>
                    </a>
                    <a href="reports.php" class="quick-action-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/></svg>
                        <span>Reports</span>
                    </a>
                </div>
                
                <!-- Today's Collections -->
                <div class="card">
                    <div class="card-header" onclick="toggleCollections()" style="cursor: pointer;">
                        <h2>Today's Collections <span style="color: var(--text-muted); font-weight: normal; font-size: 14px;">(<?php echo $recent_records->num_rows; ?> records)</span></h2>
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" id="collectionsIcon" style="transition: transform 0.3s;"><path d="m6 9 6 6 6-6"/></svg>
                    </div>
                    <div id="collectionsList" style="display: none; padding: 15px;">
                        <?php if ($recent_records->num_rows > 0): ?>
                            <?php while ($record = $recent_records->fetch_assoc()): ?>
                                <div style="padding: 10px; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center;">
                                    <div>
                                        <strong><?php echo htmlspecialchars($record['farmer_name']); ?></strong><br>
                                        <small style="color: var(--text-muted);"><?php echo date('d M Y, g:i:s A', strtotime($record['collection_date'])); ?></small>
                                    </div>
                                    <div style="text-align: right;">
                                        <strong><?php echo number_format($record['liters'], 2); ?> L</strong><br>
                                        <small>KES <?php echo number_format($record['total_amount'], 0); ?></small>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p style="text-align: center; color: var(--text-muted); padding: 20px;">No collections today</p>
                        <?php endif; ?>
                    </div>
                </div>

<script>
function toggleCollections() {
    var el = document.getElementById('collectionsList');
    var icon = document.getElementById('collectionsIcon');
    if (el.style.display === 'none') {
        el.style.display = 'block';
        icon.style.transform = 'rotate(180deg)';
    } else {
        el.style.display = 'none';
        icon.style.transform = 'rotate(0deg)';
    }
}
</script>
            </main>
        </div>
    </div>
    
    <script src="../assets/js/main.js"></script>
</body>
</html>