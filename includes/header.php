<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? escape($pageTitle) : 'Hostel Booking System'; ?></title>
    <link rel="stylesheet" href="<?php echo $assets_url . 'css/style.css'; ?>">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <a href="<?php echo $base_url; ?>index.php" class="logo">🏨 Hostel Booking</a>
            <ul class="nav-menu">
                <li><a href="<?php echo $base_url; ?>index.php">Home</a></li>
                <?php if (isLoggedIn()): ?>
                    <?php if (!isAdmin()): ?>
                        <li><a href="<?php echo $base_url; ?>my-bookings.php">My Bookings</a></li>
                    <?php endif; ?>
                    <?php if (isAdmin()): ?>
                        <li><a href="<?php echo $base_url; ?>dashboard.php">Admin Panel</a></li>
                    <?php endif; ?>
                    <li><a href="<?php echo $base_url; ?>logout.php">Logout (<?php echo escape($_SESSION['username']); ?>)</a></li>
                <?php else: ?>
                    <li><a href="<?php echo $base_url; ?>login.php">Login</a></li>
                    <li><a href="<?php echo $base_url; ?>register.php">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>

    <main class="main-content">
        <?php
        $flash = getFlashMessage();
        if ($flash):
        ?>
        <div class="alert alert-<?php echo escape($flash['type']); ?>">
            <?php echo escape($flash['message']); ?>
        </div>
        <?php endif; ?>