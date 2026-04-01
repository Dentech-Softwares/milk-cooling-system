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
                                <label for="farmer_search">Search Farmer</label>
                                <input type="text" id="farmer_search" class="form-control" placeholder="Start typing to search farmer..." autocomplete="off">
                                <input type="hidden" id="farmer_id" name="farmer_id" required>
                                <div id="farmer_results" class="search-results" style="display: none;"></div>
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
                                        <small style="color: var(--text-muted);"><?php echo date('d M Y, g:i:s A', strtotime($record['collection_date'])); ?> - <?php echo htmlspecialchars($record['recorded_by']); ?></small>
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
                </div>
            </main>
        </div>
    </div>
    
    <script src="../assets/js/main.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('farmer_search');
            const farmerIdInput = document.getElementById('farmer_id');
            const resultsDiv = document.getElementById('farmer_results');
            let searchTimeout;

            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                const term = this.value.trim();
                
                if (term.length < 2) {
                    resultsDiv.style.display = 'none';
                    resultsDiv.innerHTML = '';
                    return;
                }
                
                searchTimeout = setTimeout(function() {
                    const xhr = new XMLHttpRequest();
                    xhr.open('GET', '../api/search_farmers.php?q=' + encodeURIComponent(term), true);
                    xhr.onreadystatechange = function() {
                        if (xhr.readyState === 4 && xhr.status === 200) {
                            const farmers = JSON.parse(xhr.responseText);
                            if (farmers.length > 0) {
                                let html = '';
                                farmers.forEach(function(farmer) {
                                    html += '<div class="search-result-item" data-id="' + farmer.id + '" data-name="' + farmer.name + '">' +
                                        '<strong>' + farmer.name + '</strong><br><small>' + farmer.phone + '</small>' +
                                        '</div>';
                                });
                                resultsDiv.innerHTML = html;
                                resultsDiv.style.display = 'block';
                                
                                document.querySelectorAll('.search-result-item').forEach(function(item) {
                                    item.addEventListener('click', function() {
                                        searchInput.value = this.getAttribute('data-name');
                                        farmerIdInput.value = this.getAttribute('data-id');
                                        resultsDiv.style.display = 'none';
                                    });
                                });
                            } else {
                                resultsDiv.innerHTML = '<div class="search-result-item">No farmers found</div>';
                                resultsDiv.style.display = 'block';
                            }
                        }
                    };
                    xhr.send();
                }, 200);
            });

            document.addEventListener('click', function(e) {
                if (!searchInput.contains(e.target) && !resultsDiv.contains(e.target)) {
                    resultsDiv.style.display = 'none';
                }
            });
        });
    </script>
</body>
</html>