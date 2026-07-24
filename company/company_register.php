<?php
include("../db/db_connect.php");
$message = "";

if (isset($_POST['register'])) {
    $company_name = trim($_POST['company_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $phone = trim($_POST['phone']);
    $website = trim($_POST['website']);
    $industry = trim($_POST['industry']);
    
    // Validate inputs
    if (empty($company_name) || empty($email) || empty($password)) {
        $message = "Company Name, Email, and Password are required!";
    } else {
        // Check if email already exists
        $check = $conn->prepare("SELECT id FROM company_users WHERE email = ?");
        
        if (!$check) {
            $message = "Database error: " . $conn->error;
        } else {
            $check->bind_param("s", $email);
            $check->execute();
            $result = $check->get_result();
            
            if ($result->num_rows > 0) {
                $message = "Email already registered!";
            } else {
                // Hash password for security
                $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                
                $insert = $conn->prepare("INSERT INTO company_users(company_name, email, password, phone, website, industry) VALUES(?, ?, ?, ?, ?, ?)");
                
                if (!$insert) {
                    $message = "Database error: " . $conn->error;
                } else {
                    $insert->bind_param("ssssss", $company_name, $email, $hashed_password, $phone, $website, $industry);
                    
                    if ($insert->execute()) {
                        $message = "Registration Successful! You can now login.";
                    } else {
                        $message = "Error: " . $insert->error;
                    }
                    $insert->close();
                }
            }
            $check->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Company Registration</title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            background: url('../uploads/clg_history.jpg') no-repeat center center fixed;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
        }

        .register-box {
            background: #ffffff;
            padding: 40px 50px;
            border-radius: 15px;
            box-shadow: 0px 8px 25px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 450px;
        }

        h2 {
            text-align: center;
            color: #0d6efd;
            margin-bottom: 30px;
        }

        input[type="text"], input[type="email"], input[type="password"] {
            width: 100%;
            padding: 12px;
            margin: 10px 0;
            border: 1px solid #ccc;
            border-radius: 8px;
            box-sizing: border-box;
            font-size: 16px;
        }

        input[type="text"]:focus, input[type="email"]:focus, input[type="password"]:focus {
            outline: none;
            border: 2px solid #0d6efd;
        }

        button {
            width: 100%;
            padding: 12px;
            background: #0d6efd;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 18px;
            cursor: pointer;
            margin-top: 15px;
            transition: 0.3s;
            font-weight: bold;
        }

        button:hover {
            background: #6610f2;
        }

        .message {
            text-align: center;
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 5px;
        }
        
        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .button-group {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-top: 20px;
        }

        .btn {
            padding: 12px;
            border: 2px solid #0d6efd;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            transition: 0.3s;
            font-weight: bold;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .btn-login {
            background-color: #17a2b8;
            color: white;
            border-color: #17a2b8;
        }

        .btn-login:hover {
            background-color: #138496;
            border-color: #138496;
        }

        .btn-back {
            background-color: #6c757d;
            color: white;
            border-color: #6c757d;
        }

        .btn-back:hover {
            background-color: #5a6268;
            border-color: #5a6268;
        }

        .divider {
            margin: 20px 0;
            text-align: center;
            color: #999;
            font-size: 14px;
        }

        .link-section {
            text-align: center;
            margin-top: 15px;
            font-size: 14px;
        }

        .link-section a {
            color: #0d6efd;
            text-decoration: none;
            font-weight: bold;
        }

        .link-section a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

<div class="register-box">
    <h2>Company Registration</h2>

    <?php 
    if($message != "") { 
        $class = (strpos($message, 'Successful') !== false) ? 'success' : 'error';
        echo "<div class='message $class'>$message</div>"; 
    } 
    ?>

    <form method="post" action="">
        <input type="text" name="company_name" placeholder="Company Name" required>
        <input type="email" name="email" placeholder="Email Address" required>
        <input type="password" name="password" placeholder="Password" required>
        <input type="text" name="phone" placeholder="Phone Number">
        <input type="text" name="website" placeholder="Website URL">
        <input type="text" name="industry" placeholder="Industry">
        <button type="submit" name="register">📝 Register</button>
    </form>

    <div class="divider">─────── OR ───────</div>

    

    <div class="link-section">
        <p>Already have an account? <a href="company_login.php">Login here</a></p>
    </div>
</div>

</body>
</html>