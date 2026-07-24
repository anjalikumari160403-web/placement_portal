<?php
session_start();
include('../db/db_connect.php');

$error = '';

// Check if redirected due to rejection
if(isset($_GET['rejected']) && $_GET['rejected'] == 1){
    $error = "❌ Your application has been rejected by the admin. Your session has been terminated. Please contact the administration for more details.";
}

if(isset($_POST['login'])){
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    // Validate inputs
    if(empty($email) || empty($password)){
        $error = "Email and Password are required!";
    } else {
        // Use prepared statements to prevent SQL injection
        $stmt = $conn->prepare("SELECT id, name, email, password, COALESCE(application_status, 'Pending') as application_status FROM student_users WHERE email = ?");
        
        if(!$stmt){
            $error = "Database error: " . $conn->error;
        } else {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if($result->num_rows == 1){
                $row = $result->fetch_assoc();
                
                // Verify password using bcrypt
                if(password_verify($password, $row['password'])){
                    // Check if application is rejected
                    if($row['application_status'] == 'Rejected'){
                        $error = "❌ Your application has been rejected by the admin. You are not allowed to log in. Please contact the administration for more details.";
                    } else {
                        $_SESSION['student_id'] = $row['id'];
                        $_SESSION['student_name'] = $row['name'];
                        $_SESSION['student_email'] = $row['email'];
                        $_SESSION['application_status'] = $row['application_status'];
                        header("Location: dashboard.php");
                        exit();
                    }
                } else {
                    $error = "Invalid Email or Password";
                }
            } else {
                $error = "Invalid Email or Password";
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Student Login</title>
    <style>
        body {
            font-family: Arial, sans-serif;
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

        .button-group {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-top: 20px;
        }

        .btn {
            padding: 12px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            transition: 0.3s;
            font-weight: bold;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }

        .btn-register {
            background-color: rgba(40, 167, 69, 0.7);
        }

        .btn-register:hover {
            background-color: rgba(40, 167, 69, 0.95);
            border-color: rgba(255, 255, 255, 0.5);
        }

        .btn-back {
            background-color: rgba(108, 117, 125, 0.7);
        }

        .btn-back:hover {
            background-color: rgba(108, 117, 125, 0.95);
            border-color: rgba(255, 255, 255, 0.5);
        }

        .divider {
            margin: 20px 0;
            text-align: center;
            color: rgba(255, 255, 255, 0.7);
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <h2>Student Login</h2>
        <?php 
        if($error != '') { 
            echo '<div class="error">'.$error.'</div>'; 
        } 
        ?>
        <form method="POST" action="">
            <input type="email" name="email" placeholder="Enter your email" required>
            <input type="password" name="password" placeholder="Enter your password" required>
            <input type="submit" name="login" value="Login">
        </form>

        <div class="divider">─────── OR ───────</div>

        <div class="button-group">
            <a href="student_register.php" class="btn btn-register">📝 New Registration</a>
            <a href="../login_selection.php" class="btn btn-back">← Back</a>
        </div>

        
    </div>
</body>
</html>
