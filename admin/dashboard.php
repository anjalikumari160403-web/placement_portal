<?php
session_start();
include('../db/db_connect.php');

// Auto-migrate: add new student columns if missing
include('../db/migrate_student_columns.php');

if(!isset($_SESSION['admin_id'])){
    header("Location: admin_login.php");
    exit();
}

$admin_name = $_SESSION['admin_name'];
$tab = isset($_GET['tab']) ? $_GET['tab'] : 'dashboard';
$success_message = '';
$error_message = '';

// Handle add student
if(isset($_POST['add_student'])){
    $student_name = trim($_POST['student_name']);
    $student_email = trim($_POST['student_email']);
    $student_password = $_POST['student_password'];
    $student_phone = trim($_POST['student_phone'] ?? '');
    $student_course = trim($_POST['student_course'] ?? '');
    $student_enrollment = trim($_POST['student_enrollment'] ?? '');

    if(empty($student_name) || empty($student_email) || empty($student_password)){
        $error_message = "Student Name, Email, and Password are required!";
    } elseif(strlen($student_password) < 6){
        $error_message = "Password must be at least 6 characters!";
    } elseif(!filter_var($student_email, FILTER_VALIDATE_EMAIL)){
        $error_message = "Invalid email format!";
    } else {
        $check_stmt = $conn->prepare("SELECT id FROM student_users WHERE email = ?");
        $check_stmt->bind_param("s", $student_email);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if($check_result->num_rows > 0){
            $error_message = "This student email is already registered!";
        } else {
            $hashed_password = password_hash($student_password, PASSWORD_BCRYPT);
            $stmt = $conn->prepare("INSERT INTO student_users (name, email, password, phone, course, enrollment_number, application_status, registration_date) VALUES (?, ?, ?, ?, ?, ?, 'Pending', NOW())");
            if($stmt){
                $stmt->bind_param("ssssss", $student_name, $student_email, $hashed_password, $student_phone, $student_course, $student_enrollment);
                if($stmt->execute()){
                    $success_message = "✅ Student added successfully!";
                } else {
                    $error_message = "Error adding student: " . $stmt->error;
                }
                $stmt->close();
            }
        }
        $check_stmt->close();
    }
}

// Handle edit student
if(isset($_POST['edit_student'])){
    $sid = intval($_POST['student_id']);
    $student_name = trim($_POST['student_name']);
    $student_email = trim($_POST['student_email']);
    $student_phone = trim($_POST['student_phone'] ?? '');
    $student_course = trim($_POST['student_course'] ?? '');
    $student_enrollment = trim($_POST['student_enrollment'] ?? '');

    if(empty($student_name) || empty($student_email)){
        $error_message = "Student Name and Email are required!";
    } else {
        $stmt = $conn->prepare("UPDATE student_users SET name=?, email=?, phone=?, course=?, enrollment_number=? WHERE id=?");
        if($stmt){
            $stmt->bind_param("sssssi", $student_name, $student_email, $student_phone, $student_course, $student_enrollment, $sid);
            if($stmt->execute()){
                $success_message = "✅ Student updated successfully!";
            } else {
                $error_message = "Error updating student: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}

// Handle student status update
if(isset($_POST['update_student_status'])){
    $sid = intval($_POST['student_id']);
    $new_status = trim($_POST['new_student_status']);
    if(in_array($new_status, ['Pending', 'Approved', 'Rejected'])){
        $stmt = $conn->prepare("UPDATE student_users SET application_status=? WHERE id=?");
        if($stmt){
            $stmt->bind_param("si", $new_status, $sid);
            if($stmt->execute()){
                $success_message = "✅ Student status updated to $new_status!";
            } else {
                $error_message = "Error updating status: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}

// Handle status update (Accept/Reject)
if(isset($_POST['update_status'])){
    $company_id = intval($_POST['company_id']);
    $new_status = trim($_POST['new_status']);
    
    if(in_array($new_status, ['active', 'pending', 'inactive'])){
        $stmt = $conn->prepare("UPDATE company_users SET status=?, updated_at=CURRENT_TIMESTAMP WHERE id=?");
        if($stmt){
            $stmt->bind_param("si", $new_status, $company_id);
            if($stmt->execute()){
                if($new_status == 'active'){
                    $success_message = "✅ Company ACCEPTED! Status changed to Active.";
                } elseif($new_status == 'inactive'){
                    $success_message = "❌ Company REJECTED! Status changed to Inactive.";
                } else {
                    $success_message = "Company status updated to: " . ucfirst($new_status);
                }
            } else {
                $error_message = "Error updating status: " . $stmt->error;
            }
            $stmt->close();
        }
    } else {
        $error_message = "Invalid status value!";
    }
}

// Handle delete operations
if(isset($_POST['delete_type'])){
    $delete_type = $_POST['delete_type'];
    $delete_id = intval($_POST['delete_id']);
    
    if($delete_type == 'company'){
        $stmt = $conn->prepare("DELETE FROM company_users WHERE id = ?");
        if($stmt){
            $stmt->bind_param("i", $delete_id);
            if($stmt->execute()){
                $success_message = "Company deleted successfully!";
            } else {
                $error_message = "Error deleting company: " . $stmt->error;
            }
            $stmt->close();
        }
    } elseif($delete_type == 'student'){
        $stmt = $conn->prepare("DELETE FROM student_users WHERE id = ?");
        if($stmt){
            $stmt->bind_param("i", $delete_id);
            if($stmt->execute()){
                $success_message = "Student deleted successfully!";
            } else {
                $error_message = "Error deleting student: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}

// Handle add company
if(isset($_POST['add_company'])){
    $company_name = trim($_POST['company_name']);
    $email = trim($_POST['email']);
    $company_password = $_POST['company_password'] ?? '';
    $phone = trim($_POST['phone']);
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
    
    if(empty($company_name) || empty($email) || empty($phone) || empty($company_password)){
        $error_message = "Company Name, Email, Password, and Phone are required!";
    } elseif(strlen($company_password) < 6){
        $error_message = "Password must be at least 6 characters!";
    } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)){
        $error_message = "Invalid email format!";
    } else {
        $check_stmt = $conn->prepare("SELECT id FROM company_users WHERE email = ?");
        $check_stmt->bind_param("s", $email);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if($check_result->num_rows > 0){
            $error_message = "This company email is already registered!";
        } else {
            $password = password_hash($company_password, PASSWORD_BCRYPT);
            $stmt = $conn->prepare("INSERT INTO company_users (company_name, email, password, phone, location, contact_person, contact_email, contact_phone, website, industry, company_size, hr_contact_name, hr_phone, description, status, is_active, is_verified) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', 1, 0)");
            
            if($stmt){
                $stmt->bind_param("ssssssssssssss", $company_name, $email, $password, $phone, $location, $contact_person, $contact_email, $contact_phone, $website, $industry, $company_size, $hr_contact_name, $hr_phone, $description);
                if($stmt->execute()){
                    $success_message = "✅ Company added successfully! They can login with email & password.";
                } else {
                    $error_message = "Error adding company: " . $stmt->error;
                }
                $stmt->close();
            }
        }
        $check_stmt->close();
    }
}

// Handle edit company
if(isset($_POST['edit_company'])){
    $company_id = intval($_POST['company_id']);
    $company_name = trim($_POST['company_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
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
        $error_message = "Company Name, Email, and Phone are required!";
    } else {
        $stmt = $conn->prepare("UPDATE company_users SET company_name=?, email=?, phone=?, location=?, contact_person=?, contact_email=?, contact_phone=?, website=?, industry=?, company_size=?, hr_contact_name=?, hr_phone=?, description=? WHERE id=?");
        if($stmt){
            $stmt->bind_param("sssssssssssssi", $company_name, $email, $phone, $location, $contact_person, $contact_email, $contact_phone, $website, $industry, $company_size, $hr_contact_name, $hr_phone, $description, $company_id);
            if($stmt->execute()){
                $success_message = "Company updated successfully!";
            } else {
                $error_message = "Error updating company: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}

// Fetch all companies
$companies_count = 0;
$active_companies = 0;
$pending_companies = 0;
$inactive_companies = 0;
$companies_list = [];

$companies_query = "SELECT 
    id,
    company_name,
    email,
    phone,
    location,
    contact_person,
    contact_email,
    contact_phone,
    website,
    industry,
    company_size,
    hr_contact_name,
    hr_phone,
    description,
    COALESCE(status, 'pending') as status,
    is_active,
    is_verified,
    created_at,
    updated_at
FROM company_users 
ORDER BY created_at ASC";

$companies_result = $conn->query($companies_query);

if($companies_result === false){
    $error_message = "Database Error: " . htmlspecialchars($conn->error);
    error_log("SQL Error in dashboard.php: " . $conn->error);
} else {
    $companies_count = $companies_result->num_rows;
    while($row = $companies_result->fetch_assoc()){
        $companies_list[] = $row;
        if($row['status'] == 'active') $active_companies++;
        elseif($row['status'] == 'pending') $pending_companies++;
        elseif($row['status'] == 'inactive') $inactive_companies++;
    }
}

// Fetch students with full details
$students_count = 0;
$students_list = [];
$approved_students = 0;
$pending_students = 0;
$rejected_students = 0;
$students_query = "SELECT id, name, email, phone, course, enrollment_number, COALESCE(application_status, 'Pending') as application_status, registration_date FROM student_users ORDER BY id ASC";
$students_result = $conn->query($students_query);

if($students_result === false){
    error_log("SQL Error fetching students: " . $conn->error);
} else {
    $students_count = $students_result->num_rows;
    while($row = $students_result->fetch_assoc()){
        $students_list[] = $row;
        if($row['application_status'] == 'Approved') $approved_students++;
        elseif($row['application_status'] == 'Rejected') $rejected_students++;
        else $pending_students++;
    }
}

// Fetch job applications for each student (company name + job title + status)
$student_applications = [];
$apps_query = "SELECT ja.student_id, ja.status as app_status, jp.job_title, cu.company_name 
               FROM job_applications ja 
               JOIN job_postings jp ON ja.job_id = jp.id 
               JOIN company_users cu ON jp.company_id = cu.id 
               ORDER BY ja.application_date DESC";
$apps_result = $conn->query($apps_query);
if($apps_result && $apps_result->num_rows > 0){
    while($app = $apps_result->fetch_assoc()){
        $sid = $app['student_id'];
        if(!isset($student_applications[$sid])) $student_applications[$sid] = [];
        $student_applications[$sid][] = $app;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard - Company Management</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: url('../uploads/clg_history.jpg') no-repeat center center fixed;
            background-size: cover;
            position: relative;
            color: white;
            min-height: 100vh;
            padding: 20px;
        }
        body::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 0;
        }
        .container {
            position: relative;
            z-index: 1;
            max-width: 1400px;
            margin: 0 auto;
        }
        .header {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            padding: 30px;
            border-radius: 15px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 8px 32px rgba(31, 38, 135, 0.37);
        }
        .header-left h1 { font-size: 32px; font-weight: 700; margin-bottom: 5px; }
        .header-left p { font-size: 14px; color: rgba(255, 255, 255, 0.8); }
        .logout-btn {
            background-color: rgba(220, 53, 69, 0.8);
            border: 2px solid rgba(255, 255, 255, 0.3);
            color: white;
            padding: 12px 30px;
            border-radius: 25px;
            text-decoration: none;
            transition: 0.3s;
            font-weight: bold;
        }
        .logout-btn:hover {
            background-color: rgba(220, 53, 69, 0.95);
            border-color: rgba(255, 255, 255, 0.5);
            transform: translateY(-2px);
        }
        .success-message, .error-message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            animation: slideDown 0.3s ease-out;
        }
        .success-message { background: rgba(40, 167, 69, 0.8); border: 2px solid rgba(40, 167, 69, 1); }
        .error-message { background: rgba(220, 53, 69, 0.8); border: 2px solid rgba(220, 53, 69, 1); }
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }
        .tab-btn {
            background: rgba(255, 255, 255, 0.15);
            border: 2px solid rgba(255, 255, 255, 0.2);
            color: white;
            padding: 15px 30px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        .tab-btn:hover, .tab-btn.active {
            background: rgba(102, 126, 234, 0.8);
            border-color: rgba(255, 255, 255, 0.4);
            transform: translateY(-2px);
        }
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-box {
            background: rgba(255, 255, 255, 0.08);
            padding: 25px;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.15);
            text-align: center;
            transition: 0.3s;
        }
        .stat-box:hover {
            background: rgba(255, 255, 255, 0.12);
            transform: translateY(-5px);
        }
        .stat-number {
            font-size: 36px;
            font-weight: 700;
            color: #667eea;
            margin: 10px 0;
        }
        .stat-label {
            color: rgba(255, 255, 255, 0.8);
            font-size: 14px;
        }
        .stat-box.active .stat-number { color: #40a747; }
        .stat-box.pending .stat-number { color: #ffc107; }
        .stat-box.inactive .stat-number { color: #dc3545; }
        .content-box {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            padding: 30px;
            border-radius: 15px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 32px rgba(31, 38, 135, 0.37);
        }
        .content-box h2 { margin-bottom: 20px; font-size: 24px; }
        .add-form {
            background: rgba(255, 255, 255, 0.08);
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 30px;
            border: 1px solid rgba(255, 255, 255, 0.15);
        }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        .form-group { margin-bottom: 15px; }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #e8e8e8;
        }
        .form-group input, .form-group textarea {
            width: 100%;
            padding: 12px;
            border-radius: 5px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            background: rgba(255, 255, 255, 0.15);
            color: white;
            font-size: 14px;
            box-sizing: border-box;
            font-family: inherit;
        }
        .form-group textarea { resize: vertical; min-height: 80px; }
        .form-group input::placeholder, .form-group textarea::placeholder {
            color: rgba(255, 255, 255, 0.6);
        }
        .form-group input:focus, .form-group textarea:focus {
            outline: none;
            border: 2px solid rgba(102, 126, 234, 0.8);
            background: rgba(255, 255, 255, 0.2);
        }
        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-weight: 600;
            transition: 0.3s;
            font-size: 16px;
        }
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.5);
        }
        .table-wrapper { overflow-x: auto; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th {
            background: rgba(102, 126, 234, 0.3);
            padding: 15px;
            text-align: left;
            border-bottom: 2px solid rgba(255, 255, 255, 0.2);
            font-weight: 600;
            font-size: 13px;
        }
        td {
            padding: 15px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            font-size: 13px;
        }
        tr:hover { background: rgba(255, 255, 255, 0.08); }
        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 11px;
        }
        .status-active { background: rgba(40, 167, 69, 0.3); color: #40a747; border: 1px solid #40a747; }
        .status-pending { background: rgba(255, 193, 7, 0.3); color: #ffc107; border: 1px solid #ffc107; }
        .status-inactive { background: rgba(220, 53, 69, 0.3); color: #dc3545; border: 1px solid #dc3545; }
        .btn-edit, .btn-delete, .btn-accept, .btn-reject {
            padding: 8px 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            transition: 0.3s;
            margin-right: 5px;
            font-size: 11px;
        }
        .btn-edit {
            background: rgba(102, 126, 234, 0.7);
            color: white;
        }
        .btn-edit:hover {
            background: rgba(102, 126, 234, 0.95);
            transform: translateY(-2px);
        }
        .btn-accept {
            background: rgba(40, 167, 69, 0.7);
            color: white;
        }
        .btn-accept:hover {
            background: rgba(40, 167, 69, 0.95);
            transform: translateY(-2px);
        }
        .btn-reject {
            background: rgba(220, 53, 69, 0.7);
            color: white;
        }
        .btn-reject:hover {
            background: rgba(220, 53, 69, 0.95);
            transform: translateY(-2px);
        }
        .btn-delete {
            background: rgba(220, 53, 69, 0.5);
            color: white;
        }
        .btn-delete:hover {
            background: rgba(220, 53, 69, 0.8);
            transform: translateY(-2px);
        }
        .action-buttons {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 2;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.7);
            justify-content: center;
            align-items: center;
            overflow-y: auto;
        }
        .modal.show { display: flex; }
        .modal-content {
            background: rgba(20, 20, 40, 0.95);
            backdrop-filter: blur(10px);
            padding: 30px;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            width: 90%;
            max-width: 700px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.5);
            animation: modalSlideIn 0.3s ease-out;
            margin: 20px auto;
        }
        @keyframes modalSlideIn {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }
        .close-modal {
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            color: #aaa;
            transition: 0.3s;
        }
        .close-modal:hover { color: white; }
        .modal h2 { margin-bottom: 20px; margin-top: 0; }
        .no-data {
            text-align: center;
            padding: 40px;
            color: rgba(255, 255, 255, 0.8);
        }
        @media (max-width: 768px) {
            .header { flex-direction: column; gap: 15px; text-align: center; }
            .form-grid { grid-template-columns: 1fr; }
            table { font-size: 11px; }
            td, th { padding: 8px; }
            .action-buttons { flex-direction: column; }
            .btn-edit, .btn-delete, .btn-accept, .btn-reject { padding: 5px 8px; font-size: 10px; margin-right: 0; margin-bottom: 3px; width: 100%; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="header-left">
                <h1>🎓 Admin Dashboard</h1>
                <p>Welcome, <?php echo htmlspecialchars($admin_name); ?></p>
            </div>
            <a href="../login_selection.php" class="logout-btn">Logout</a>
        </div>

        <?php if($success_message): ?>
            <div class="success-message"><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>

        <?php if($error_message): ?>
            <div class="error-message"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <div class="stats">
            <div class="stat-box">
                <div class="stat-label">Total Companies</div>
                <div class="stat-number"><?php echo $companies_count; ?></div>
            </div>
            <div class="stat-box active">
                <div class="stat-label">✓ Active</div>
                <div class="stat-number"><?php echo $active_companies; ?></div>
            </div>
            <div class="stat-box pending">
                <div class="stat-label">⏳ Pending</div>
                <div class="stat-number"><?php echo $pending_companies; ?></div>
            </div>
            <div class="stat-box inactive">
                <div class="stat-label">✗ Rejected</div>
                <div class="stat-number"><?php echo $inactive_companies; ?></div>
            </div>
            <div class="stat-box">
                <div class="stat-label">Total Students</div>
                <div class="stat-number"><?php echo $students_count; ?></div>
            </div>
        </div>

        <div class="tabs">
            <a href="?tab=dashboard" class="tab-btn <?php echo ($tab == 'dashboard') ? 'active' : ''; ?>">📊 Dashboard</a>
            <a href="?tab=companies" class="tab-btn <?php echo ($tab == 'companies') ? 'active' : ''; ?>">🏢 Companies</a>
            <a href="?tab=students" class="tab-btn <?php echo ($tab == 'students') ? 'active' : ''; ?>">👥 Students</a>
        </div>

        <?php if($tab == 'dashboard'): ?>
        <div class="content-box">
            <h2>📊 Dashboard Overview</h2>
            <h3 style="margin-bottom:15px;color:rgba(255,255,255,0.9);">🏢 Companies</h3>
            <div class="stats">
                <div class="stat-box">
                    <div class="stat-label">Total Companies</div>
                    <div class="stat-number"><?php echo $companies_count; ?></div>
                </div>
                <div class="stat-box active">
                    <div class="stat-label">✓ Accepted</div>
                    <div class="stat-number"><?php echo $active_companies; ?></div>
                </div>
                <div class="stat-box pending">
                    <div class="stat-label">⏳ Pending Review</div>
                    <div class="stat-number"><?php echo $pending_companies; ?></div>
                </div>
                <div class="stat-box inactive">
                    <div class="stat-label">❌ Rejected</div>
                    <div class="stat-number"><?php echo $inactive_companies; ?></div>
                </div>
            </div>
            <h3 style="margin:25px 0 15px;color:rgba(255,255,255,0.9);">👥 Students</h3>
            <div class="stats">
                <div class="stat-box">
                    <div class="stat-label">Total Students</div>
                    <div class="stat-number"><?php echo $students_count; ?></div>
                </div>
                <div class="stat-box active">
                    <div class="stat-label">✓ Approved</div>
                    <div class="stat-number"><?php echo $approved_students; ?></div>
                </div>
                <div class="stat-box pending">
                    <div class="stat-label">⏳ Pending</div>
                    <div class="stat-number"><?php echo $pending_students; ?></div>
                </div>
                <div class="stat-box inactive">
                    <div class="stat-label">❌ Rejected</div>
                    <div class="stat-number"><?php echo $rejected_students; ?></div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if($tab == 'companies'): ?>
        <div class="content-box">
            <h2>➕ Add New Company</h2>
            <div class="add-form">
                <form method="POST" action="">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Company Name *</label>
                            <input type="text" name="company_name" placeholder="Enter company name" required>
                        </div>
                        <div class="form-group">
                            <label>Email * (Login ID)</label>
                            <input type="email" name="email" placeholder="Enter company email" required>
                        </div>
                        <div class="form-group">
                            <label>Password * (Login Password)</label>
                            <input type="password" name="company_password" placeholder="Min 6 characters" required minlength="6">
                        </div>
                        <div class="form-group">
                            <label>Phone *</label>
                            <input type="text" name="phone" placeholder="Enter phone number" required>
                        </div>
                        <div class="form-group">
                            <label>Location</label>
                            <input type="text" name="location" placeholder="Enter location">
                        </div>
                        <div class="form-group">
                            <label>Industry</label>
                            <input type="text" name="industry" placeholder="E.g., Technology">
                        </div>
                        <div class="form-group">
                            <label>Website</label>
                            <input type="text" name="website" placeholder="https://example.com">
                        </div>
                        <div class="form-group">
                            <label>Company Size</label>
                            <input type="text" name="company_size" placeholder="E.g., 100-500">
                        </div>
                        <div class="form-group">
                            <label>Contact Person</label>
                            <input type="text" name="contact_person" placeholder="HR person name">
                        </div>
                        <div class="form-group">
                            <label>Contact Email</label>
                            <input type="email" name="contact_email" placeholder="HR email">
                        </div>
                        <div class="form-group">
                            <label>Contact Phone</label>
                            <input type="text" name="contact_phone" placeholder="HR phone">
                        </div>
                        <div class="form-group">
                            <label>HR Name</label>
                            <input type="text" name="hr_contact_name" placeholder="HR contact name">
                        </div>
                        <div class="form-group">
                            <label>HR Phone</label>
                            <input type="text" name="hr_phone" placeholder="HR phone">
                        </div>
                        <div class="form-group" style="grid-column: span 2;">
                            <label>Description</label>
                            <textarea name="description" placeholder="Company description"></textarea>
                        </div>
                    </div>
                    <button type="submit" name="add_company" class="btn-submit">➕ Add Company</button>
                </form>
            </div>

            <h2>📋 Registered Companies (<?php echo $companies_count; ?>)</h2>
            <div class="table-wrapper">
                <?php if(count($companies_list) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Company Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Location</th>
                            <th>Industry</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $company_num = 1; foreach($companies_list as $company): ?>
                        <tr>
                            <td><strong><?php echo $company_num++; ?></strong></td>
                            <td><?php echo htmlspecialchars($company['company_name']); ?></td>
                            <td><?php echo htmlspecialchars($company['email']); ?></td>
                            <td><?php echo htmlspecialchars($company['phone']); ?></td>
                            <td><?php echo htmlspecialchars($company['location']); ?></td>
                            <td><?php echo htmlspecialchars($company['industry']); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo strtolower($company['status']); ?>">
                                    <?php 
                                        $status_text = $company['status'];
                                        if($status_text == 'active') $status_text = '✓ Accepted';
                                        elseif($status_text == 'pending') $status_text = '⏳ Pending';
                                        elseif($status_text == 'inactive') $status_text = '❌ Rejected';
                                        echo $status_text;
                                    ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <?php if($company['status'] == 'pending'): ?>
                                        <!-- Accept Button -->
                                        <form style="display: inline;" method="POST" action="" onsubmit="return confirm('Accept this company?');">
                                            <input type="hidden" name="update_status" value="1">
                                            <input type="hidden" name="company_id" value="<?php echo $company['id']; ?>">
                                            <input type="hidden" name="new_status" value="active">
                                            <button type="submit" class="btn-accept">✓ Accept</button>
                                        </form>
                                        <!-- Reject Button -->
                                        <form style="display: inline;" method="POST" action="" onsubmit="return confirm('Reject this company?');">
                                            <input type="hidden" name="update_status" value="1">
                                            <input type="hidden" name="company_id" value="<?php echo $company['id']; ?>">
                                            <input type="hidden" name="new_status" value="inactive">
                                            <button type="submit" class="btn-reject">✗ Reject</button>
                                        </form>
                                    <?php else: ?>
                                        <!-- Change Status Button if not pending -->
                                        <form style="display: inline;" method="POST" action="">
                                            <input type="hidden" name="update_status" value="1">
                                            <input type="hidden" name="company_id" value="<?php echo $company['id']; ?>">
                                            <input type="hidden" name="new_status" value="pending">
                                            <button type="submit" class="btn-edit" title="Change to Pending">🔄 Pending</button>
                                        </form>
                                    <?php endif; ?>
                                    
                                    <!-- Edit Button -->
                                    <button type="button" class="btn-edit" onclick="editCompany(<?php echo $company['id']; ?>, '<?php echo addslashes($company['company_name']); ?>', '<?php echo addslashes($company['email']); ?>', '<?php echo addslashes($company['phone']); ?>', '<?php echo addslashes($company['location']); ?>', '<?php echo addslashes($company['contact_person']); ?>', '<?php echo addslashes($company['contact_email']); ?>', '<?php echo addslashes($company['contact_phone']); ?>', '<?php echo addslashes($company['website']); ?>', '<?php echo addslashes($company['industry']); ?>', '<?php echo addslashes($company['company_size']); ?>', '<?php echo addslashes($company['hr_contact_name']); ?>', '<?php echo addslashes($company['hr_phone']); ?>', '<?php echo addslashes($company['description']); ?>')">✏️ Edit</button>
                                    
                                    <!-- Delete Button -->
                                    <form style="display: inline;" method="POST" action="" onsubmit="return confirm('Delete this company?');">
                                        <input type="hidden" name="delete_type" value="company">
                                        <input type="hidden" name="delete_id" value="<?php echo $company['id']; ?>">
                                        <button type="submit" class="btn-delete">🗑️ Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div class="no-data">No companies registered yet!</div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if($tab == 'students'): ?>
        <div class="content-box">
            <h2>➕ Add New Student</h2>
            <div class="add-form">
                <form method="POST" action="">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Full Name *</label>
                            <input type="text" name="student_name" placeholder="Enter student name" required>
                        </div>
                        <div class="form-group">
                            <label>Email *</label>
                            <input type="email" name="student_email" placeholder="Enter student email" required>
                        </div>
                        <div class="form-group">
                            <label>Password *</label>
                            <input type="password" name="student_password" placeholder="Min 6 characters" required minlength="6">
                        </div>
                        <div class="form-group">
                            <label>Phone Number</label>
                            <input type="text" name="student_phone" placeholder="Enter phone number">
                        </div>
                        <div class="form-group">
                            <label>Course</label>
                            <input type="text" name="student_course" placeholder="e.g., B.Tech CSE">
                        </div>
                        <div class="form-group">
                            <label>Enrollment Number</label>
                            <input type="text" name="student_enrollment" placeholder="e.g., CS2024001">
                        </div>
                    </div>
                    <button type="submit" name="add_student" class="btn-submit">➕ Add Student</button>
                </form>
            </div>

            <h2>👥 Student Management (<?php echo $students_count; ?>)</h2>
            <div class="stats" style="margin-bottom:20px;">
                <div class="stat-box active"><div class="stat-label">✓ Approved</div><div class="stat-number"><?php echo $approved_students; ?></div></div>
                <div class="stat-box pending"><div class="stat-label">⏳ Pending</div><div class="stat-number"><?php echo $pending_students; ?></div></div>
                <div class="stat-box inactive"><div class="stat-label">❌ Rejected</div><div class="stat-number"><?php echo $rejected_students; ?></div></div>
            </div>
            <div class="table-wrapper">
                <?php if(count($students_list) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Course</th>
                            <th>Phone</th>
                            <th>Reg. Date</th>
                            <th>Status</th>
                            <th>Applied Companies</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $student_num = 1; foreach($students_list as $student): ?>
                        <tr>
                            <td><strong><?php echo $student_num++; ?></strong></td>
                            <td><?php echo htmlspecialchars($student['name']); ?></td>
                            <td><?php echo htmlspecialchars($student['email']); ?></td>
                            <td><?php echo htmlspecialchars($student['course'] ?? '—'); ?></td>
                            <td><?php echo htmlspecialchars($student['phone'] ?? '—'); ?></td>
                            <td><?php echo $student['registration_date'] ? date('d M Y', strtotime($student['registration_date'])) : '—'; ?></td>
                            <td>
                                <?php
                                    $s_status = $student['application_status'] ?? 'Pending';
                                    $s_class = 'status-pending';
                                    $s_icon = '⏳';
                                    if($s_status == 'Approved') { $s_class = 'status-active'; $s_icon = '✓'; }
                                    elseif($s_status == 'Rejected') { $s_class = 'status-inactive'; $s_icon = '❌'; }
                                ?>
                                <span class="status-badge <?php echo $s_class; ?>"><?php echo $s_icon . ' ' . $s_status; ?></span>
                                <?php if($s_status == 'Rejected'): ?>
                                    <div style="font-size:10px;color:#ff6b6b;margin-top:4px;">🚫 Login Blocked</div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php
                                $sid = $student['id'];
                                if(isset($student_applications[$sid]) && count($student_applications[$sid]) > 0){
                                    foreach($student_applications[$sid] as $app){
                                        $a_status = strtolower($app['app_status'] ?? 'pending');
                                        $a_class = 'status-pending';
                                        if($a_status == 'accepted') $a_class = 'status-active';
                                        elseif($a_status == 'rejected') $a_class = 'status-inactive';
                                        echo '<div style="margin-bottom:6px;">';
                                        echo '<strong>' . htmlspecialchars($app['company_name']) . '</strong>';
                                        echo '<br><small>' . htmlspecialchars($app['job_title']) . '</small>';
                                        echo ' <span class="status-badge ' . $a_class . '" style="font-size:9px;padding:3px 8px;">' . ucfirst($a_status) . '</span>';
                                        echo '</div>';
                                    }
                                } else {
                                    echo '<span style="color:rgba(255,255,255,0.5);font-style:italic;">No applications</span>';
                                }
                                ?>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <?php if($s_status == 'Pending'): ?>
                                        <form style="display:inline;" method="POST" action="" onsubmit="return confirm('Approve this student?');">
                                            <input type="hidden" name="update_student_status" value="1">
                                            <input type="hidden" name="student_id" value="<?php echo $student['id']; ?>">
                                            <input type="hidden" name="new_student_status" value="Approved">
                                            <button type="submit" class="btn-accept">✓ Approve</button>
                                        </form>
                                        <form style="display:inline;" method="POST" action="" onsubmit="return confirm('Reject this student?');">
                                            <input type="hidden" name="update_student_status" value="1">
                                            <input type="hidden" name="student_id" value="<?php echo $student['id']; ?>">
                                            <input type="hidden" name="new_student_status" value="Rejected">
                                            <button type="submit" class="btn-reject">✗ Reject</button>
                                        </form>
                                    <?php else: ?>
                                        <form style="display:inline;" method="POST" action="">
                                            <input type="hidden" name="update_student_status" value="1">
                                            <input type="hidden" name="student_id" value="<?php echo $student['id']; ?>">
                                            <input type="hidden" name="new_student_status" value="Pending">
                                            <button type="submit" class="btn-edit" title="Reset to Pending">🔄 Pending</button>
                                        </form>
                                    <?php endif; ?>
                                    <button type="button" class="btn-edit" onclick="editStudent(<?php echo $student['id']; ?>, '<?php echo addslashes($student['name']); ?>', '<?php echo addslashes($student['email']); ?>', '<?php echo addslashes($student['phone'] ?? ''); ?>', '<?php echo addslashes($student['course'] ?? ''); ?>', '<?php echo addslashes($student['enrollment_number'] ?? ''); ?>')">✏️ Edit</button>
                                    <form style="display:inline;" method="POST" action="" onsubmit="return confirm('Delete this student?');">
                                        <input type="hidden" name="delete_type" value="student">
                                        <input type="hidden" name="delete_id" value="<?php echo $student['id']; ?>">
                                        <button type="submit" class="btn-delete">🗑️ Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div class="no-data">No students registered yet. Use the form above to add students!</div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Edit Company Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal()">&times;</span>
            <h2>✏️ Edit Company Details</h2>
            <form method="POST" action="">
                <input type="hidden" id="company_id" name="company_id">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Company Name</label>
                        <input type="text" id="company_name" name="company_name" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" id="phone" name="phone" required>
                    </div>
                    <div class="form-group">
                        <label>Location</label>
                        <input type="text" id="location" name="location">
                    </div>
                    <div class="form-group">
                        <label>Website</label>
                        <input type="text" id="website" name="website">
                    </div>
                    <div class="form-group">
                        <label>Industry</label>
                        <input type="text" id="industry" name="industry">
                    </div>
                    <div class="form-group">
                        <label>Company Size</label>
                        <input type="text" id="company_size" name="company_size">
                    </div>
                    <div class="form-group">
                        <label>Contact Person</label>
                        <input type="text" id="contact_person" name="contact_person">
                    </div>
                    <div class="form-group">
                        <label>Contact Email</label>
                        <input type="email" id="contact_email" name="contact_email">
                    </div>
                    <div class="form-group">
                        <label>Contact Phone</label>
                        <input type="text" id="contact_phone" name="contact_phone">
                    </div>
                    <div class="form-group">
                        <label>HR Name</label>
                        <input type="text" id="hr_contact_name" name="hr_contact_name">
                    </div>
                    <div class="form-group">
                        <label>HR Phone</label>
                        <input type="text" id="hr_phone" name="hr_phone">
                    </div>
                    <div class="form-group" style="grid-column: span 2;">
                        <label>Description</label>
                        <textarea id="description" name="description"></textarea>
                    </div>
                </div>
                <button type="submit" name="edit_company" class="btn-submit">💾 Update Company</button>
            </form>
        </div>
    </div>

    <!-- Edit Student Modal -->
    <div id="editStudentModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeStudentModal()">&times;</span>
            <h2>✏️ Edit Student Details</h2>
            <form method="POST" action="">
                <input type="hidden" id="edit_student_id" name="student_id">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" id="edit_student_name" name="student_name" required>
                    </div>
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" id="edit_student_email" name="student_email" required>
                    </div>
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" id="edit_student_phone" name="student_phone">
                    </div>
                    <div class="form-group">
                        <label>Course</label>
                        <input type="text" id="edit_student_course" name="student_course">
                    </div>
                    <div class="form-group">
                        <label>Enrollment Number</label>
                        <input type="text" id="edit_student_enrollment" name="student_enrollment">
                    </div>
                </div>
                <button type="submit" name="edit_student" class="btn-submit">💾 Update Student</button>
            </form>
        </div>
    </div>

    <script>
        function editCompany(id, company_name, email, phone, location, contact_person, contact_email, contact_phone, website, industry, company_size, hr_contact_name, hr_phone, description) {
            document.getElementById('company_id').value = id;
            document.getElementById('company_name').value = company_name;
            document.getElementById('email').value = email;
            document.getElementById('phone').value = phone;
            document.getElementById('location').value = location;
            document.getElementById('contact_person').value = contact_person;
            document.getElementById('contact_email').value = contact_email;
            document.getElementById('contact_phone').value = contact_phone;
            document.getElementById('website').value = website;
            document.getElementById('industry').value = industry;
            document.getElementById('company_size').value = company_size;
            document.getElementById('hr_contact_name').value = hr_contact_name;
            document.getElementById('hr_phone').value = hr_phone;
            document.getElementById('description').value = description;
            document.getElementById('editModal').classList.add('show');
        }

        function editStudent(id, name, email, phone, course, enrollment) {
            document.getElementById('edit_student_id').value = id;
            document.getElementById('edit_student_name').value = name;
            document.getElementById('edit_student_email').value = email;
            document.getElementById('edit_student_phone').value = phone;
            document.getElementById('edit_student_course').value = course;
            document.getElementById('edit_student_enrollment').value = enrollment;
            document.getElementById('editStudentModal').classList.add('show');
        }

        function closeModal() {
            document.getElementById('editModal').classList.remove('show');
        }

        function closeStudentModal() {
            document.getElementById('editStudentModal').classList.remove('show');
        }

        window.onclick = function(event) {
            var companyModal = document.getElementById('editModal');
            var studentModal = document.getElementById('editStudentModal');
            if (event.target == companyModal) {
                companyModal.classList.remove('show');
            }
            if (event.target == studentModal) {
                studentModal.classList.remove('show');
            }
        }
    </script>
</body>
</html>