<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

requireAdmin();

$booking_id = $_GET['id'] ?? 0;

// Get booking details
$stmt = $conn->prepare("SELECT * FROM bookings WHERE id = ?");
$stmt->execute([$booking_id]);
$booking = $stmt->fetch();

if (!$booking) {
    setFlashMessage('danger', 'Booking not found');
    redirect('manage-bookings.php');
}

// Delete booking
$stmt = $conn->prepare("DELETE FROM bookings WHERE id = ?");
if ($stmt->execute([$booking_id])) {
    setFlashMessage('success', 'Booking deleted successfully');
} else {
    setFlashMessage('danger', 'Failed to delete booking');
}

redirect('manage-bookings.php');
?>
