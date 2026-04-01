<?php
header('Content-Type: application/json');
require_once '../includes/config.php';

$term = $_GET['q'] ?? '';
$term = trim($term);

if (strlen($term) < 2) {
    echo json_encode([]);
    exit;
}

$search_param = "%$term%";
$stmt = $conn->prepare("SELECT id, name, phone FROM farmers WHERE name LIKE ? OR phone LIKE ? ORDER BY name LIMIT 10");
$stmt->bind_param("ss", $search_param, $search_param);
$stmt->execute();
$result = $stmt->get_result();

$farmers = [];
while ($row = $result->fetch_assoc()) {
    $farmers[] = $row;
}

echo json_encode($farmers);