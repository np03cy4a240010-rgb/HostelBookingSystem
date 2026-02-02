<?php
$servername = "localhost";
$username = "NP03CY4A240010";
$password = "ho7z7QpzAf";
$dbname = "NP03CY4A240010";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    // set the PDO error mode to exception
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$base_url = 'https://student.heraldcollege.edu.np/~NP03CY4A240010/hostel-booking-system/public/';
$assets_url = 'https://student.heraldcollege.edu.np/~NP03CY4A240010/hostel-booking-system/assets/';


?>