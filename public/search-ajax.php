<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

$query = $_GET['q'] ?? '';

if (strlen($query) < 2) {
    echo json_encode([]);
    exit();
}

// Search rooms with prepared statement (SQL injection protection)
$sql = "SELECT id, room_number, room_type, price_per_month, status 
        FROM rooms 
        WHERE (room_number LIKE ? OR room_type LIKE ?)
        AND status = 'Available'
        LIMIT 10";

$search_param = '%' . $query . '%';
$stmt = $conn->prepare($sql);
$stmt->execute([$search_param, $search_param]);
$results = $stmt->fetchAll();

echo json_encode($results);
?>
