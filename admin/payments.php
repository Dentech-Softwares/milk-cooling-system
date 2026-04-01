<?php
session_start();
require_once '../includes/config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../auth/login.php');
}

$business_name = getSetting('business_name');
$page_title = 'Payments';
$page_subtitle = 'Manage farmer payments';

$error = '';
$success = '';

if (isset($_POST['add_payment'])) {
    $farmer_id = $_POST['farmer_id'] ?? '';
    $amount = $_POST['amount'] ?? '';
    $payment_method = $_POST['payment_method'] ?? 'cash';
    $transaction_code = trim($_POST['transaction_code'] ?? '');
    $payment_status = $_POST['payment_status'] ?? 'pending';
    
    if (empty($farmer_id) || empty($amount)) {
        $error = 'Please fill in all required fields';
    } else {
        $payment_date = date('Y-m-d H:i:s');
        
        $insert_stmt = $conn->prepare("INSERT INTO payments (farmer_id, user_id, amount, payment_method, transaction_code, payment_status, payment_date) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $insert_stmt->bind_param("idissss", $farmer_id, $_SESSION['user_id'], $amount, $payment_method, $transaction_code, $payment_status, $payment_date);
        
        if ($insert_stmt->execute()) {
            $success = 'Payment recorded successfully!';
        } else {
            $error = 'Failed to record payment';
        }
    }
}

$farmers_stmt = $conn->prepare("
    SELECT f.*, 
           COALESCE(SUM(mr.total_amount), 0) as total_earned,
           COALESCE(SUM(mr.liters), 0) as total_liters,
           COALESCE(SUM(CASE WHEN pm.payment_status = 'paid' THEN pm.amount ELSE 0 END), 0) as total_paid
    FROM farmers f
    LEFT JOIN milk_records mr ON f.id = mr.farmer_id
    LEFT JOIN payments pm ON f.id = pm.farmer_id
    GROUP BY f.id
    ORDER BY f.name
");
$farmers_stmt->execute();
$farmers = $farmers_stmt->get_result();

$total_earned = 0;
$total_paid = 0;
while ($f = $farmers->fetch_assoc()) {
    $total_earned += $f['total_earned'];
    $total_paid += $f['total_paid'];
}
$total_pending = $total_earned - $total_paid;
$farmers->data_seek(0);

$payments_stmt = $conn->prepare("
    SELECT p.*, f.name as farmer_name, u.name as recorded_by
    FROM payments p
    JOIN farmers f ON p.farmer_id = f.id
    JOIN users u ON p.user_id = u.id
    ORDER BY p.payment_date ASC
    LIMIT 50
");
$payments_stmt->execute();
$payments = $payments_stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments - <?php echo htmlspecialchars($business_name); ?></title>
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
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"/><path d="M12 18V6"/></svg>
                            </div>
                        </div>
                        <h3>Total Earned</h3>
                        <div class="value">KES <?php echo number_format($total_earned, 0); ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-card-header">
                            <div class="stat-card-icon blue">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/></svg>
                            </div>
                        </div>
                        <h3>Total Paid</h3>
                        <div class="value">KES <?php echo number_format($total_paid, 0); ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-card-header">
                            <div class="stat-card-icon orange">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22c5.523 0 10-4.477 10-10S17.523 2 12 2 2 6.477 2 12s4.477 10 10 10z"/><path d="M12 6v6l4 2"/></svg>
                            </div>
                        </div>
                        <h3>Pending</h3>
                        <div class="value">KES <?php echo number_format($total_pending, 0); ?></div>
                    </div>
                </div>
                
                <!-- Farmer Balances -->
                <div class="card">
                    <div class="card-header">
                        <h2>Farmer Balances</h2>
                        <button class="btn btn-primary" onclick="openModal('addPaymentModal')">+ Record Payment</button>
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <div class="table-container">
                            <table>
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Farmer</th>
                                        <th>Total Liters</th>
                                        <th>Total Earned</th>
                                        <th>Paid</th>
                                        <th>Balance</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $farmers->data_seek(0); $num = 1; while ($farmer = $farmers->fetch_assoc()): 
                                        $balance = $farmer['total_earned'] - $farmer['total_paid'];
                                    ?>
                                        <tr>
                                            <td><?php echo $num++; ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($farmer['name']); ?></strong>
                                                <br><small style="color: var(--text-muted);"><?php echo htmlspecialchars($farmer['phone']); ?></small>
                                            </td>
                                            <td><?php echo number_format($farmer['total_liters'], 2); ?> L</td>
                                            <td><strong>KES <?php echo number_format($farmer['total_earned'], 0); ?></strong></td>
                                            <td>KES <?php echo number_format($farmer['total_paid'], 0); ?></td>
                                            <td>
                                                <?php if ($balance > 0): ?>
                                                    <span class="badge badge-warning">KES <?php echo number_format($balance, 0); ?></span>
                                                <?php else: ?>
                                                    <span class="badge badge-success">Settled</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Payments -->
                <div class="card">
                    <div class="card-header">
                        <h2>Recent Payments</h2>
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <div class="table-container">
                            <table>
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Date</th>
                                        <th>Farmer</th>
                                        <th>Amount</th>
                                        <th>Method</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($payments->num_rows > 0): ?>
                                        <?php $num = 1; while ($payment = $payments->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo $num++; ?></td>
                                                <td><?php echo date('d M Y, g:i:s A', strtotime($payment['payment_date'])); ?></td>
                                                <td><strong><?php echo htmlspecialchars($payment['farmer_name']); ?></strong></td>
                                                <td>KES <?php echo number_format($payment['amount'], 0); ?></td>
                                                <td><?php echo ucfirst($payment['payment_method']); ?></td>
                                                <td>
                                                    <span class="badge <?php echo $payment['payment_status'] === 'paid' ? 'badge-success' : 'badge-warning'; ?>">
                                                        <?php echo ucfirst($payment['payment_status']); ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" style="text-align: center; color: var(--text-muted); padding: 40px;">No payments found</td>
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
    
    <!-- Add Payment Modal -->
    <div class="modal-overlay" id="addPaymentModal">
        <div class="modal">
            <div class="modal-header">
                <h2>Record Payment</h2>
                <button class="modal-close" onclick="closeModal('addPaymentModal')">&times;</button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="farmer_id">Select Farmer</label>
                        <select id="farmer_id" name="farmer_id" class="form-control" required>
                            <option value="">-- Select Farmer --</option>
                            <?php 
                            $farmers->data_seek(0);
                            while ($farmer = $farmers->fetch_assoc()): 
                                $balance = $farmer['total_earned'] - $farmer['total_paid'];
                                if ($balance > 0):
                            ?>
                                <option value="<?php echo $farmer['id']; ?>">
                                    <?php echo htmlspecialchars($farmer['name'] . ' - Balance: KES ' . number_format($balance)); ?>
                                </option>
                            <?php endif; endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="amount">Amount (KES)</label>
                        <input type="number" id="amount" name="amount" class="form-control" step="0.01" min="0.01" required>
                    </div>
                    <div class="form-group">
                        <label for="payment_method">Payment Method</label>
                        <select id="payment_method" name="payment_method" class="form-control">
                            <option value="cash">Cash</option>
                            <option value="mpesa">M-Pesa</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="transaction_code">Transaction Code (Optional)</label>
                        <input type="text" id="transaction_code" name="transaction_code" class="form-control" placeholder="M-Pesa transaction code">
                    </div>
                    <div class="form-group">
                        <label for="payment_status">Status</label>
                        <select id="payment_status" name="payment_status" class="form-control">
                            <option value="pending">Pending</option>
                            <option value="paid">Paid</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addPaymentModal')">Cancel</button>
                    <button type="submit" name="add_payment" class="btn btn-primary">Record Payment</button>
                </div>
            </form>
        </div>
    </div>
    
    <script src="../assets/js/main.js"></script>
</body>
</html>