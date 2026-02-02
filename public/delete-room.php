<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

requireAdmin();

$room_id = $_GET['id'] ?? 0;

// Get room details
$stmt = $conn->prepare("SELECT * FROM rooms WHERE id = ?");
$stmt->execute([$room_id]);
$room = $stmt->fetch();

if (!$room) {
    setFlashMessage('danger', 'Room not found');
    redirect('manage-rooms.php');
}

// Check if room has any bookings
$stmt = $conn->prepare("SELECT COUNT(*) FROM bookings WHERE room_id = ? AND booking_status IN ('Pending', 'Confirmed')");
$stmt->execute([$room_id]);
$has_bookings = $stmt->fetchColumn() > 0;

if ($has_bookings) {
    setFlashMessage('danger', 'Cannot delete room with active bookings');
    redirect('manage-rooms.php');
}

// Delete room
$stmt = $conn->prepare("DELETE FROM rooms WHERE id = ?");
if ($stmt->execute([$room_id])) {
    setFlashMessage('success', 'Room deleted successfully');
} else {
    setFlashMessage('danger', 'Failed to delete room');
}

redirect('manage-rooms.php');
?>
