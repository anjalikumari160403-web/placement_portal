<?php
session_start();
if (!isset($_SESSION['company_id'])) { 
    header("Location: company_login.php"); 
    exit; 
}
include("../db/db_connect.php");

// Check company status
$company_id = $_SESSION['company_id'];
$status_query = "SELECT status FROM company_users WHERE id = ?";
$stmt = $conn->prepare($status_query);
$stmt->bind_param("i", $company_id);
$stmt->execute();
$status_result = $stmt->get_result();
$company_status = $status_result->fetch_assoc();
$stmt->close();

$current_status = $company_status['status'] ?? 'pending';

// Redirect if not approved
if ($current_status != 'active') {
    $_SESSION['error_message'] = '❌ Your account must be approved to post jobs!';
    header("Location: company_dashboard.php");
    exit;
}

$success = "";
$error = "";

if (isset($_POST['post_job'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $deadline = $_POST['deadline'];
    $salary_range = trim($_POST['salary_range']);
    $job_type = trim($_POST['job_type']);
    $experience_required = trim($_POST['experience_required']);
    $required_skills = trim($_POST['required_skills']);
    $location = trim($_POST['location']);
    $company_id = $_SESSION['company_id'];

    // Validate inputs
    if(empty($title) || empty($description) || empty($deadline)) {
        $error = "Title, Description, and Deadline are required!";
    } else {
        $stmt = $conn->prepare("INSERT INTO job_postings (company_id, job_title, job_description, salary_range, job_type, experience_required, required_skills, location, application_deadline, posted_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        
        if(!$stmt) {
            $error = "Database error: " . $conn->error;
        } else {
            $stmt->bind_param("issssssss", $company_id, $title, $description, $salary_range, $job_type, $experience_required, $required_skills, $location, $deadline);
            
            if($stmt->execute()) {
                $success = "Job posted successfully!";
                // Clear form after successful submission
                $_POST = array();
            } else {
                $error = "Error posting job: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Post Job</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: url('../uploads/clg_history.jpg') no-repeat center center fixed;
            min-height: 100vh;
            padding: 20px;
        }

        .navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 100;
            border-radius: 15px;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .navbar-brand {
            font-size: 20px;
            font-weight: 700;
            color: #667eea;
            display: flex;
            align-items: center;
        }

        .navbar-brand::before {
            content: "👋";
            margin-right: 10px;
            font-size: 24px;
        }

        .navbar-links {
            display: flex;
            gap: 10px;
        }

        .navbar a {
            color: #667eea;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 25px;
            font-weight: 600;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .navbar a::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            transition: left 0.3s ease;
            z-index: -1;
            border-radius: 25px;
        }

        .navbar a:hover::before {
            left: 0;
        }

        .navbar a:hover {
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .container {
            width: 100%;
            max-width: 700px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 40px 50px;
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
        }

        .container:hover {
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.25);
        }

        .header-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 15px;
        }

        h2 {
            text-align: center;
            color: #0d1b2a;
            margin: 0;
            flex: 1;
            min-width: 200px;
            font-size: 32px;
            font-weight: 700;
            text-shadow: 2px 2px 4px rgba(255, 255, 255, 0.5);
        }

        .back-btn {
            padding: 11px 22px;
            background: rgba(108, 117, 125, 0.85);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 10px;
            text-decoration: none;
            font-weight: 700;
            transition: all 0.3s ease;
            cursor: pointer;
            display: inline-block;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
        }

        .back-btn:hover {
            background: rgba(90, 98, 104, 0.95);
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(108, 117, 125, 0.4);
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #0d1b2a;
            font-weight: 700;
            font-size: 15px;
            text-shadow: 1px 1px 2px rgba(255, 255, 255, 0.5);
        }

        input[type="text"], 
        input[type="date"],
        textarea,
        select {
            width: 100%;
            padding: 14px;
            border-radius: 10px;
            border: 2px solid rgba(255, 255, 255, 0.4);
            background: rgba(255, 255, 255, 0.3);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            font-size: 15px;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #1a1a1a;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        input[type="text"]::placeholder,
        textarea::placeholder {
            color: #333;
            opacity: 0.7;
        }

        input[type="text"]:focus,
        input[type="date"]:focus,
        textarea:focus,
        select:focus {
            outline: none;
            border-color: rgba(102, 126, 234, 0.8);
            background: rgba(255, 255, 255, 0.4);
            box-shadow: 0 0 15px rgba(102, 126, 234, 0.3);
        }

        textarea {
            resize: vertical;
            min-height: 130px;
        }

        select {
            cursor: pointer;
        }

        .button-group {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-top: 25px;
        }

        button {
            padding: 14px;
            background: rgba(102, 126, 234, 0.85);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 10px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 700;
            transition: all 0.3s ease;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
        }

        button:hover {
            background: rgba(118, 75, 162, 0.95);
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }

        .btn-cancel {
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

        .btn-cancel:hover {
            background: rgba(90, 98, 104, 0.95);
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(108, 117, 125, 0.4);
        }

        .success {
            text-align: center;
            color: #0a3d0f;
            background: rgba(212, 237, 218, 0.85);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 2px solid rgba(195, 230, 203, 0.6);
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 20px;
            animation: slideIn 0.4s ease-in;
            font-weight: 700;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
        }

        .error {
            text-align: center;
            color: #721c24;
            background: rgba(248, 215, 218, 0.85);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 2px solid rgba(245, 198, 203, 0.6);
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 20px;
            animation: slideIn 0.4s ease-in;
            font-weight: 700;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-15px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .required-note {
            color: #0d1b2a;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 20px;
            text-shadow: 1px 1px 2px rgba(255, 255, 255, 0.3);
        }

        @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
                align-items: flex-start;
                padding: 15px 20px;
            }

            .navbar-links {
                width: 100%;
                flex-wrap: wrap;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .button-group {
                grid-template-columns: 1fr;
            }

            .container {
                margin: 20px 10px;
                padding: 25px;
            }

            .header-section {
                flex-direction: column;
            }

            h2 {
                text-align: center;
                width: 100%;
                font-size: 24px;
            }

            .back-btn {
                width: 100%;
                text-align: center;
            }
        }
    </style>
</head>
<body>
<div class="navbar">
    <div class="navbar-brand">Welcome, <?php echo htmlspecialchars($_SESSION['company_name']); ?></div>
    <div class="navbar-links">
        <a href="company_dashboard.php">🏠 Dashboard</a>
        <a href="view_applications.php">📋 Applications</a>
        <a href="logout.php">🚪 Logout</a>
    </div>
</div>

<div class="container">
    <div class="header-section">
        <h2>📤 Post a New Job</h2>
        <a href="company_dashboard.php" class="back-btn">← Back</a>
    </div>
    
    <p class="required-note">* Required fields</p>
        
    <?php if($success != "") echo "<div class='success'>✓ $success</div>"; ?>
    <?php if($error != "") echo "<div class='error'>✗ $error</div>"; ?>
    
    <form method="post">
        <div class="form-group">
            <label for="title">💼 Job Title *</label>
            <input type="text" id="title" name="title" placeholder="e.g., Senior Developer, Marketing Manager" required>
        </div>

        <div class="form-group">
            <label for="description">📝 Job Description *</label>
            <textarea id="description" name="description" placeholder="Describe the job responsibilities, requirements, and what makes this position unique..." required></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="salary_range">💰 Salary Range</label>
                <input type="text" id="salary_range" name="salary_range" placeholder="e.g., ₹50,000 - ₹80,000">
            </div>

            <div class="form-group">
                <label for="location">📍 Location</label>
                <input type="text" id="location" name="location" placeholder="e.g., Bengaluru, Gurugram">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="job_type">📅 Job Type</label>
                <select id="job_type" name="job_type">
                    <option value="">Select Job Type</option>
                    <option value="Full-time">Full-time</option>
                    <option value="Part-time">Part-time</option>
                    <option value="Contract">Contract</option>
                    <option value="Internship">Internship</option>
                </select>
            </div>

            <div class="form-group">
                <label for="experience_required">⏱️ Experience Required</label>
                <input type="text" id="experience_required" name="experience_required" placeholder="e.g., 2-3 years, Fresher">
            </div>
        </div>

        <div class="form-group">
            <label for="required_skills">🎯 Required Skills</label>
            <input type="text" id="required_skills" name="required_skills" placeholder="e.g., Java, Spring Boot, MySQL, React">
        </div>

        <div class="form-group">
            <label for="deadline">⏰ Application Deadline *</label>
            <input type="date" id="deadline" name="deadline" required>
        </div>

        <div class="button-group">
            <button type="submit" name="post_job">📤 Post Job</button>
            <a href="company_dashboard.php" class="btn-cancel">✖ Cancel</a>
        </div>
    </form>
</div>

</body>
</html>