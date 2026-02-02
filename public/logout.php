<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

// Destroy session
session_destroy();

// Redirect to home
header("Location: " . $base_url . "index.php");
exit();
?>