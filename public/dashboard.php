<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

requireAdmin();

$pageTitle = 'Admin Dashboard';

// Get statistics
$stmt = $conn->query("SELECT COUNT(*) FROM rooms");
$total_rooms = $stmt->fetchColumn();

$stmt = $conn->query("
    SELECT COUNT(*) 
    FROM rooms r
    LEFT JOIN (
        SELECT room_id, COUNT(*) AS confirmed_count
        FROM bookings
        WHERE booking_status = 'Confirmed'
        GROUP BY room_id
    ) cb ON cb.room_id = r.id
    WHERE r.status != 'Maintenance' 
    AND COALESCE(cb.confirmed_count, 0) < r.capacity
");
$available_rooms = $stmt->fetchColumn();

$stmt = $conn->query("SELECT COUNT(*) FROM bookings WHERE booking_status = 'Pending'");
$pending_bookings = $stmt->fetchColumn();

$stmt = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'user'");
$total_users = $stmt->fetchColumn();

$stmt = $conn->query("
    SELECT SUM(r.price_per_month) 
    FROM bookings b
    JOIN rooms r ON b.room_id = r.id
    WHERE b.booking_status = 'Confirmed'
");
$total_revenue = $stmt->fetchColumn() ?? 0;

// Recent bookings
$stmt = $conn->query("
    SELECT b.*, r.room_number, r.price_per_month, u.username 
    FROM bookings b
    JOIN rooms r ON b.room_id = r.id
    JOIN users u ON b.user_id = u.id
    ORDER BY b.created_at DESC
    LIMIT 10
");
$recent_bookings = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="container">
    <h1 style="text-align: center; margin: 2rem 0;">Admin Dashboard</h1>

    <!-- Statistics -->
    <div class="stats-grid">
        <div class="stat-card">
            <h3><?php echo $total_rooms; ?></h3>
            <p>Total Rooms</p>
        </div>
        <div class="stat-card">
            <h3><?php echo $available_rooms; ?></h3>
            <p>Available Rooms</p>
        </div>
        <div class="stat-card">
            <h3><?php echo $pending_bookings; ?></h3>
            <p>Pending Bookings</p>
        </div>
        <div class="stat-card">
            <h3><?php echo $total_users; ?></h3>
            <p>Total Users</p>
        </div>
        <div class="stat-card">
            <h3>NPR<?php echo number_format($total_revenue, 2); ?></h3>
            <p>Total Revenue</p>
        </div>
    </div>

    <!-- Quick Actions -->
    <div style="margin: 2rem 0; text-align: center;">
        <a href="manage-rooms.php" class="btn">Manage Rooms</a>
        <a href="manage-bookings.php" class="btn">Manage Bookings</a>
        <a href="add-room.php" class="btn btn-success">Add New Room</a>
    </div>

    <!-- Recent Bookings -->
    <h2 style="margin: 2rem 0;">Recent Bookings</h2>
    
    <?php if (count($recent_bookings) > 0): ?>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>User</th>
                    <th>Room</th>
                    <th>Guest</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recent_bookings as $booking): ?>
                <tr>
                    <td>#<?php echo escape($booking['id']); ?></td>
                    <td><?php echo escape($booking['username']); ?></td>
                    <td><?php echo escape($booking['room_number']); ?></td>
                    <td><?php echo escape($booking['guest_name']); ?></td>
                    <td>NPR <?php echo escape($booking['price_per_month']); ?></td>
                    <td>
                        <span class="badge badge-<?php echo strtolower($booking['booking_status']); ?>">
                            <?php echo escape($booking['booking_status']); ?>
                        </span>
                    </td>
                    <td>
                        <a href="edit-booking.php?id=<?php echo $booking['id']; ?>" class="btn btn-sm">Edit</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <p style="text-align: center;">No bookings yet.</p>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>