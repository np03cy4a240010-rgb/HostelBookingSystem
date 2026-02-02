<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

requireAdmin();

$booking_id = $_GET['id'] ?? 0;

// Get booking details
$stmt = $conn->prepare("
    SELECT b.*, r.room_number, r.price_per_month 
    FROM bookings b
    JOIN rooms r ON b.room_id = r.id
    WHERE b.id = ?
");
$stmt->execute([$booking_id]);
$booking = $stmt->fetch();

if (!$booking) {
    setFlashMessage('danger', 'Booking not found');
    redirect('manage-bookings.php');
}

$pageTitle = 'Edit Booking';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // CSRF Protection
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token';
    }

    $booking_status = $_POST['booking_status'] ?? '';
    $guest_name = trim($_POST['guest_name'] ?? '');
    $guest_email = trim($_POST['guest_email'] ?? '');
    $guest_phone = trim($_POST['guest_phone'] ?? '');

    // Validation
    if (empty($booking_status)) {
        $errors[] = 'Booking status is required';
    }

    if (empty($guest_name)) {
        $errors[] = 'Guest name is required';
    }

    if (empty($guest_email) || !isValidEmail($guest_email)) {
        $errors[] = 'Valid email is required';
    }

    if (empty($guest_phone) || !isValidPhone($guest_phone)) {
        $errors[] = 'Valid phone number is required';
    }

    // If admin tries to confirm a booking, ensure the room capacity isn't already full
    if (empty($errors) && $booking_status === 'Confirmed') {
        if (!isRoomAvailable($conn, $booking['room_id'], $booking_id)) {
            $errors[] = 'Room capacity is already full. Confirm another room or cancel existing confirmed bookings.';
    }
}


    // Update booking
    if (empty($errors)) {
        $sql = "UPDATE bookings SET booking_status = ?, guest_name = ?, guest_email = ?, 
                guest_phone = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        
        if ($stmt->execute([$booking_status, $guest_name, $guest_email, $guest_phone, $booking_id])) {
            setFlashMessage('success', 'Booking updated successfully!');
            redirect('manage-bookings.php');
        } else {
            $errors[] = 'Failed to update booking';
        }
    }
}

include '../includes/header.php';
?>

<div class="container">
    <h1 style="text-align: center; margin: 2rem 0;">Edit Booking #<?php echo escape($booking['id']); ?></h1>

    <div class="form-container">
        <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <?php foreach ($errors as $error): ?>
                <p><?php echo escape($error); ?></p>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div style="background: #f8f9fa; padding: 1rem; border-radius: 5px; margin-bottom: 1.5rem;">
            <p><strong>Room:</strong> <?php echo escape($booking['room_number']); ?></p>
            <p><strong>Total Amount:</strong> NPR <?php echo number_format($booking['price_per_month'], 2); ?></p>
        </div>

        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">

            <div class="form-group">
                <label for="booking_status">Booking Status *</label>
                <select id="booking_status" name="booking_status" required>
                    <?php $selected_status = $_POST['booking_status'] ?? $booking['booking_status']; ?>
                    <option value="Pending" <?php echo $selected_status == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="Confirmed" <?php echo $selected_status == 'Confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                </select>
            </div>

            <div class="form-group">
                <label for="guest_name">Guest Name *</label>
                <input type="text" id="guest_name" name="guest_name" required
                       value="<?php echo escape($_POST['guest_name'] ?? $booking['guest_name']); ?>">
            </div>

            <div class="form-group">
                <label for="guest_email">Guest Email *</label>
                <input type="email" id="guest_email" name="guest_email" required
                       value="<?php echo escape($_POST['guest_email'] ?? $booking['guest_email']); ?>">
            </div>

            <div class="form-group">
                <label for="guest_phone">Guest Phone *</label>
                <input type="tel" id="guest_phone" name="guest_phone" required
                    pattern="^[0-9]{10}$" minlength="10" maxlength="10" inputmode="numeric"
                    oninput="this.value=this.value.replace(/[^0-9]/g,'').slice(0,10)"
                    value="<?php echo escape($_POST['guest_phone'] ?? $booking['guest_phone']); ?>">

            </div>

            <button type="submit" class="btn btn-success" style="width: 100%;">Update Booking</button>
            <a href="manage-bookings.php" class="btn" style="width: 100%; margin-top: 1rem; text-align: center; display: block;">Cancel</a>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>