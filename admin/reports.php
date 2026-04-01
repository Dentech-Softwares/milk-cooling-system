<?php
session_start();
require_once '../includes/config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../auth/login.php');
}

$business_name = getSetting('business_name');
$page_title = 'Reports';
$page_subtitle = 'Generate and view reports';

$report_type = $_GET['type'] ?? 'daily';

$start_date_input = $_GET['start_date'] ?? '';
$end_date_input = $_GET['end_date'] ?? '';

if (!empty($start_date_input)) {
    $start_date = $start_date_input;
} else {
    $start_date = date('Y-m-d');
    $end_date = date('Y-m-d');
}

if (!empty($end_date_input)) {
    $end_date = $end_date_input;
} elseif ($report_type === 'monthly') {
    $end_date = date('Y-m-d');
} else {
    $end_date = $start_date;
}

$farmer_id = $_GET['farmer_id'] ?? '';

$farmer_stmt = $conn->prepare("SELECT id, name FROM farmers ORDER BY name");
$farmer_stmt->execute();
$farmers = $farmer_stmt->get_result();

if ($report_type === 'daily') {
    $sql = "SELECT mr.*, f.name as farmer_name, f.phone as farmer_phone
            FROM milk_records mr
            JOIN farmers f ON mr.farmer_id = f.id
            WHERE DATE(mr.collection_date) = ?
            ORDER BY mr.collection_date ASC";
    $params = [$start_date];
    $types = "s";
} elseif ($report_type === 'monthly') {
    $sql = "SELECT mr.*, f.name as farmer_name, f.phone as farmer_phone
            FROM milk_records mr
            JOIN farmers f ON mr.farmer_id = f.id
            WHERE DATE(mr.collection_date) BETWEEN ? AND ?
            ORDER BY mr.collection_date ASC";
    $params = [$start_date, $end_date];
    $types = "ss";
} elseif ($report_type === 'farmer') {
    $sql = "SELECT mr.*, f.name as farmer_name, f.phone as farmer_phone
            FROM milk_records mr
            JOIN farmers f ON mr.farmer_id = f.id
            WHERE mr.farmer_id = ?
            ORDER BY mr.collection_date DESC";
    $params = [$farmer_id];
    $types = "i";
}

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$records = $stmt->get_result();

if ($report_type === 'daily' || $report_type === 'monthly') {
    $sum_sql = "SELECT COALESCE(SUM(liters), 0) as total_liters, COALESCE(SUM(total_amount), 0) as total_amount, COUNT(DISTINCT farmer_id) as total_farmers FROM milk_records WHERE DATE(collection_date) " . ($report_type === 'daily' ? '= ?' : 'BETWEEN ? AND ?');
    $sum_stmt = $conn->prepare($sum_sql);
    $sum_stmt->bind_param($types, ...$params);
    $sum_stmt->execute();
    $sum_result = $sum_stmt->get_result()->fetch_assoc();
    $total_liters = $sum_result['total_liters'];
    $total_amount = $sum_result['total_amount'];
    $unique_farmers = $sum_result['total_farmers'];
} else {
    $total_liters = 0;
    $total_amount = 0;
    $unique_farmers = 0;
    while ($r = $records->fetch_assoc()) {
        $total_liters += $r['liters'];
        $total_amount += $r['total_amount'];
        $unique_farmers++;
    }
    $records->data_seek(0);
}

$total_paid = 0;
if ($report_type !== 'farmer') {
    $payments_sql = "SELECT COALESCE(SUM(amount), 0) as total_paid FROM payments WHERE payment_status = 'paid'";
    if ($report_type === 'daily') {
        $payments_sql .= " AND DATE(payment_date) = ?";
        $p_params = [$start_date];
        $p_types = "s";
    } elseif ($report_type === 'monthly') {
        $payments_sql .= " AND DATE(payment_date) BETWEEN ? AND ?";
        $p_params = [$start_date, $end_date];
        $p_types = "ss";
    }
    $payments_stmt = $conn->prepare($payments_sql);
    if (!empty($p_params)) {
        $payments_stmt->bind_param($p_types, ...$p_params);
    }
    $payments_stmt->execute();
    $total_paid = $payments_stmt->get_result()->fetch_assoc()['total_paid'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - <?php echo htmlspecialchars($business_name); ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
    <div class="app-container">
        <?php include 'sidebar.php'; ?>
        
        <div class="main-wrapper">
            <?php include 'header.php'; ?>
            
            <main class="main-content">
                <!-- Report Filter -->
                <div class="card">
                    <div class="card-header">
                        <h2>Generate Report</h2>
                    </div>
                    <div class="card-body">
                        <form method="GET" action="" class="filter-group" id="reportForm">
                            <input type="hidden" name="type" value="<?php echo htmlspecialchars($report_type); ?>">
                            <input type="hidden" name="start_date" value="<?php echo htmlspecialchars($start_date); ?>">
                            <input type="hidden" name="end_date" value="<?php echo htmlspecialchars($end_date); ?>">
                            <input type="hidden" name="farmer_id" value="<?php echo htmlspecialchars($farmer_id); ?>">
                            <select name="type" id="report_type" class="form-control" onchange="document.querySelector('input[name=\'type\']').value = this.value; toggleFields(); this.form.submit()" style="min-width: 160px;">
                                <option value="daily" <?php echo $report_type === 'daily' ? 'selected' : ''; ?>>Daily Report</option>
                                <option value="monthly" <?php echo $report_type === 'monthly' ? 'selected' : ''; ?>>Monthly Report</option>
                                <option value="farmer" <?php echo $report_type === 'farmer' ? 'selected' : ''; ?>>Farmer Statement</option>
                            </select>
                            
                            <div id="single_date">
                                <input type="date" id="start_date_visible" value="<?php echo htmlspecialchars($start_date); ?>" class="form-control" onchange="document.querySelector('input[name=\'start_date\']').value = this.value; this.form.submit()">
                            </div>
                            
                            <div id="date_range" style="display: none;">
                                <input type="date" id="start_date_range" value="<?php echo htmlspecialchars($start_date); ?>" class="form-control" onchange="document.querySelector('input[name=\'start_date\']').value = this.value; this.form.submit()">
                                <input type="date" id="end_date_range" value="<?php echo htmlspecialchars($end_date); ?>" class="form-control" onchange="document.querySelector('input[name=\'end_date\']').value = this.value; this.form.submit()">
                            </div>
                            
                            <div id="farmer_select" style="display: none;">
                                <select name="farmer_id_select" class="form-control" onchange="document.querySelector('input[name=\'farmer_id\']').value = this.value; this.form.submit()">
                                    <option value="">Select Farmer</option>
                                    <?php 
                                    $farmers->data_seek(0);
                                    while ($f = $farmers->fetch_assoc()): ?>
                                        <option value="<?php echo $f['id']; ?>" <?php echo $farmer_id == $f['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($f['name']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            
                            <a href="reports.php" class="btn btn-secondary">Clear</a>
                        </form>
                    </div>
                </div>
                
                <!-- Stats -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-card-header">
                            <div class="stat-card-icon green">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="3" rx="2"/></svg>
                            </div>
                        </div>
                        <h3>Total Liters</h3>
                        <div class="value"><?php echo number_format($total_liters, 2); ?> L</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-card-header">
                            <div class="stat-card-icon orange">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"/><path d="M12 18V6"/></svg>
                            </div>
                        </div>
                        <h3>Total Amount</h3>
                        <div class="value">KES <?php echo number_format($total_amount, 0); ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-card-header">
                            <div class="stat-card-icon blue">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                            </div>
                        </div>
                        <h3>Farmers</h3>
                        <div class="value"><?php echo $unique_farmers; ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-card-header">
                            <div class="stat-card-icon green">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/></svg>
                            </div>
                        </div>
                        <h3>Total Paid</h3>
                        <div class="value">KES <?php echo number_format($total_paid, 0); ?></div>
                    </div>
                </div>
                
                <!-- Report Details -->
                <div class="card">
                    <div class="card-header">
                        <h2>Milk Collection Details</h2>
                        <button onclick="exportToCSV('milk_report_<?php echo $report_type; ?>.csv')" class="btn btn-secondary btn-sm">Export CSV</button>
                    </div>
                    <div class="card-body" style="padding: 0;">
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
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" style="text-align: center; color: var(--text-muted); padding: 40px;">No records found</td>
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
        function toggleFields() {
            const type = document.getElementById('report_type').value;
            document.getElementById('single_date').style.display = type === 'daily' ? 'block' : 'none';
            document.getElementById('date_range').style.display = type === 'monthly' ? 'block' : 'none';
            document.getElementById('farmer_select').style.display = type === 'farmer' ? 'block' : 'none';
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const type = urlParams.get('type') || 'daily';
            const startDate = urlParams.get('start_date');
            const endDate = urlParams.get('end_date');
            
            document.getElementById('report_type').value = type;
            
            if (startDate) {
                document.getElementById('start_date_visible').value = startDate;
                document.getElementById('start_date_range').value = startDate;
                document.querySelector('input[name="start_date"]').value = startDate;
            }
            if (endDate) {
                document.getElementById('end_date_range').value = endDate;
                document.querySelector('input[name="end_date"]').value = endDate;
            }
            
            toggleFields();
        });
    </script>
</body>
</html>