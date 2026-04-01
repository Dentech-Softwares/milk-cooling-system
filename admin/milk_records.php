<?php
session_start();
require_once '../includes/config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../auth/login.php');
}

$business_name = getSetting('business_name');
$page_title = 'Milk Records';
$page_subtitle = 'View and manage milk collection records';

$filter_date = $_GET['filter_date'] ?? date('Y-m-d');
$filter_farmer = $_GET['farmer_id'] ?? '';

$sql = "SELECT mr.*, f.name as farmer_name, f.phone as farmer_phone, u.name as recorded_by 
        FROM milk_records mr 
        JOIN farmers f ON mr.farmer_id = f.id 
        JOIN users u ON mr.user_id = u.id 
        WHERE 1=1";

$params = [];
$types = "";

if ($filter_date) {
    $sql .= " AND DATE(mr.collection_date) = ?";
    $params[] = $filter_date;
    $types .= "s";
}

if ($filter_farmer) {
    $sql .= " AND mr.farmer_id = ?";
    $params[] = $filter_farmer;
    $types .= "i";
}

$sql .= " ORDER BY mr.collection_date ASC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$records = $stmt->get_result();

// Get totals
$totals_sql = "SELECT COALESCE(SUM(mr.liters), 0) as total_liters, COALESCE(SUM(mr.total_amount), 0) as total_amount 
               FROM milk_records mr 
               WHERE 1=1";
$totals_params = [];
$totals_types = "";

if ($filter_date) {
    $totals_sql .= " AND DATE(mr.collection_date) = ?";
    $totals_params[] = $filter_date;
    $totals_types .= "s";
}

if ($filter_farmer) {
    $totals_sql .= " AND mr.farmer_id = ?";
    $totals_params[] = $filter_farmer;
    $totals_types .= "i";
}

$totals_stmt = $conn->prepare($totals_sql);
if (!empty($totals_params)) {
    $totals_stmt->bind_param($totals_types, ...$totals_params);
}
$totals_stmt->execute();
$totals = $totals_stmt->get_result()->fetch_assoc();

$farmer_stmt = $conn->prepare("SELECT id, name FROM farmers ORDER BY name");
$farmer_stmt->execute();
$farmers = $farmer_stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Milk Records - <?php echo htmlspecialchars($business_name); ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
    <div class="app-container">
        <?php include 'sidebar.php'; ?>
        
        <div class="main-wrapper">
            <?php include 'header.php'; ?>
            
            <main class="main-content">
                <!-- Stats -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-card-header">
                            <div class="stat-card-icon green">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="3" rx="2"/></svg>
                            </div>
                        </div>
                        <h3>Total Liters</h3>
                        <div class="value"><?php echo number_format($totals['total_liters'], 2); ?> L</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-card-header">
                            <div class="stat-card-icon orange">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"/><path d="M12 18V6"/></svg>
                            </div>
                        </div>
                        <h3>Total Amount</h3>
                        <div class="value">KES <?php echo number_format($totals['total_amount'], 0); ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-card-header">
                            <div class="stat-card-icon blue">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                            </div>
                        </div>
                        <h3>Total Records</h3>
                        <div class="value"><?php echo $records->num_rows; ?></div>
                    </div>
                </div>
                
                <!-- Filters -->
                <div class="card">
                    <div class="card-header">
                        <h2>Filter Records</h2>
                        <a href="add_milk.php" class="btn btn-primary">+ Record New Delivery</a>
                    </div>
                    <div class="card-body">
                        <form method="GET" action="" class="filter-group" id="filterForm">
                            <input type="date" id="filter_date" name="filter_date" class="form-control" value="<?php echo htmlspecialchars($filter_date); ?>" onchange="this.form.submit()">
                            <select name="farmer_id" class="form-control" style="min-width: 200px;" onchange="this.form.submit()">
                                <option value="">All Farmers</option>
                                <?php 
                                $farmers->data_seek(0);
                                while ($farmer = $farmers->fetch_assoc()): ?>
                                    <option value="<?php echo $farmer['id']; ?>" <?php echo $filter_farmer == $farmer['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($farmer['name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                            <a href="milk_records.php" class="btn btn-secondary">Clear</a>
                        </form>
                        
                        <div class="table-container">
                            <table>
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Date & Time</th>
                                        <th>Farmer</th>
                                        <th>Phone</th>
                                        <th>Liters</th>
                                        <th>Price/L</th>
                                        <th>Total</th>
                                        <th>Recorded By</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($records->num_rows > 0): ?>
                                        <?php $num = 1; while ($record = $records->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo $num++; ?></td>
                                                <td><?php echo date('d M Y, g:i:s A', strtotime($record['collection_date'])); ?></td>
                                                <td><strong><?php echo htmlspecialchars($record['farmer_name']); ?></strong></td>
                                                <td><?php echo htmlspecialchars($record['farmer_phone']); ?></td>
                                                <td><?php echo number_format($record['liters'], 2); ?> L</td>
                                                <td>KES <?php echo number_format($record['price_per_liter'], 2); ?></td>
                                                <td><strong>KES <?php echo number_format($record['total_amount'], 0); ?></strong></td>
                                                <td><?php echo htmlspecialchars($record['recorded_by']); ?></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="7" style="text-align: center; color: var(--text-muted); padding: 40px;">No records found</td>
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
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const dateInput = document.getElementById('filter_date');
            dateInput.addEventListener('change', function() {
                console.log('Selected date:', this.value);
            });
        });
    </script>
</body>
</html>