<?php
session_start();
if(!isset($_SESSION['student_id'])){
    header("Location: student_login.php");
    exit();
}

include("../db/db_connect.php");

$student_id = $_SESSION['student_id'];
$message = "";
$error = "";

// Create uploads directory if it doesn't exist
$upload_dir = "../uploads/cv/";
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// Fetch student details using prepared statements
$fetch_stmt = $conn->prepare("SELECT id, name, email, phone, dob, gender, department, cgpa, skills, cv_file FROM student_users WHERE id = ?");

if(!$fetch_stmt) {
    die("Database error: " . $conn->error);
}

$fetch_stmt->bind_param("i", $student_id);
$fetch_stmt->execute();
$result = $fetch_stmt->get_result();

if($result->num_rows == 0) {
    die("Student profile not found!");
}

$student = $result->fetch_assoc();

// Update student details using prepared statements
if(isset($_POST['update'])){
    $name = trim($_POST['name']);
    $department = trim($_POST['department']);
    $phone = trim($_POST['phone']);
    $dob = trim($_POST['dob']);
    $gender = trim($_POST['gender']);
    $cgpa = trim($_POST['cgpa']);
    $skills = trim($_POST['skills']);
    $cv_file = $student['cv_file']; // Keep existing CV by default

    // Validate inputs
    if(empty($name) || empty($department)) {
        $error = "❌ Name and Department are required!";
    } else if(!empty($cgpa) && (!is_numeric($cgpa) || $cgpa < 0 || $cgpa > 10)) {
        $error = "❌ CGPA must be a number between 0 and 4!";
    } else if(!empty($phone) && !preg_match('/^[0-9\-\+\s\(\)]{10,}$/', $phone)) {
        $error = "❌ Invalid phone number format!";
    } else {
        // Handle CV upload
        if(isset($_FILES['cv']) && $_FILES['cv']['error'] == 0) {
            $allowed = array('pdf', 'doc', 'docx');
            $filename = $_FILES['cv']['name'];
            $ext = pathinfo($filename, PATHINFO_EXTENSION);

            // Validate file extension
            if(!in_array(strtolower($ext), $allowed)) {
                $error = "❌ Invalid file type! Only PDF, DOC, DOCX allowed.";
            } else if($_FILES['cv']['size'] > 5242880) { // 5MB limit
                $error = "❌ File size exceeds 5MB limit!";
            } else {
                // Generate unique filename
                $new_filename = "CV_" . $student_id . "_" . time() . "." . $ext;
                $filepath = $upload_dir . $new_filename;

                // Delete old CV if exists
                if($student['cv_file'] && file_exists($upload_dir . $student['cv_file'])) {
                    unlink($upload_dir . $student['cv_file']);
                }

                // Upload new CV
                if(move_uploaded_file($_FILES['cv']['tmp_name'], $filepath)) {
                    $cv_file = $new_filename;
                } else {
                    $error = "❌ Failed to upload CV. Please try again.";
                }
            }
        }

        // Update profile if no error
        if(empty($error)) {
            $update_stmt = $conn->prepare("UPDATE student_users SET name = ?, department = ?, phone = ?, dob = ?, gender = ?, cgpa = ?, skills = ?, cv_file = ? WHERE id = ?");
            
            if(!$update_stmt) {
                $error = "❌ Database error: " . $conn->error;
            } else {
                $update_stmt->bind_param("ssssssssi", $name, $department, $phone, $dob, $gender, $cgpa, $skills, $cv_file, $student_id);
                
                if($update_stmt->execute()) {
                    $message = "✅ Profile updated successfully!";
                    // Refresh student data
                    $fetch_stmt->execute();
                    $result = $fetch_stmt->get_result();
                    $student = $result->fetch_assoc();
                } else {
                    $error = "❌ Error updating profile: " . $update_stmt->error;
                }
                $update_stmt->close();
            }
        }
    }
}

// Handle CV download
if(isset($_GET['download_cv']) && $_GET['download_cv'] == 1 && $student['cv_file']) {
    $filepath = $upload_dir . $student['cv_file'];
    if(file_exists($filepath)) {
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($filepath) . '"');
        header('Content-Length: ' . filesize($filepath));
        readfile($filepath);
        exit;
    }
}

// Handle CV delete
if(isset($_GET['delete_cv']) && $_GET['delete_cv'] == 1 && $student['cv_file']) {
    $filepath = $upload_dir . $student['cv_file'];
    if(file_exists($filepath)) {
        unlink($filepath);
    }
    
    $delete_stmt = $conn->prepare("UPDATE student_users SET cv_file = NULL WHERE id = ?");
    $delete_stmt->bind_param("i", $student_id);
    $delete_stmt->execute();
    $delete_stmt->close();
    
    $message = "✅ CV deleted successfully!";
    $fetch_stmt->execute();
    $result = $fetch_stmt->get_result();
    $student = $result->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Profile</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: url('../uploads/clg_history.jpg') no-repeat center center fixed;
            background-size: cover;
            min-height: 100vh;
            padding: 20px;
        }

        /* Glass overlay for better readability */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.3);
            z-index: -1;
        }

        .navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            padding: 18px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
            z-index: 1000;
        }

        .navbar-brand {
            font-size: 24px;
            font-weight: 700;
            color: #fff;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }

        .navbar-links {
            display: flex;
            gap: 15px;
        }

        .navbar a {
            color: white;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            padding: 10px 18px;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
        }

        .navbar a:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(255, 215, 0, 0.3);
            border-color: #FFD700;
        }

        .container {
            background: rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 40px 50px;
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 600px;
            margin: 100px auto 40px;
            text-align: left;
            transition: all 0.3s ease;
        }

        .container:hover {
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.25);
        }

        h2 {
            color: #0d1b2a;
            margin-bottom: 30px;
            text-align: center;
            border-bottom: 3px solid rgba(255, 215, 0, 0.6);
            padding-bottom: 15px;
            font-size: 32px;
            font-weight: 700;
            text-shadow: 2px 2px 4px rgba(255, 255, 255, 0.5);
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            color: #0d1b2a;
            font-weight: 700;
            margin-bottom: 8px;
            font-size: 15px;
            text-shadow: 1px 1px 2px rgba(255, 255, 255, 0.5);
        }

        input[type="text"],
        input[type="email"],
        input[type="date"],
        input[type="number"],
        input[type="file"],
        select,
        textarea {
            width: 100%;
            padding: 14px;
            margin-bottom: 5px;
            border-radius: 10px;
            border: 2px solid rgba(255, 255, 255, 0.4);
            background: rgba(255, 255, 255, 0.3);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            font-size: 15px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            box-sizing: border-box;
            color: #1a1a1a;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        input[type="text"]::placeholder,
        input[type="email"]::placeholder,
        input[type="date"]::placeholder,
        input[type="number"]::placeholder,
        textarea::placeholder {
            color: #333;
            opacity: 0.7;
        }

        input[type="text"]:focus,
        input[type="email"]:focus,
        input[type="date"]:focus,
        input[type="number"]:focus,
        input[type="file"]:focus,
        select:focus,
        textarea:focus {
            outline: none;
            border-color: rgba(255, 215, 0, 0.8);
            background: rgba(255, 255, 255, 0.4);
            box-shadow: 0 0 15px rgba(255, 215, 0, 0.3);
        }

        select {
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%231a1a1a' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 10px center;
            background-size: 1.5em;
            padding-right: 2.5em;
        }

        select option {
            background: white;
            color: #1a1a1a;
        }

        textarea {
            resize: vertical;
            min-height: 100px;
        }

        .message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 10px;
            text-align: center;
            font-weight: 700;
            animation: slideIn 0.4s ease-in;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 2px solid;
        }

        .message.success {
            background: rgba(212, 237, 218, 0.85);
            color: #0a3d0f;
            border-color: rgba(195, 230, 203, 0.6);
        }

        .message.error {
            background: rgba(248, 215, 218, 0.85);
            color: #721c24;
            border-color: rgba(245, 198, 203, 0.6);
        }

        .button-group {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-top: 25px;
        }

        button {
            padding: 14px;
            background: rgba(30, 60, 114, 0.85);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 10px;
            font-size: 16px;
            cursor: pointer;
            font-weight: 700;
            transition: all 0.3s ease;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
        }

        button:hover {
            background: rgba(42, 82, 152, 0.95);
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(30, 60, 114, 0.4);
        }

        .btn-back {
            background: rgba(108, 117, 125, 0.85);
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 14px;
            border-radius: 10px;
            font-weight: 700;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
        }

        .btn-back:hover {
            background: rgba(90, 98, 104, 0.95);
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(108, 117, 125, 0.4);
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-15px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .info-text {
            font-size: 13px;
            color: #1a1a1a;
            margin-top: 5px;
            font-weight: 500;
            text-shadow: 1px 1px 2px rgba(255, 255, 255, 0.3);
        }

        .cv-section {
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            padding: 20px;
            border-radius: 12px;
            margin: 25px 0;
            border: 2px dashed rgba(255, 215, 0, 0.5);
            transition: all 0.3s ease;
        }

        .cv-section:hover {
            background: rgba(255, 255, 255, 0.3);
            border-color: rgba(255, 215, 0, 0.7);
        }

        .cv-section h3 {
            color: #0d1b2a;
            margin-bottom: 15px;
            font-size: 18px;
            font-weight: 700;
            text-shadow: 1px 1px 2px rgba(255, 255, 255, 0.5);
        }

        .cv-status {
            padding: 12px;
            background: rgba(231, 243, 255, 0.8);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            color: #004085;
            border-radius: 8px;
            margin-bottom: 12px;
            font-size: 14px;
            border: 1px solid rgba(179, 217, 255, 0.6);
            font-weight: 600;
        }

        .cv-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-top: 12px;
        }

        .cv-actions a,
        .cv-actions button {
            padding: 10px;
            font-size: 14px;
            text-align: center;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
            font-weight: 700;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.2);
        }

        .cv-download {
            background: rgba(40, 167, 69, 0.85);
            color: white;
        }

        .cv-download:hover {
            background: rgba(32, 201, 151, 0.95);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.4);
        }

        .cv-delete {
            background: rgba(220, 53, 69, 0.85);
            color: white;
        }

        .cv-delete:hover {
            background: rgba(200, 35, 51, 0.95);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(220, 53, 69, 0.4);
        }

        .file-input-wrapper {
            position: relative;
            overflow: hidden;
            display: inline-block;
            width: 100%;
        }

        .file-input-wrapper input[type=file] {
            position: absolute;
            left: -9999px;
        }

        .file-input-label {
            display: block;
            padding: 14px;
            background: rgba(255, 255, 255, 0.3);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 2px dashed rgba(255, 215, 0, 0.5);
            border-radius: 10px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            color: #0d1b2a;
            font-weight: 700;
            text-shadow: 1px 1px 2px rgba(255, 255, 255, 0.5);
        }

        .file-input-label:hover {
            background: rgba(255, 255, 255, 0.4);
            border-color: rgba(255, 215, 0, 0.8);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(255, 215, 0, 0.3);
        }

        @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
                gap: 10px;
                padding: 15px 20px;
            }

            .navbar-links {
                width: 100%;
                flex-wrap: wrap;
                justify-content: center;
            }

            .container {
                padding: 25px;
                margin-top: 120px;
            }

            h2 {
                font-size: 24px;
            }

            .button-group,
            .cv-actions {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
<div class="navbar">
    <div class="navbar-brand">👨‍🎓 Student Profile</div>
    <div class="navbar-links">
        <a href="dashboard.php">🏠 Dashboard</a>
        <a href="logout.php">🚪 Logout</a>
    </div>
</div>

<div class="container">
    <h2>📝 My Profile</h2>
    
    <?php 
    if($message != "") {
        echo "<div class='message success'>$message</div>";
    }
    if($error != "") {
        echo "<div class='message error'>$error</div>";
    }
    ?>
    
    <form method="post" action="" enctype="multipart/form-data">
        <div class="form-group">
            <label for="name">👤 Full Name *</label>
            <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($student['name']); ?>" placeholder="Enter your full name" required>
        </div>

        <div class="form-group">
            <label for="email">📧 Email Address</label>
            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($student['email']); ?>" placeholder="Email" disabled>
            <p class="info-text">🔒 Email cannot be changed</p>
        </div>

        <div class="form-group">
            <label for="phone">📱 Phone Number</label>
            <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($student['phone'] ?? ''); ?>" placeholder="Enter your phone number (e.g., +91-9876543210)">
        </div>

        <div class="form-group">
            <label for="department">🎓 Department/Branch *</label>
            <input type="text" id="department" name="department" value="<?php echo htmlspecialchars($student['department'] ?? ''); ?>" placeholder="e.g., Computer Science, Electronics" required>
        </div>

        <div class="form-group">
            <label for="dob">🎂 Date of Birth</label>
            <input type="date" id="dob" name="dob" value="<?php echo htmlspecialchars($student['dob'] ?? ''); ?>">
            <p class="info-text">📅 You can now edit your date of birth</p>
        </div>

        <div class="form-group">
            <label for="gender">👥 Gender</label>
            <select id="gender" name="gender">
                <option value="">-- Select Gender --</option>
                <option value="Male" <?php echo ($student['gender'] == 'Male') ? 'selected' : ''; ?>>Male</option>
                <option value="Female" <?php echo ($student['gender'] == 'Female') ? 'selected' : ''; ?>>Female</option>
                <option value="Other" <?php echo ($student['gender'] == 'Other') ? 'selected' : ''; ?>>Other</option>
            </select>
            <p class="info-text">✏️ You can now edit your gender</p>
        </div>

        <div class="form-group">
            <label for="cgpa">📊 CGPA</label>
            <input type="number" id="cgpa" name="cgpa" value="<?php echo htmlspecialchars($student['cgpa'] ?? ''); ?>" placeholder="Your CGPA (0.00 - 10.00)" min="0" max="10" step="0.01">
            <p class="info-text">✏️ You can now edit your CGPA (0.00 - 10.00)</p>
        </div>

        <div class="form-group">
            <label for="skills">💡 Skills</label>
            <textarea id="skills" name="skills" placeholder="Enter your skills (e.g., Java, Python, MySQL, Leadership)"><?php echo htmlspecialchars($student['skills'] ?? ''); ?></textarea>
            <p class="info-text">Separate multiple skills with commas</p>
        </div>

        <!-- CV Upload Section -->
        <div class="cv-section">
            <h3>📄 Upload Your CV</h3>
            
            <?php if($student['cv_file']): ?>
                <div class="cv-status">
                    ✅ CV Uploaded: <strong><?php echo htmlspecialchars($student['cv_file']); ?></strong>
                </div>
                <div class="cv-actions">
                    <a href="?download_cv=1" class="cv-download">⬇ Download CV</a>
                    <a href="?delete_cv=1" class="cv-delete" onclick="return confirm('Delete your CV?')">🗑 Delete CV</a>
                </div>
                <p class="info-text" style="margin-top: 12px;">📝 Upload a new CV to replace the existing one</p>
            <?php else: ?>
                <p class="info-text">⚠️ No CV uploaded yet. Upload your CV to increase your chances of getting selected.</p>
            <?php endif; ?>

            <div class="form-group" style="margin-top: 15px;">
                <div class="file-input-wrapper">
                    <input type="file" id="cv" name="cv" accept=".pdf,.doc,.docx">
                    <label for="cv" class="file-input-label">
                        📁 Click to select CV (PDF, DOC, DOCX - Max 5MB)
                    </label>
                </div>
                <p class="info-text">📋 Supported formats: PDF, DOC, DOCX | Maximum size: 5MB</p>
            </div>
        </div>

        <div class="button-group">
            <button type="submit" name="update">💾 Update Profile</button>
            <a href="dashboard.php" class="btn-back">← Back to Dashboard</a>
        </div>
    </form>
</div>

<?php $fetch_stmt->close(); ?>
</body>
</html>