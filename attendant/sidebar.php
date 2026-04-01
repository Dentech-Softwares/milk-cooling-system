<?php
$business_name = getSetting('business_name');
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!-- Sidebar Overlay for Mobile -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
    <!-- Brand -->
    <div class="sidebar-brand">
        <div class="sidebar-brand-icon">🥛</div>
        <div class="sidebar-brand-text">
            <h2>Smart Dairy</h2>
            <span><?php echo htmlspecialchars($business_name); ?></span>
        </div>
    </div>
    
    <!-- Menu -->
    <nav class="sidebar-menu">
        <div class="sidebar-section">
            <div class="sidebar-section-title">Menu</div>
            
            <a href="dashboard.php" class="sidebar-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20M2 12h20"/><circle cx="12" cy="12" r="10"/></svg>
                Record Milk
            </a>
        </div>
    </nav>
    
    <!-- Footer -->
    <div class="sidebar-footer">
        <div class="sidebar-time" id="currentTime">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            <span id="timeDisplay">--</span>
        </div>
    </div>
</aside>

<script>
function updateTime() {
    const now = new Date();
    const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    const day = String(now.getDate()).padStart(2, '0');
    const month = months[now.getMonth()];
    const year = now.getFullYear();
    let hours = now.getHours();
    const minutes = String(now.getMinutes()).padStart(2, '0');
    const ampm = hours >= 12 ? 'PM' : 'AM';
    hours = hours % 12;
    hours = hours ? hours : 12;
    document.getElementById('timeDisplay').textContent = day + ' ' + month + ' ' + year + ', ' + hours + ':' + minutes + ' ' + ampm;
}
updateTime();
setInterval(updateTime, 1000);
</script>