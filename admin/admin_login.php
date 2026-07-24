<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Debug: Check if session is starting
echo "<!-- Session started: " . (session_status() === PHP_SESSION_ACTIVE ? 'Yes' : 'No') . " -->";

// Include database connection
include('../db/db_connect.php');

$error = '';

// Debug database connection
if(!$conn) {
    die("<!-- Database connection failed: " . mysqli_connect_error() . " -->");
} else {
    echo "<!-- Database connected successfully -->";
    // Test query to check admin_users table
    $test_query = "SHOW TABLES LIKE 'admin_users'";
    $test_result = $conn->query($test_query);
    if($test_result && $test_result->num_rows > 0) {
        echo "<!-- admin_users table exists -->";
    } else {
        echo "<!-- admin_users table NOT found -->";
    }
}

if(isset($_POST['login'])){
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    // Debug: Show what we received
    echo "<!-- Email received: " . htmlspecialchars($email) . " -->";
    echo "<!-- Password received: " . htmlspecialchars($password) . " -->";
    
    // Validate inputs
    if(empty($email) || empty($password)){
        $error = "Email and Password are required!";
    } else {
        // First, let's check if email exists
        $check_email = $conn->prepare("SELECT email FROM admin_users WHERE email = ?");
        if($check_email) {
            $check_email->bind_param("s", $email);
            $check_email->execute();
            $check_email->store_result();
            echo "<!-- Email found in DB: " . $check_email->num_rows . " rows -->";
            $check_email->close();
        }
        
        // Use prepared statements to prevent SQL injection
        $stmt = $conn->prepare("SELECT id, name, email, password FROM admin_users WHERE email = ?");
        
        if(!$stmt){
            $error = "Database error: " . htmlspecialchars($conn->error);
            echo "<!-- Prepare failed: " . htmlspecialchars($conn->error) . " -->";
        } else {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            // Debug: Show number of rows found
            echo "<!-- Rows found: " . $result->num_rows . " -->";
            
            if($result->num_rows == 1){
                $row = $result->fetch_assoc();
                
                // Debug: Show what we got from database
                echo "<!-- User ID: " . $row['id'] . " -->";
                echo "<!-- User Name: " . htmlspecialchars($row['name']) . " -->";
                echo "<!-- User Email: " . htmlspecialchars($row['email']) . " -->";
                echo "<!-- Password hash: " . substr($row['password'], 0, 20) . "... -->";
                echo "<!-- Password length: " . strlen($row['password']) . " -->";
                
                // First, try direct comparison (in case password is not hashed)
                if($password === $row['password']) {
                    echo "<!-- Direct comparison SUCCESS -->";
                    // Password matches (plain text)
                    $_SESSION['admin_id'] = $row['id'];
                    $_SESSION['admin_name'] = $row['name'];
                    $_SESSION['admin_email'] = $row['email'];
                    header("Location: dashboard.php");
                    exit();
                }
                // Then try password_verify
                elseif(password_verify($password, $row['password'])){
                    echo "<!-- Password verify SUCCESS -->";
                    $_SESSION['admin_id'] = $row['id'];
                    $_SESSION['admin_name'] = $row['name'];
                    $_SESSION['admin_email'] = $row['email'];
                    header("Location: dashboard.php");
                    exit();
                } else {
                    $error = "Invalid Email or Password";
                    echo "<!-- Password verification FAILED -->";
                    echo "<!-- Input password: " . htmlspecialchars($password) . " -->";
                    echo "<!-- Stored password: " . htmlspecialchars($row['password']) . " -->";
                    
                    // Try MD5 comparison (if old hashing)
                    if(md5($password) === $row['password']) {
                        echo "<!-- MD5 comparison would have worked -->";
                    }
                }
            } else {
                $error = "Invalid Email or Password";
                echo "<!-- No user found with email: " . htmlspecialchars($email) . " -->";
            }
            $stmt->close();
        }
    }
}

// Test: Create a test admin if table is empty
$test_admin = $conn->query("SELECT COUNT(*) as count FROM admin_users");
if($test_admin) {
    $count_row = $test_admin->fetch_assoc();
    if($count_row['count'] == 0) {
        echo "<!-- No admin users found in table -->";
        // Create a test admin
        $test_password = password_hash('admin123', PASSWORD_DEFAULT);
        $create_sql = "INSERT INTO admin_users (name, email, password) VALUES ('Admin User', 'admin@placement.com', ?)";
        $stmt = $conn->prepare($create_sql);
        if($stmt) {
            $stmt->bind_param("s", $test_password);
            if($stmt->execute()) {
                echo "<!-- Test admin created: admin@placement.com / admin123 -->";
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Login</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: url('../uploads/clg_history.jpg') no-repeat center center fixed;
            background-size: cover;
            position: relative;
        }

        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.4);
            z-index: 0;
        }
        
        .login-container {
            position: relative;
            z-index: 1;
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            padding: 40px 50px;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 32px rgba(31, 38, 135, 0.37);
            width: 350px;
            text-align: center;
        }
        
        h2 { 
            margin-bottom: 30px;
            color: #ffffff;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
        }
        
        input[type="email"], input[type="password"] {
            width: 100%;
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 5px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            background: rgba(255, 255, 255, 0.2);
            font-size: 16px;
            box-sizing: border-box;
            color: #ffffff;
        }

        input[type="email"]::placeholder, input[type="password"]::placeholder {
            color: rgba(255, 255, 255, 0.7);
        }
        
        input[type="email"]:focus, input[type="password"]:focus {
            outline: none;
            border: 2px solid #ffffff;
            background: rgba(255, 255, 255, 0.3);
        }
        
        input[type="submit"] {
            width: 100%;
            padding: 12px;
            background-color: rgba(13, 110, 253, 0.8);
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 5px;
            color: white;
            font-size: 18px;
            cursor: pointer;
            transition: 0.3s;
            font-weight: bold;
        }
        
        input[type="submit"]:hover { 
            background-color: rgba(102, 16, 242, 0.9);
            border-color: rgba(255, 255, 255, 0.5);
        }
        
        .error { 
            color: #721c24;
            margin-bottom: 15px;
            padding: 10px;
            background-color: rgba(248, 215, 218, 0.9);
            border: 1px solid rgba(245, 198, 203, 0.9);
            border-radius: 5px;
        }
        
        .link-section {
            margin-top: 20px;
            font-size: 14px;
        }
        
        .link-section a {
            color: #ffffff;
            text-decoration: none;
            font-weight: bold;
        }
        
        .link-section a:hover {
            text-decoration: underline;
        }

        .btn-group {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-top: 20px;
        }

        .btn {
            padding: 12px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 5px;
            font-size: 14px;
            cursor: pointer;
            transition: 0.3s;
            font-weight: bold;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }

        .btn-back {
            background-color: rgba(108, 117, 125, 0.7);
        }

        .btn-back:hover {
            background-color: rgba(108, 117, 125, 0.95);
            border-color: rgba(255, 255, 255, 0.5);
        }
        
        .debug-info {
            background: rgba(0,0,0,0.7);
            color: white;
            padding: 10px;
            border-radius: 5px;
            margin-top: 15px;
            font-size: 12px;
            text-align: left;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <h2>👨‍💼 Admin Login</h2>
        
        <?php 
        if($error != '') { 
            echo '<div class="error">'.$error.'</div>'; 
        } 
        ?>
        
        <!-- Pre-filled test credentials -->
        <form method="POST" action="">
            <input type="email" name="email" placeholder="Enter admin email" required 
                   value="admin@placement.com">
            <input type="password" name="password" placeholder="Enter password" required>
            <input type="submit" name="login" value="Login">
        </form>

        

        <div class="btn-group">
            <a href="../login_selection.php" class="btn btn-back">← Back</a>
        </div>
    </div>
</body>
</html>