<?php
// Helper Functions

// Generate CSRF Token
function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Verify CSRF Token
function verifyCsrfToken($token) {
    if (!isset($_SESSION['csrf_token']) || $token !== $_SESSION['csrf_token']) {
        return false;
    }
    return true;
}

// Sanitize output to prevent XSS
function escape($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Check if user is admin
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// Redirect helper
function redirect($page) {
    header("Location: " . $page);
    exit();
}

// Flash message helper
function setFlashMessage($type, $message) {
    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message
    ];
}

function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $flash = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $flash;
    }
    return null;
}

// Require login
function requireLogin() {
    if (!isLoggedIn()) {
        setFlashMessage('danger', 'Please login to access this page.');
        redirect('login.php');
    }
}

// Require admin
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        setFlashMessage('danger', 'Access denied. Admin privileges required.');
        redirect('index.php');
    }
}

// Format date
function formatDate($date) {
    return date('M d, Y', strtotime($date));
}


function isRoomAvailable($conn, $roomId, $excludeBookingId = null) {
    // Get room capacity + status
    $stmt = $conn->prepare("SELECT capacity, status FROM rooms WHERE id = ?");
    $stmt->execute([$roomId]);
    $room = $stmt->fetch();

    if (!$room) {
        return false;
    }

    if ($room['status'] === 'Maintenance') {
        return false;
    }

    // Count CONFIRMED bookings only
    $sql = "SELECT COUNT(*) FROM bookings WHERE room_id = ? AND booking_status = 'Confirmed'";
    $params = [$roomId];

    if (!empty($excludeBookingId)) {
        $sql .= " AND id != ?";
        $params[] = $excludeBookingId;
    }

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $confirmedCount = (int)$stmt->fetchColumn();

    return $confirmedCount < (int)$room['capacity'];
}

// Validate email
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Validate phone
function isValidPhone($phone) {
    return preg_match('/^[0-9]{10}$/', $phone);
}
?>
