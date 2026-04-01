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
                                <label for="farmer_search">Search Farmer</label>
                                <input type="text" id="farmer_search" class="form-control" placeholder="Start typing to search farmer..." autocomplete="off">
                                <input type="hidden" id="farmer_id" name="farmer_id">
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
                            
                            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 20px;">
                                Record Delivery
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Today's Collections -->
                <div class="card">
                    <div class="card-header" onclick="toggleSection('todayCollections')" style="cursor: pointer;">
                        <h2>Today's Collections <span style="color: var(--text-muted); font-weight: normal; font-size: 14px;">(<?php echo $today_records->num_rows; ?> records)</span></h2>
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" id="todayCollectionsIcon" style="transition: transform 0.3s;"><path d="m6 9 6 6 6-6"/></svg>
                    </div>
                    <div id="todayCollections" style="display: none; padding: 15px;">
                        <?php if ($today_records->num_rows > 0): ?>
                            <?php while ($record = $today_records->fetch_assoc()): ?>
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
                </div>

<script>
function toggleSection(id) {
    var el = document.getElementById(id);
    var icon = document.getElementById(id + 'Icon');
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