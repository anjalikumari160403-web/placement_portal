<?php
session_start();
if (!isset($_SESSION['company_id'])) {
    header("Location: company_login.php");
    exit;
}
include("../db/db_connect.php");

// Check database connection
if (!$conn) {
    die("Database connection failed!");
}

$company_id = $_SESSION['company_id'];
$update_message = '';
$error_message = '';

// Fetch current company data
$status_query = "SELECT status, company_name, email, phone, location, contact_person, contact_email, contact_phone, website, industry, company_size, hr_contact_name, hr_phone, description FROM company_users WHERE id = ?";
$stmt = $conn->prepare($status_query);

if (!$stmt) {
    die("Prepare failed: " . htmlspecialchars($conn->error));
}

$stmt->bind_param("i", $company_id);
$stmt->execute();
$status_result = $stmt->get_result();
$company_data = $status_result->fetch_assoc();
$stmt->close();

if (!$company_data) {
    die("Company data not found!");
}

// Handle profile update
if(isset($_POST['update_company_profile'])){
    $company_name = trim($_POST['company_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $contact_person = trim($_POST['contact_person'] ?? '');
    $contact_email = trim($_POST['contact_email'] ?? '');
    $contact_phone = trim($_POST['contact_phone'] ?? '');
    $website = trim($_POST['website'] ?? '');
    $industry = trim($_POST['industry'] ?? '');
    $company_size = trim($_POST['company_size'] ?? '');
    $hr_contact_name = trim($_POST['hr_contact_name'] ?? '');
    $hr_phone = trim($_POST['hr_phone'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if(empty($company_name) || empty($email) || empty($phone)){
        $error_message = "❌ Company Name, Email, and Phone are required!";
    } else {
        $update_query = "UPDATE company_users SET company_name=?, email=?, phone=?, location=?, contact_person=?, contact_email=?, contact_phone=?, website=?, industry=?, company_size=?, hr_contact_name=?, hr_phone=?, description=? WHERE id=?";
        
        $update_stmt = $conn->prepare($update_query);
        
        if(!$update_stmt){
            $error_message = "❌ Database error: " . htmlspecialchars($conn->error);
        } else {
            $update_stmt->bind_param("sssssssssssssi", $company_name, $email, $phone, $location, $contact_person, $contact_email, $contact_phone, $website, $industry, $company_size, $hr_contact_name, $hr_phone, $description, $company_id);
            
            if($update_stmt->execute()){
                $update_message = "✅ Company profile updated successfully!";
                $_SESSION['company_name'] = $company_name;
                
                // Refresh company data
                $company_data['company_name'] = $company_name;
                $company_data['email'] = $email;
                $company_data['phone'] = $phone;
                $company_data['location'] = $location;
                $company_data['contact_person'] = $contact_person;
                $company_data['contact_email'] = $contact_email;
                $company_data['contact_phone'] = $contact_phone;
                $company_data['website'] = $website;
                $company_data['industry'] = $industry;
                $company_data['company_size'] = $company_size;
                $company_data['hr_contact_name'] = $hr_contact_name;
                $company_data['hr_phone'] = $hr_phone;
                $company_data['description'] = $description;
            } else {
                $error_message = "❌ Error updating company profile: " . htmlspecialchars($update_stmt->error);
            }
            $update_stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Company Profile</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
            padding-bottom: 40px;
            position: relative;
        }

        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.3);
            z-index: -1;
        }

        .navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .navbar .welcome {
            font-size: 20px;
            font-weight: 600;
            color: #667eea;
            display: flex;
            align-items: center;
        }

        .navbar .welcome::before {
            content: "👋";
            margin-right: 10px;
            font-size: 24px;
        }

        .navbar .nav-links {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .navbar a {
            color: #667eea;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 25px;
            font-weight: 500;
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
            max-width: 1000px;
            margin: 0 auto;
            padding: 50px 30px;
            position: relative;
            z-index: 1;
        }

        .page-header {
            text-align: center;
            color: white;
            margin-bottom: 40px;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.5);
        }

        .page-header h1 {
            font-size: 42px;
            margin-bottom: 10px;
            font-weight: 700;
        }

        .page-header p {
            font-size: 18px;
            color: rgba(255, 255, 255, 0.9);
            font-weight: 500;
        }

        .success-message, .error-message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            animation: slideDown 0.3s ease-out;
            font-weight: 500;
        }
        .success-message { 
            background: rgba(40, 167, 69, 0.9); 
            border: 2px solid rgba(40, 167, 69, 1); 
            color: white; 
        }
        .error-message { 
            background: rgba(220, 53, 69, 0.9); 
            border: 2px solid rgba(220, 53, 69, 1); 
            color: white; 
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .edit-form-container {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(31, 38, 135, 0.37);
        }

        .edit-form-container h2 {
            color: white;
            margin-bottom: 30px;
            font-size: 28px;
            text-align: center;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            display: block;
            color: rgba(255, 255, 255, 0.9);
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-group input, .form-group textarea {
            padding: 12px;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            background: rgba(255, 255, 255, 0.15);
            color: white;
            font-size: 14px;
            font-family: inherit;
            transition: all 0.3s ease;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .form-group input::placeholder, .form-group textarea::placeholder {
            color: rgba(255, 255, 255, 0.6);
        }

        .form-group input:focus, .form-group textarea:focus {
            outline: none;
            border: 2px solid rgba(102, 126, 234, 0.8);
            background: rgba(255, 255, 255, 0.2);
            box-shadow: 0 0 10px rgba(102, 126, 234, 0.3);
        }

        .full-width {
            grid-column: 1 / -1;
        }

        .button-group {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn {
            padding: 14px 40px;
            border-radius: 30px;
            border: none;
            cursor: pointer;
            font-weight: 600;
            font-size: 16px;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .btn-save {
            background: linear-gradient(135deg, #40a747 0%, #2d7a36 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(64, 167, 73, 0.3);
        }

        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 25px rgba(64, 167, 73, 0.5);
        }

        .btn-cancel {
            background: linear-gradient(135deg, #dc3545 0%, #a02834 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3);
        }

        .btn-cancel:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 25px rgba(220, 53, 69, 0.5);
        }

        .btn-back {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }

        .btn-back:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 25px rgba(102, 126, 234, 0.5);
        }

        .info-box {
            background: rgba(102, 126, 234, 0.15);
            border: 1px solid rgba(102, 126, 234, 0.5);
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 30px;
            color: rgba(255, 255, 255, 0.9);
            font-size: 14px;
            line-height: 1.6;
        }

        .info-box strong {
            color: #667eea;
        }

        @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
                gap: 15px;
                padding: 20px;
            }

            .navbar .nav-links {
                flex-wrap: wrap;
                justify-content: center;
            }

            .page-header h1 {
                font-size: 32px;
            }

            .edit-form-container {
                padding: 20px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .button-group {
                flex-direction: column;
            }

            .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
<div class="navbar">
    <div class="welcome">Welcome, <?php echo htmlspecialchars($_SESSION['company_name'] ?? 'Company'); ?></div>
    <div class="nav-links">
        <a href="company_dashboard.php">🏠 Dashboard</a>
        <a href="post_job.php">📝 Post Job</a>
        <a href="view_applications.php">📋 Applications</a>
        <a href="logout.php">🚪 Logout</a>
    </div>
</div>

<div class="container">
    <div class="page-header">
        <h1>✏️ Edit Company Profile</h1>
        <p>Update your company information</p>
    </div>

    <?php if($update_message): ?>
        <div class="success-message"><?php echo htmlspecialchars($update_message); ?></div>
    <?php endif; ?>

    <?php if($error_message): ?>
        <div class="error-message"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>

    <div class="edit-form-container">
        <div class="info-box">
            <strong>📝 Note:</strong> All changes you make here will be immediately reflected across the student and admin panels. Make sure the information is accurate and up-to-date.
        </div>

        <form method="POST" action="">
            <div class="form-grid">
                <!-- Required Fields Section -->
                <div style="grid-column: 1 / -1; margin-bottom: 20px;">
                    <h3 style="color: #667eea; font-size: 16px; margin-bottom: 15px;">📌 Required Information</h3>
                </div>

                <div class="form-group">
                    <label for="company_name">Company Name *</label>
                    <input type="text" id="company_name" name="company_name" value="<?php echo htmlspecialchars($company_data['company_name'] ?? ''); ?>" required placeholder="Enter your company name">
                </div>

                <div class="form-group">
                    <label for="email">Company Email *</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($company_data['email'] ?? ''); ?>" required placeholder="Enter company email">
                </div>

                <div class="form-group">
                    <label for="phone">Company Phone *</label>
                    <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($company_data['phone'] ?? ''); ?>" required placeholder="Enter phone number">
                </div>

                <!-- Business Information Section -->
                <div style="grid-column: 1 / -1; margin-top: 30px; margin-bottom: 20px;">
                    <h3 style="color: #667eea; font-size: 16px; margin-bottom: 15px;">🏢 Business Information</h3>
                </div>

                <div class="form-group">
                    <label for="location">Location</label>
                    <input type="text" id="location" name="location" value="<?php echo htmlspecialchars($company_data['location'] ?? ''); ?>" placeholder="Enter company location">
                </div>

                <div class="form-group">
                    <label for="website">Website</label>
                    <input type="text" id="website" name="website" value="<?php echo htmlspecialchars($company_data['website'] ?? ''); ?>" placeholder="https://example.com">
                </div>

                <div class="form-group">
                    <label for="industry">Industry</label>
                    <input type="text" id="industry" name="industry" value="<?php echo htmlspecialchars($company_data['industry'] ?? ''); ?>" placeholder="E.g., Technology, Finance">
                </div>

                <div class="form-group">
                    <label for="company_size">Company Size</label>
                    <input type="text" id="company_size" name="company_size" value="<?php echo htmlspecialchars($company_data['company_size'] ?? ''); ?>" placeholder="E.g., 100-500 employees">
                </div>

                <!-- Contact Person Section -->
                <div style="grid-column: 1 / -1; margin-top: 30px; margin-bottom: 20px;">
                    <h3 style="color: #667eea; font-size: 16px; margin-bottom: 15px;">👤 Contact Person</h3>
                </div>

                <div class="form-group">
                    <label for="contact_person">Contact Person Name</label>
                    <input type="text" id="contact_person" name="contact_person" value="<?php echo htmlspecialchars($company_data['contact_person'] ?? ''); ?>" placeholder="Full name">
                </div>

                <div class="form-group">
                    <label for="contact_email">Contact Email</label>
                    <input type="email" id="contact_email" name="contact_email" value="<?php echo htmlspecialchars($company_data['contact_email'] ?? ''); ?>" placeholder="Contact email address">
                </div>

                <div class="form-group">
                    <label for="contact_phone">Contact Phone</label>
                    <input type="text" id="contact_phone" name="contact_phone" value="<?php echo htmlspecialchars($company_data['contact_phone'] ?? ''); ?>" placeholder="Contact phone number">
                </div>

                <!-- HR Section -->
                <div style="grid-column: 1 / -1; margin-top: 30px; margin-bottom: 20px;">
                    <h3 style="color: #667eea; font-size: 16px; margin-bottom: 15px;">👨‍💼 HR Department</h3>
                </div>

                <div class="form-group">
                    <label for="hr_contact_name">HR Contact Name</label>
                    <input type="text" id="hr_contact_name" name="hr_contact_name" value="<?php echo htmlspecialchars($company_data['hr_contact_name'] ?? ''); ?>" placeholder="HR person name">
                </div>

                <div class="form-group">
                    <label for="hr_phone">HR Contact Phone</label>
                    <input type="text" id="hr_phone" name="hr_phone" value="<?php echo htmlspecialchars($company_data['hr_phone'] ?? ''); ?>" placeholder="HR phone number">
                </div>

                <!-- Description Section -->
                <div style="grid-column: 1 / -1; margin-top: 30px; margin-bottom: 20px;">
                    <h3 style="color: #667eea; font-size: 16px; margin-bottom: 15px;">📄 Company Description</h3>
                </div>

                <div class="form-group full-width">
                    <label for="description">Company Description</label>
                    <textarea id="description" name="description" placeholder="Tell us about your company, mission, and culture..."><?php echo htmlspecialchars($company_data['description'] ?? ''); ?></textarea>
                </div>
            </div>

            <div class="button-group">
                <button type="submit" name="update_company_profile" class="btn btn-save">💾 Save Changes</button>
                <a href="company_dashboard.php" class="btn btn-back">← Back to Dashboard</a>
            </div>
        </form>
    </div>
</div>

</body>
</html>