<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

requireLogin();

$booking_id = $_GET['id'] ?? 0;

// Get booking details - ensure user owns this booking or is admin
if (isAdmin()) {
    $stmt = $conn->prepare("
        SELECT b.*, r.room_number, r.room_type, r.price_per_month, u.username 
        FROM bookings b
        JOIN rooms r ON b.room_id = r.id
        JOIN users u ON b.user_id = u.id
        WHERE b.id = ?
    ");
    $stmt->execute([$booking_id]);
} else {
    $stmt = $conn->prepare("
        SELECT b.*, r.room_number, r.room_type, r.price_per_month 
        FROM bookings b
        JOIN rooms r ON b.room_id = r.id
        WHERE b.id = ? AND b.user_id = ?
    ");
    $stmt->execute([$booking_id, $_SESSION['user_id']]);
}

$booking = $stmt->fetch();

if (!$booking) {
    setFlashMessage('danger', 'Booking not found');
    redirect('my-bookings.php');
}

$pageTitle = 'Booking Details';
include '../includes/header.php';
?>

<div class="container">
    <h1 style="text-align: center; margin: 2rem 0;">Booking Details</h1>

    <div style="max-width: 800px; margin: 0 auto;">
        <div class="card">
            <div class="card-content">
                <h2>Booking #<?php echo escape($booking['id']); ?></h2>
                
                <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 5px; margin: 1.5rem 0;">
                    <h3>Booking Status</h3>
                    <span class="badge badge-<?php echo strtolower($booking['booking_status']); ?>" 
                          style="font-size: 1.2rem; padding: 0.5rem 1rem;">
                        <?php echo escape($booking['booking_status']); ?>
                    </span>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                    <div>
                        <h3>Room Information</h3>
                        <p><strong>Room Number:</strong> <?php echo escape($booking['room_number']); ?></p>
                        <p><strong>Room Type:</strong> <?php echo escape($booking['room_type']); ?></p>
                        <p><strong>Price Per Month:</strong> NPR <?php echo escape($booking['price_per_month']); ?></p>
                    </div>

                    <div>
                        <h3>Guest Information</h3>
                        <p><strong>Name:</strong> <?php echo escape($booking['guest_name']); ?></p>
                        <p><strong>Email:</strong> <?php echo escape($booking['guest_email']); ?></p>
                        <p><strong>Phone:</strong> <?php echo escape($booking['guest_phone']); ?></p>
                    </div>
                </div>

                <hr style="margin: 2rem 0;">

                <div style="background: #e8f5e9; padding: 1.5rem; border-radius: 5px;">
                    <h3 style="color: #27ae60;">Total Amount (Current Room Price)</h3>
                    <p style="font-size: 2rem; color: #27ae60; font-weight: bold;">
                        NPR <?php echo escape($booking['price_per_month']); ?>
                    </p>
                </div>

                <div style="margin-top: 2rem; text-align: center;">
                    <?php if ($booking['booking_status'] == 'Pending' && !isAdmin()): ?>
                    <a href="cancel-booking.php?id=<?php echo $booking['id']; ?>" 
                       class="btn btn-danger" 
                       onclick="return confirmDelete('Are you sure you want to cancel this booking?');">
                        Cancel Booking
                    </a>
                    <?php endif; ?>
                    
                    <a href="<?php echo isAdmin() ? 'manage-bookings.php' : 'my-bookings.php'; ?>" 
                       class="btn">
                        Back to Bookings
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>