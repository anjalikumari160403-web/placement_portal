<?php
include('../db/db_connect.php');

// Generate password hash for "Admin@123"
$password = "Admin@123";
$hashed_password = password_hash($password, PASSWORD_BCRYPT);

// Check if admin already exists
$check = $conn->query("SELECT id FROM admin_users WHERE email = 'admin@kjuportal.com'");

if($check->num_rows == 0) {
    // Insert admin user
    $stmt = $conn->prepare("INSERT INTO admin_users (name, email, password) VALUES (?, ?, ?)");
    $name = "Admin User";
    $email = "admin@kjuportal.com";
    
    $stmt->bind_param("sss", $name, $email, $hashed_password);
    
    if($stmt->execute()) {
        echo "✅ Admin user created successfully!<br>";
        echo "Email: admin@kjuportal.com<br>";
        echo "Password: Admin@123<br>";
        echo "<a href='admin_login.php'>Go to Admin Login</a>";
    } else {
        echo "❌ Error: " . $stmt->error;
    }
    $stmt->close();
} else {
    echo "✅ Admin user already exists!<br>";
    echo "Email: admin@kjuportal.com<br>";
    echo "Password: Admin@123<br>";
    echo "<a href='admin_login.php'>Go to Admin Login</a>";
}

$conn->close();
?>