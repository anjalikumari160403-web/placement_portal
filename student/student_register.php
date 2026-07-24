<?php
// Show all errors
error_reporting(E_ALL);
ini_set('display_errors', 1);

include("../db/db_connect.php");
$message = "";

if (isset($_POST['register'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $enrollment_number = trim($_POST['enrollment_number'] ?? '');
    
    // Validate inputs
    if (empty($name) || empty($email) || empty($password)) {
        $message = "Name, Email, and Password are required!";
    } else if (empty($enrollment_number)) {
        $message = "Enrollment Number is required!";
    } else {
        // Use prepared statements to prevent SQL injection
        $check = $conn->prepare("SELECT id FROM student_users WHERE email = ? OR enrollment_number = ?");
        
        if (!$check) {
            $message = "Database error: " . $conn->error;
        } else {
            $check->bind_param("ss", $email, $enrollment_number);
            $check->execute();
            $result = $check->get_result();
            
            if ($result->num_rows > 0) {
                $message = "Email or Enrollment Number already registered!";
            } else {
                // Hash password for security
                $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                
                $insert = $conn->prepare("INSERT INTO student_users(name, email, password, enrollment_number) VALUES(?, ?, ?, ?)");
                
                if (!$insert) {
                    $message = "Database error: " . $conn->error;
                } else {
                    $insert->bind_param("ssss", $name, $email, $hashed_password, $enrollment_number);
                    
                    if ($insert->execute()) {
                        $message = "✓ Registration Successful! You can now login.";
                        // Clear form
                        $_POST = array();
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        /* Background and page style */
        body {
            font-family: 'Arial', sans-serif;
            background: url('../uploads/clg_history.jpg') no-repeat center center fixed;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        /* Registration box */
        .register-box {
            background: #ffffff;
            padding: 40px 50px;
            border-radius: 15px;
            box-shadow: 0px 8px 25px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 450px;
            animation: slideUp 0.5s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        h2 {
            text-align: center;
            color: #1e3c72;
            margin-bottom: 30px;
            font-size: 28px;
            border-bottom: 3px solid #1e3c72;
            padding-bottom: 15px;
        }

        /* Input style */
        input[type="text"], 
        input[type="email"], 
        input[type="password"] {
            width: 100%;
            padding: 12px 15px;
            margin: 10px 0;
            border: 1px solid #ddd;
            border-radius: 8px;
            box-sizing: border-box;
            font-size: 16px;
            transition: 0.3s;
        }

        input[type="text"]:focus,
        input[type="email"]:focus, 
        input[type="password"]:focus {
            outline: none;
            border-color: #1e3c72;
            box-shadow: 0 0 5px rgba(30, 60, 114, 0.3);
        }

        .button-group {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-top: 20px;
        }

        button {
            padding: 12px;
            background: #1e3c72;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            font-weight: bold;
            transition: 0.3s;
        }

        button:hover {
            background: #16325c;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(30, 60, 114, 0.3);
        }

        button:active {
            transform: translateY(0);
        }

        /* Back button style */
        .back-btn {
            background: #6c757d;
        }

        .back-btn:hover {
            background: #5a6268;
        }

        /* Message style */
        .message {
            text-align: center;
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 5px;
            font-weight: bold;
            animation: slideIn 0.3s ease-in;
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

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .form-group {
            margin-bottom: 5px;
        }

        .form-group label {
            display: block;
            color: #333;
            font-weight: bold;
            margin-bottom: 3px;
            font-size: 13px;
        }

        /* Responsive for small screens */
        @media(max-width: 450px){
            .register-box {
                padding: 30px 20px;
            }

            h2 {
                font-size: 22px;
            }

            .button-group {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

<div class="register-box">
    <h2>📝 Student Registration</h2>

    <?php 
    if($message != "") { 
        $class = (strpos($message, 'Successful') !== false) ? 'success' : 'error';
        echo "<div class='message $class'>$message</div>"; 
    } 
    ?>

    <form method="post" action="">
        <div class="form-group">
            <label for="name">Full Name *</label>
            <input type="text" id="name" name="name" placeholder="Enter your full name" required>
        </div>

        <div class="form-group">
            <label for="enrollment">Enrollment Number *</label>
            <input type="text" id="enrollment" name="enrollment_number" placeholder="e.g., CS2024001" required>
        </div>

        <div class="form-group">
            <label for="email">Email Address *</label>
            <input type="email" id="email" name="email" placeholder="Enter your email" required>
        </div>

        <div class="form-group">
            <label for="password">Password *</label>
            <input type="password" id="password" name="password" placeholder="Enter a strong password" required>
        </div>

        <div class="button-group">
            <button type="submit" name="register">✓ Register</button>
            <button type="button" class="back-btn" onclick="window.location.href='student_login.php'">← Back to Login</button>
        </div>
    </form>
</div>

</body>
</html>