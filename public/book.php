<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

requireLogin();

$room_id = $_GET['room_id'] ?? 0;

// Get room details
$stmt = $conn->prepare("SELECT * FROM rooms WHERE id = ?");
$stmt->execute([$room_id]);
$room = $stmt->fetch();

if (!$room) {
    setFlashMessage('danger', 'Room not found');
    redirect('rooms.php');
}

// Block booking if room is under maintenance
if ($room['status'] === 'Maintenance') {
    setFlashMessage('danger', 'Room is under maintenance. Please check other rooms.');
    redirect('rooms.php');
}

// If room capacity is already full (based on CONFIRMED bookings), block immediately
if (!isRoomAvailable($conn, $room_id)) {
    setFlashMessage('danger', 'Room already occupied, Check other rooms.');
    redirect('rooms.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // CSRF Protection
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token. Please try again.';
    }

    $guest_name  = trim($_POST['guest_name'] ?? '');
    $guest_email = trim($_POST['guest_email'] ?? '');
    $guest_phone = trim($_POST['guest_phone'] ?? '');

    // Validate input
    if (empty($guest_name)) {
        $errors[] = 'Guest name is required';
    }

    if (empty($guest_email) || !isValidEmail($guest_email)) {
        $errors[] = 'Valid email is required';
    }

    if (empty($guest_phone) || !isValidPhone($guest_phone)) {
        $errors[] = 'Valid phone number is required (10 digits)';
    }

    // Check room availability 
    if (empty($errors) && !isRoomAvailable($conn, $room_id)) {
        $errors[] = 'Room already occupied, Check other rooms.';
    }

    // Create booking
    if (empty($errors)) {
        $total_amount = $room['price_per_month'];

        // Keep the default as Pending until admin replies
        $sql = "INSERT INTO bookings (user_id, room_id, total_amount, guest_name, guest_email, guest_phone, booking_status) 
                VALUES (?, ?, ?, ?, ?, ?, 'Pending')";

        $stmt = $conn->prepare($sql);
        if ($stmt->execute([
            $_SESSION['user_id'],
            $room_id,
            $total_amount,
            $guest_name,
            $guest_email,
            $guest_phone
        ])) {
            setFlashMessage('success', 'Booking request submitted successfully!');
            redirect('my-bookings.php');
        } else {
            $errors[] = 'Booking failed. Please try again.';
        }
    }
}

$pageTitle = 'Book Room';
include '../includes/header.php';
?>

<div class="container">
    <h1 style="text-align: center; margin: 2rem 0;">Book Room <?php echo escape($room['room_number']); ?></h1>

    <div style="max-width: 900px; margin: 0 auto; display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
        <!-- Room Details -->
        <div class="card">
            <img src="<?php echo escape($room['image_url']); ?>" alt="Room">
            <div class="card-content">
                <h3>Room Details</h3>
                <p><strong>Room Number:</strong> <?php echo escape($room['room_number']); ?></p>
                <p><strong>Type:</strong> <?php echo escape($room['room_type']); ?></p>
                <p><strong>Capacity:</strong> <?php echo escape($room['capacity']); ?> person(s)</p>
                <p><strong>Amenities:</strong>
                 <?php echo !empty($room['amenities']) ? escape($room['amenities']) : '—'; ?>
                </p>

                <div class="price">NPR <?php echo escape($room['price_per_month']); ?>/month</div>
            </div>
        </div>

        <!-- Booking Form -->
        <div style="background: white; padding: 2rem; border-radius: 10px;">
            <h3>Booking Information</h3>

            <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo escape($error); ?></p>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                
                <div style="padding: 1rem; background: #e8f5e9; margin-bottom: 1rem; border-radius: 5px;">
                    <strong>Total Amount: NPR <?php echo escape($room['price_per_month']); ?>/month</strong>
                </div>

                <div class="form-group">
                    <label for="guest_name">Guest Name *</label>
                    <input type="text" id="guest_name" name="guest_name" required
                           value="<?php echo escape($_POST['guest_name'] ?? $_SESSION['full_name']); ?>">
                </div>

                <div class="form-group">
                    <label for="guest_email">Guest Email *</label>
                    <input type="email" id="guest_email" name="guest_email" required
                           value="<?php echo escape($_POST['guest_email'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="guest_phone">Guest Phone *</label>
                    <input type="tel" id="guest_phone" name="guest_phone" required
                        pattern="^[0-9]{10}$" minlength="10" maxlength="10" inputmode="numeric"
                        oninput="this.value=this.value.replace(/[^0-9]/g,'').slice(0,10)"
                        value="<?php echo escape($_POST['guest_phone'] ?? ''); ?>">

                </div>

                <button type="submit" class="btn" style="width: 100%;">Submit Booking</button>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
