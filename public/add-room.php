<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

requireAdmin();

$pageTitle = 'Add New Room';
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

    // Check if room number already exists
    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT id FROM rooms WHERE room_number = ?");
        $stmt->execute([$room_number]);
        if ($stmt->fetch()) {
            $errors[] = 'Room number already exists';
        }
    }

    // Insert room
    if (empty($errors)) {
        $sql = "INSERT INTO rooms (room_number, room_type, capacity, price_per_month, floor, amenities, status, image_url) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        
        if ($stmt->execute([$room_number, $room_type, $capacity, $price_per_month, $floor, $amenities, $status, $image_url])) {
            setFlashMessage('success', 'Room added successfully!');
            redirect('manage-rooms.php');
        } else {
            $errors[] = 'Failed to add room';
        }
    }
}

include '../includes/header.php';
?>

<div class="container">
    <h1 style="text-align: center; margin: 2rem 0;">Add New Room</h1>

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
                       value="<?php echo escape($_POST['room_number'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label for="room_type">Room Type *</label>
                <select id="room_type" name="room_type" required>
                    <option value="">Select Type</option>
                    <option value="Single" <?php echo ($_POST['room_type'] ?? '') == 'Single' ? 'selected' : ''; ?>>Single</option>
                    <option value="Double" <?php echo ($_POST['room_type'] ?? '') == 'Double' ? 'selected' : ''; ?>>Double</option>
                    <option value="Dormitory" <?php echo ($_POST['room_type'] ?? '') == 'Dormitory' ? 'selected' : ''; ?>>Dormitory</option>
                </select>
            </div>

            <div class="form-group">
                <label for="capacity">Capacity (persons) *</label>
                <input type="number" id="capacity" name="capacity" min="1" required
                       value="<?php echo escape($_POST['capacity'] ?? '1'); ?>">
            </div>

            <div class="form-group">
                <label for="price_per_month">Price Per Month (NPR) *</label>
                <input type="number" id="price_per_month" name="price_per_month" min="0" step="0.01" required
                       value="<?php echo escape($_POST['price_per_month'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label for="floor">Floor *</label>
                <input type="number" id="floor" name="floor" min="1" required
                       value="<?php echo escape($_POST['floor'] ?? '1'); ?>">
            </div>

            <div class="form-group">
                <label for="amenities">Amenities</label>
                <textarea id="amenities" name="amenities" rows="3"><?php echo escape($_POST['amenities'] ?? ''); ?></textarea>
                <small>e.g., WiFi, AC, TV, Mini Fridge</small>
            </div>

            <div class="form-group">
                <label for="status">Status *</label>
                <select id="status" name="status" required>
                    <option value="Available" <?php echo ($_POST['status'] ?? 'Available') == 'Available' ? 'selected' : ''; ?>>Available</option>
                    <option value="Occupied" <?php echo ($_POST['status'] ?? '') == 'Occupied' ? 'selected' : ''; ?>>Occupied</option>
                    <option value="Maintenance" <?php echo ($_POST['status'] ?? '') == 'Maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                </select>
            </div>

            <div class="form-group">
                <label for="image_url">Image URL</label>
                <input type="url" id="image_url" name="image_url"
                       value="<?php echo escape($_POST['image_url'] ?? 'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=400'); ?>">
                <small>Enter a URL to an image</small>
            </div>

            <button type="submit" class="btn btn-success" style="width: 100%;">Add Room</button>
            <a href="manage-rooms.php" class="btn" style="width: 100%; margin-top: 1rem; text-align: center; display: block;">Cancel</a>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
