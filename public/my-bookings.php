<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

requireLogin();

// Redirect admin to manage-bookings page
if (isAdmin()) {
    redirect('manage-bookings.php');
}

$pageTitle = 'My Bookings';

// Get user's bookings
$stmt = $conn->prepare("
    SELECT b.*, r.room_number, r.room_type, r.price_per_month 
    FROM bookings b
    JOIN rooms r ON b.room_id = r.id
    WHERE b.user_id = ?
    ORDER BY b.created_at ASC
");
$stmt->execute([$_SESSION['user_id']]);
$bookings = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="container">
    <h1 style="text-align: center; margin: 2rem 0;">My Bookings</h1>

    <?php if (count($bookings) > 0): ?>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Booking ID</th>
                    <th>Room</th>
                    <th>Guest Name</th>
                    <th>Total Amount</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bookings as $booking): ?>
                <tr>
                    <td>#<?php echo escape($booking['id']); ?></td>
                    <td>
                        <?php echo escape($booking['room_number']); ?><br>
                        <small><?php echo escape($booking['room_type']); ?></small>
                    </td>
                    <td><?php echo escape($booking['guest_name']); ?></td>
                    <td>NPR <?php echo escape($booking['price_per_month']); ?></td>
                    <td>
                        <span class="badge badge-<?php echo strtolower($booking['booking_status']); ?>">
                            <?php echo escape($booking['booking_status']); ?>
                        </span>
                    </td>
                    <td>
                        <a href="view-booking.php?id=<?php echo $booking['id']; ?>" class="btn btn-sm">View</a>
                        <?php if ($booking['booking_status'] == 'Pending'): ?>
                        <a href="cancel-booking.php?id=<?php echo $booking['id']; ?>" 
                           class="btn btn-sm btn-danger" 
                           onclick="return confirmDelete('Are you sure you want to cancel this booking?');">
                            Cancel
                        </a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div style="text-align: center; padding: 3rem;">
        <p style="font-size: 1.2rem; color: #7f8c8d;">You don't have any bookings yet.</p>
        <a href="rooms.php" class="btn" style="margin-top: 1rem;">Browse Available Rooms</a>
    </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>