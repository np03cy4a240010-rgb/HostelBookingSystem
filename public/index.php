<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

$pageTitle = 'Home - Hostel Booking System';

// Search functionality
$search_query = '';
$search_type = '';

if (isset($_GET['search'])) {
    $search_query = trim($_GET['search']);
}
if (isset($_GET['type'])) {
    $search_type = $_GET['type'];
}

// Build SQL query (include confirmed booking counts so we can show Occupied when capacity is full)
$sql = "
    SELECT 
        r.*, 
        COALESCE(cb.confirmed_count, 0) AS confirmed_count
    FROM rooms r
    LEFT JOIN (
        SELECT room_id, COUNT(*) AS confirmed_count
        FROM bookings
        WHERE TRIM(LOWER(booking_status)) = 'confirmed'
        GROUP BY room_id
    ) cb ON cb.room_id = r.id
    WHERE 1=1
";
$params = [];

if (!empty($search_query)) {
    $sql .= " AND (r.room_number LIKE ? OR r.room_type LIKE ?)";
    $search_param = '%' . $search_query . '%';
    $params[] = $search_param;
    $params[] = $search_param;
}

if (!empty($search_type)) {
    $sql .= " AND r.room_type = ?";
    $params[] = $search_type;
}

// Available first (not full), then Occupied (full), then Maintenance
$sql .= " ORDER BY
          (COALESCE(cb.confirmed_count,0) >= r.capacity) ASC,
          (r.status='Maintenance') ASC,
          r.room_number ASC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$rooms = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="container">
    <!-- Horizontal Search Bar -->
    <div class="search-bar-container">
        <form method="GET" action="" class="horizontal-search-form">
            <div class="search-inputs-wrapper">
                <div class="search-input-group">
                    <div class="search-box" style="position: relative; margin: 0;">
                        <input type="text" 
                               id="room-search" 
                               name="search" 
                               placeholder="Search by room number..."
                               value="<?php echo escape($search_query); ?>"
                               style="margin: 0; padding: 0.75rem;">
                    </div>
                </div>
                
                <div class="search-input-group">
                    <select id="type" name="type">
                        <option value="">All Types</option>
                        <option value="Single" <?php echo $search_type == 'Single' ? 'selected' : ''; ?>>Single</option>
                        <option value="Double" <?php echo $search_type == 'Double' ? 'selected' : ''; ?>>Double</option>
                        <option value="Dormitory" <?php echo $search_type == 'Dormitory' ? 'selected' : ''; ?>>Dormitory</option>
                    </select>
                </div>
                
                <div class="search-button-group">
                    <button type="submit" class="btn btn-search">Search</button>
                    <a href="index.php" class="btn btn-clear">Clear</a>
                </div>
            </div>
        </form>
    </div>

    <!-- Results Count -->
    <h3 style="margin: 2rem 0 1rem 0;">
        <?php echo count($rooms); ?> room(s) found
    </h3>

    <!-- Room Cards -->
    <div class="card-grid">
        <?php foreach ($rooms as $room): ?>
            <?php
            $isFull = ((int)$room['confirmed_count'] >= (int)$room['capacity']);

            if ($room['status'] === 'Maintenance') {
                $displayStatus = 'Maintenance';
            } elseif ($isFull) {
                $displayStatus = 'Occupied';
            } else {
                $displayStatus = 'Available';
            }
            ?>

            <div class="card">
                <img src="<?php echo escape($room['image_url']); ?>" alt="Room <?php echo escape($room['room_number']); ?>">
                <div class="card-content">
                    <h3>Room <?php echo escape($room['room_number']); ?></h3>
                    <p><strong>Type:</strong> <?php echo escape($room['room_type']); ?></p>
                    <p><strong>Capacity:</strong> <?php echo escape($room['capacity']); ?> person(s)</p>
                    <?php if (!empty($room['amenities'])): ?>
                    <p><strong>Amenities:</strong> <?php echo escape($room['amenities']); ?></p>
                    <?php endif; ?>
                    <div class="price">NPR <?php echo escape($room['price_per_month']); ?>/month</div>

                    <!-- ONE status badge only -->
                    <span class="badge badge-<?php echo strtolower($displayStatus); ?>">
                        <?php echo escape($displayStatus); ?>
                    </span>

                    <!-- Actions / message -->
                    <?php if ($displayStatus === 'Available' && !isAdmin()): ?>
                    <a href="book.php?room_id=<?php echo (int)$room['id']; ?>" class="btn btn-sm">Book Now</a>

                    <?php elseif ($displayStatus === 'Occupied'): ?>
                        <div style="margin-top:8px; color:#c0392b; font-size:0.95rem;">
                            Room already occupied, Check other rooms.
                        </div>

                    <?php elseif ($displayStatus === 'Maintenance'): ?>
                        <div style="margin-top:8px; color:#7f8c8d; font-size:0.95rem;">
                            Room is under maintenance.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if (count($rooms) == 0): ?>
        <p style="text-align: center; margin: 2rem 0;">No rooms found matching your criteria.</p>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>