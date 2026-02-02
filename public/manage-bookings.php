<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

requireAdmin();

$pageTitle = 'Manage Bookings';

// Get all bookings
$stmt = $conn->query("
    SELECT b.*, r.room_number, r.room_type, r.price_per_month, u.username, u.full_name 
    FROM bookings b
    JOIN rooms r ON b.room_id = r.id
    JOIN users u ON b.user_id = u.id
    ORDER BY b.created_at DESC
");
$bookings = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="container">
    <h1 style="text-align: center; margin: 2rem 0;">Manage Bookings</h1>

    <?php if (count($bookings) > 0): ?>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>User</th>
                    <th>Room</th>
                    <th>Guest Name</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bookings as $booking): ?>
                <tr>
                    <td>#<?php echo escape($booking['id']); ?></td>
                    <td>
                        <?php echo escape($booking['username']); ?><br>
                        <small><?php echo escape($booking['full_name']); ?></small>
                    </td>
                    <td>
                        <?php echo escape($booking['room_number']); ?><br>
                        <small><?php echo escape($booking['room_type']); ?></small>
                    </td>
                    <td>
                        <?php echo escape($booking['guest_name']); ?><br>
                        <small><?php echo escape($booking['guest_email']); ?></small>
                    </td>
                    <td>NPR <?php echo escape($booking['price_per_month']); ?></td>
                    <td>
                        <span class="badge badge-<?php echo strtolower($booking['booking_status']); ?>">
                            <?php echo escape($booking['booking_status']); ?>
                        </span>
                    </td>
                    <td>
                        <a href="edit-booking.php?id=<?php echo $booking['id']; ?>" class="btn btn-sm">Edit</a>
                        <a href="delete-booking.php?id=<?php echo $booking['id']; ?>" 
                           class="btn btn-sm btn-danger" 
                           onclick="return confirmDelete('Are you sure you want to delete this booking?');">
                            Delete
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <p style="text-align: center;">No bookings found.</p>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>