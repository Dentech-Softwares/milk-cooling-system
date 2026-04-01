<?php
date_default_timezone_set('Africa/Nairobi');
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'milk_cooling_system');
define('BASE_URL', '/milk_system/');

$conn = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

function getSetting($key) {
    global $conn;
    $stmt = $conn->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    $stmt->bind_param("s", $key);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        return $row['setting_value'];
    }
    return null;
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function isAttendant() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'attendant';
}

function redirect($url) {
    if (strpos($url, 'http') === 0) {
        header("Location: $url");
    } elseif ($url[0] === '/') {
        header("Location: $url");
    } else {
        header("Location: /milk_system/$url");
    }
    exit();
}
