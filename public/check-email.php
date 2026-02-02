<?php
require_once '../config/db.php';

header('Content-Type: application/json');

$email = $_GET['email'] ?? '';

if (empty($email)) {
    echo json_encode(['exists' => false]);
    exit();
}

// Check if email exists (SQL injection protection with prepared statement)
$stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
$stmt->execute([$email]);
$count = $stmt->fetchColumn();

echo json_encode(['exists' => $count > 0]);
?>
