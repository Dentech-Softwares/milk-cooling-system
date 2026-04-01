<?php
session_start();
require_once '../includes/config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../auth/login.php');
}

$business_name = getSetting('business_name');
$page_title = 'Farmers';
$page_subtitle = 'Manage registered farmers';

$error = '';
$success = '';

// Handle add farmer
if (isset($_POST['add_farmer'])) {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $id_number = trim($_POST['id_number'] ?? '');
    
    if (empty($name) || empty($phone)) {
        $error = 'Name and phone are required';
    } else {
        $check_stmt = $conn->prepare("SELECT id FROM farmers WHERE phone = ?");
        $check_stmt->bind_param("s", $phone);
        $check_stmt->execute();
        
        if ($check_stmt->get_result()->num_rows > 0) {
            $error = 'Farmer with this phone number already exists';
        } else {
            $insert_stmt = $conn->prepare("INSERT INTO farmers (name, phone, id_number) VALUES (?, ?, ?)");
            $insert_stmt->bind_param("sss", $name, $phone, $id_number);
            
            if ($insert_stmt->execute()) {
                $success = 'Farmer added successfully!';
            } else {
                $error = 'Failed to add farmer';
            }
        }
    }
}

// Handle edit farmer
if (isset($_POST['edit_farmer'])) {
    $id = $_POST['id'] ?? '';
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $id_number = trim($_POST['id_number'] ?? '');
    
    $update_stmt = $conn->prepare("UPDATE farmers SET name = ?, phone = ?, id_number = ? WHERE id = ?");
    $update_stmt->bind_param("sssi", $name, $phone, $id_number, $id);
    
    if ($update_stmt->execute()) {
        $success = 'Farmer updated successfully!';
    } else {
        $error = 'Failed to update farmer';
    }
}

// Handle delete farmer
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = $_GET['delete'];
    $delete_stmt = $conn->prepare("DELETE FROM farmers WHERE id = ?");
    $delete_stmt->bind_param("i", $delete_id);
    
    if ($delete_stmt->execute()) {
        $success = 'Farmer deleted successfully!';
    }
}

// Get search query
$search = $_GET['search'] ?? '';

// Get farmers list
if ($search) {
    $search_param = "%$search%";
    $stmt = $conn->prepare("SELECT * FROM farmers WHERE name LIKE ? OR phone LIKE ? ORDER BY name");
    $stmt->bind_param("ss", $search_param, $search_param);
} else {
    $stmt = $conn->prepare("SELECT * FROM farmers ORDER BY name");
}
$stmt->execute();
$farmers = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Farmers - <?php echo htmlspecialchars($business_name); ?></title>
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
                
                <!-- Search & Actions -->
                <div class="card">
                    <div class="card-header">
                        <h2>All Farmers</h2>
                        <button class="btn btn-primary" onclick="openModal('addFarmerModal')">+ Add Farmer</button>
                    </div>
                    <div class="card-body">
                        <div class="search-box" style="max-width: 500px;">
                            <input type="text" id="instantSearch" placeholder="Search by name or phone..." value="<?php echo htmlspecialchars($search); ?>">
                            <?php if ($search): ?>
                                <a href="farmers.php" class="btn btn-outline">Clear</a>
                            <?php endif; ?>
                        </div>
                        
                        <div class="table-container">
                            <table>
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Name</th>
                                        <th>Phone</th>
                                        <th>ID Number</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="farmersTableBody">
                                    <?php if ($farmers->num_rows > 0): ?>
                                        <?php $count = 1; while ($farmer = $farmers->fetch_assoc()): ?>
                                            <tr data-search="<?php echo htmlspecialchars(strtolower($farmer['name'] . ' ' . $farmer['phone'])); ?>">
                                                <td class="row-num"><?php echo $count++; ?></td>
                                                <td><strong><?php echo htmlspecialchars($farmer['name']); ?></strong></td>
                                                <td><?php echo htmlspecialchars($farmer['phone']); ?></td>
                                                <td><?php echo htmlspecialchars($farmer['id_number'] ?: '-'); ?></td>
                                                <td>
                                                    <div class="action-btns">
                                                        <button class="action-btn edit" onclick="editFarmer(<?php echo $farmer['id']; ?>, '<?php echo htmlspecialchars($farmer['name']); ?>', '<?php echo htmlspecialchars($farmer['phone']); ?>', '<?php echo htmlspecialchars($farmer['id_number'] ?? ''); ?>')">
                                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/></svg>
                                                        </button>
                                                        <button class="action-btn delete" onclick="deleteFarmer(<?php echo $farmer['id']; ?>, '<?php echo htmlspecialchars($farmer['name']); ?>')">
                                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" style="text-align: center; color: var(--text-muted); padding: 40px;">No farmers found</td>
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
    
    <!-- Add Farmer Modal -->
    <div class="modal-overlay" id="addFarmerModal">
        <div class="modal">
            <div class="modal-header">
                <h2>Add New Farmer</h2>
                <button class="modal-close" onclick="closeModal('addFarmerModal')">&times;</button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="name">Name</label>
                        <input type="text" id="name" name="name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input type="tel" id="phone" name="phone" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="id_number">ID Number (Optional)</label>
                        <input type="text" id="id_number" name="id_number" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addFarmerModal')">Cancel</button>
                    <button type="submit" name="add_farmer" class="btn btn-primary">Add Farmer</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Edit Farmer Modal -->
    <div class="modal-overlay" id="editFarmerModal">
        <div class="modal">
            <div class="modal-header">
                <h2>Edit Farmer</h2>
                <button class="modal-close" onclick="closeModal('editFarmerModal')">&times;</button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" id="edit_id" name="id">
                    <div class="form-group">
                        <label for="edit_name">Name</label>
                        <input type="text" id="edit_name" name="name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_phone">Phone Number</label>
                        <input type="tel" id="edit_phone" name="phone" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_id_number">ID Number (Optional)</label>
                        <input type="text" id="edit_id_number" name="id_number" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editFarmerModal')">Cancel</button>
                    <button type="submit" name="edit_farmer" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
    
    <script src="../assets/js/main.js"></script>
    <script>
        function editFarmer(id, name, phone, idNumber) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_name').value = name;
            document.getElementById('edit_phone').value = phone;
            document.getElementById('edit_id_number').value = idNumber || '';
            openModal('editFarmerModal');
        }
        
        function deleteFarmer(id, name) {
            if (confirm('Are you sure you want to delete farmer: ' + name + '?')) {
                window.location.href = 'farmers.php?delete=' + id;
            }
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('instantSearch');
            const tableBody = document.getElementById('farmersTableBody');
            const rows = tableBody.querySelectorAll('tr[data-search]');
            
            searchInput.addEventListener('input', function() {
                const searchTerm = this.value.toLowerCase();
                let visibleCount = 0;
                
                rows.forEach(function(row) {
                    const searchData = row.getAttribute('data-search');
                    if (searchTerm === '' || searchData.includes(searchTerm)) {
                        row.style.display = '';
                        visibleCount++;
                        row.querySelector('.row-num').textContent = visibleCount;
                    } else {
                        row.style.display = 'none';
                    }
                });
                
                const noResults = tableBody.querySelector('tr td[colspan="5"]');
                if (noResults) {
                    noResults.textContent = 'No farmers found';
                }
            });
        });
    </script>
</body>
</html>