<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

requireAdmin();

$pageTitle = 'Manage Rooms';

// Get all rooms - Available first, then Occupied, then Maintenance
$stmt = $conn->query("
    SELECT 
        r.*,
        COALESCE(cb.confirmed_count, 0) AS confirmed_count
    FROM rooms r
    LEFT JOIN (
        SELECT room_id, COUNT(*) AS confirmed_count
        FROM bookings
        WHERE booking_status = 'Confirmed'
        GROUP BY room_id
    ) cb ON cb.room_id = r.id
    ORDER BY 
        (COALESCE(cb.confirmed_count, 0) >= r.capacity) ASC,
        (r.status='Maintenance') ASC,
        r.room_number ASC
");
$rooms = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin: 2rem 0;">
        <h1>Manage Rooms</h1>
        <a href="add-room.php" class="btn btn-success">Add New Room</a>
    </div>

    <?php if (count($rooms) > 0): ?>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Room Number</th>
                    <th>Type</th>
                    <th>Capacity</th>
                    <th>Floor</th>
                    <th>Price/Month</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rooms as $room): ?>
                <tr>
                    <td><?php echo escape($room['id']); ?></td>
                    <td><?php echo escape($room['room_number']); ?></td>
                    <td><?php echo escape($room['room_type']); ?></td>
                    <td><?php echo escape($room['capacity']); ?></td>
                    <td><?php echo escape($room['floor']); ?></td>
                    <td>NPR <?php echo escape($room['price_per_month']); ?></td>
                    <td>
                        <?php 
                        // Use confirmed_count from the query
                        $confirmedBookings = (int)$room['confirmed_count'];
                        
                        // Display actual status based on capacity
                        if ($room['status'] === 'Maintenance') {
                            $displayStatus = 'Maintenance';
                        } elseif ($confirmedBookings >= $room['capacity']) {
                            $displayStatus = 'Occupied';
                        } else {
                            $displayStatus = 'Available';
                        }
                        ?>
                        <span class="badge badge-<?php echo strtolower($displayStatus); ?>">
                            <?php echo escape($displayStatus); ?>
                        </span>
                    </td>
                    <td>
                        <a href="edit-room.php?id=<?php echo $room['id']; ?>" class="btn btn-sm">Edit</a>
                        <a href="delete-room.php?id=<?php echo $room['id']; ?>" 
                           class="btn btn-sm btn-danger" 
                           onclick="return confirmDelete('Are you sure you want to delete this room?');">
                            Delete
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <p style="text-align: center;">No rooms found.</p>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>