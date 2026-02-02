<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

requireAdmin();

$room_id = $_GET['id'] ?? 0;

// Get room details
$stmt = $conn->prepare("SELECT * FROM rooms WHERE id = ?");
$stmt->execute([$room_id]);
$room = $stmt->fetch();

// Calculate actual display status based on confirmed bookings
$stmt_bookings = $conn->prepare("SELECT COUNT(*) FROM bookings WHERE room_id = ? AND booking_status = 'Confirmed'");
$stmt_bookings->execute([$room_id]);
$confirmedBookings = (int)$stmt_bookings->fetchColumn();

// Determine display status
if ($room['status'] === 'Maintenance') {
    $displayStatus = 'Maintenance';
} elseif ($confirmedBookings >= $room['capacity']) {
    $displayStatus = 'Occupied';
} else {
    $displayStatus = 'Available';
}

if (!$room) {
    setFlashMessage('danger', 'Room not found');
    redirect('manage-rooms.php');
}

$pageTitle = 'Edit Room';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // CSRF Protection
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token';
    }

    $room_number = trim($_POST['room_number'] ?? '');
    $room_type = $_POST['room_type'] ?? '';
    $capacity = (int)($_POST['capacity'] ?? 0);
    $price_per_month = (float)($_POST['price_per_month'] ?? 0);
    $floor = (int)($_POST['floor'] ?? 0);
    $amenities = trim($_POST['amenities'] ?? '');
    $status = $_POST['status'] ?? 'Available';
    $image_url = trim($_POST['image_url'] ?? '');

    // Validation
    if (empty($room_number)) {
        $errors[] = 'Room number is required';
    }

    if (empty($room_type)) {
        $errors[] = 'Room type is required';
    }

    if ($capacity < 1) {
        $errors[] = 'Capacity must be at least 1';
    }

    if ($price_per_month <= 0) {
        $errors[] = 'Price must be greater than 0';
    }

    if ($floor < 1) {
        $errors[] = 'Floor must be at least 1';
    }

    // Check if room number already exists (excluding current room)
    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT id FROM rooms WHERE room_number = ? AND id != ?");
        $stmt->execute([$room_number, $room_id]);
        if ($stmt->fetch()) {
            $errors[] = 'Room number already exists';
        }
    }

    // Update room
    if (empty($errors)) {
        $sql = "UPDATE rooms SET room_number = ?, room_type = ?, capacity = ?, price_per_month = ?, 
                floor = ?, amenities = ?, status = ?, image_url = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        
        if ($stmt->execute([$room_number, $room_type, $capacity, $price_per_month, $floor, $amenities, $status, $image_url, $room_id])) {
            setFlashMessage('success', 'Room updated successfully!');
            redirect('manage-rooms.php');
        } else {
            $errors[] = 'Failed to update room';
        }
    }
}

include '../includes/header.php';
?>

<div class="container">
    <h1 style="text-align: center; margin: 2rem 0;">Edit Room #<?php echo escape($room['room_number']); ?></h1>

    <div class="form-container">
        <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <?php foreach ($errors as $error): ?>
                <p><?php echo escape($error); ?></p>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">

            <div class="form-group">
                <label for="room_number">Room Number *</label>
                <input type="text" id="room_number" name="room_number" required
                       value="<?php echo escape($_POST['room_number'] ?? $room['room_number']); ?>">
            </div>

            <div class="form-group">
                <label for="room_type">Room Type *</label>
                <select id="room_type" name="room_type" required>
                    <?php $selected_type = $_POST['room_type'] ?? $room['room_type']; ?>
                    <option value="Single" <?php echo $selected_type == 'Single' ? 'selected' : ''; ?>>Single</option>
                    <option value="Double" <?php echo $selected_type == 'Double' ? 'selected' : ''; ?>>Double</option>
                    <option value="Dormitory" <?php echo $selected_type == 'Dormitory' ? 'selected' : ''; ?>>Dormitory</option>
                    <option value="Dormitory" <?php echo $selected_type == 'Dormitory' ? 'selected' : ''; ?>>Dormitory</option>
                </select>
            </div>

            <div class="form-group">
                <label for="capacity">Capacity (persons) *</label>
                <input type="number" id="capacity" name="capacity" min="1" required
                       value="<?php echo escape($_POST['capacity'] ?? $room['capacity']); ?>">
            </div>

            <div class="form-group">
                <label for="price_per_month">Price Per Month (NPR) *</label>
                <input type="number" id="price_per_month" name="price_per_month" min="0" step="0.01" required
                       value="<?php echo escape($_POST['price_per_month'] ?? $room['price_per_month']); ?>">
            </div>

            <div class="form-group">
                <label for="floor">Floor *</label>
                <input type="number" id="floor" name="floor" min="1" required
                       value="<?php echo escape($_POST['floor'] ?? $room['floor']); ?>">
            </div>

            <div class="form-group">
                <label for="amenities">Amenities</label>
                <textarea id="amenities" name="amenities" rows="3"><?php echo escape($_POST['amenities'] ?? $room['amenities']); ?></textarea>
            </div>

            <div class="form-group">
                <label for="status">Status *</label>
                <select id="status" name="status" required>
                    <?php $selected_status = $_POST['status'] ?? $room['status']; ?>
                    <option value="Available" <?php echo $selected_status == 'Available' ? 'selected' : ''; ?>>Available</option>
                    <option value="Maintenance" <?php echo $selected_status == 'Maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                </select>
                <small style="display: block; margin-top: 0.5rem; color: #7f8c8d;">
                    Current Display Status: <strong><?php echo escape($displayStatus); ?></strong>
                    <?php if ($displayStatus === 'Occupied'): ?>
                        (Room is full based on confirmed bookings)
                    <?php endif; ?>
                </small>
            </div>

            <div class="form-group">
                <label for="image_url">Image URL</label>
                <input type="url" id="image_url" name="image_url"
                       value="<?php echo escape($_POST['image_url'] ?? $room['image_url']); ?>">
            </div>

            <button type="submit" class="btn btn-success" style="width: 100%;">Update Room</button>
            <a href="manage-rooms.php" class="btn" style="width: 100%; margin-top: 1rem; text-align: center; display: block;">Cancel</a>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
