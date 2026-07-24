<?php
// Database connection configuration
$db_host = "localhost";
$db_user = "root";
$db_password = "";
$db_name = "placement_portal22";
$db_port = 3306;  // Change from 3307 to 3306 (default MySQL port)

// Create connection
$conn = mysqli_connect($db_host, $db_user, $db_password, $db_name, $db_port);

// Check connection
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Set charset to UTF-8
mysqli_set_charset($conn, "utf8mb4");

// Set timezone
date_default_timezone_set('Asia/Kolkata');
?>
