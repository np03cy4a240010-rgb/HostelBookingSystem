<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

requireLogin();

$booking_id = $_GET['id'] ?? 0;

// Get booking details - ensure user owns this booking
$stmt = $conn->prepare("SELECT * FROM bookings WHERE id = ? AND user_id = ?");
$stmt->execute([$booking_id, $_SESSION['user_id']]);
$booking = $stmt->fetch();

if (!$booking) {
    setFlashMessage('danger', 'Booking not found');
    redirect('my-bookings.php');
}

// Check if booking can be cancelled
if ($booking['booking_status'] != 'Pending') {
    setFlashMessage('danger', 'Only pending bookings can be cancelled');
    redirect('my-bookings.php');
}

// Cancel booking
$stmt = $conn->prepare("UPDATE bookings SET booking_status = 'Cancelled' WHERE id = ?");
if ($stmt->execute([$booking_id])) {
    setFlashMessage('success', 'Booking cancelled successfully');
} else {
    setFlashMessage('danger', 'Failed to cancel booking');
}

redirect('my-bookings.php');
?>
