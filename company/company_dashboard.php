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

// Get company status and details
$company_id = $_SESSION['company_id'];
$status_query = "SELECT status, company_name FROM company_users WHERE id = ?";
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

$current_status = $company_data['status'] ?? 'pending';
$is_rejected = ($current_status == 'inactive');
$is_pending = ($current_status == 'pending');
$is_active = ($current_status == 'active');

// Fetch job count for display
$jobs_count = 0;
$jobs_query = "SELECT COUNT(*) as total FROM job_postings WHERE company_id = ? AND status != 'removed'";
$jobs_stmt = $conn->prepare($jobs_query);

if($jobs_stmt){
    $jobs_stmt->bind_param("i", $company_id);
    $jobs_stmt->execute();
    $jobs_result = $jobs_stmt->get_result();
    
    if($jobs_result){
        $count_row = $jobs_result->fetch_assoc();
        $jobs_count = $count_row['total'] ?? 0;
    }
    $jobs_stmt->close();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Company Dashboard</title>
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
            flex-wrap: wrap;
            gap: 15px;
        }

        .navbar .welcome {
            font-size: 20px;
            font-weight: 600;
            color: #667eea;
            display: flex;
            align-items: center;
            min-width: 250px;
        }

        .navbar .welcome::before {
            content: "👋";
            margin-right: 10px;
            font-size: 24px;
        }

        .navbar .nav-links {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            justify-content: flex-end;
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
            white-space: nowrap;
            font-size: 14px;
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

        .navbar a.jobs-badge {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 10px 20px;
            border-radius: 25px;
        }

        .navbar a.jobs-badge:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.5);
        }

        .jobs-count {
            background: rgba(255, 193, 7, 0.9);
            color: #333;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 12px;
            margin-left: 5px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 50px 30px;
            position: relative;
            z-index: 1;
        }

        /* Status Alert Box */
        .status-alert {
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            animation: slideDown 0.5s ease-out;
        }

        .status-alert.rejected {
            background: rgba(220, 53, 69, 0.15);
            border: 2px solid rgba(220, 53, 69, 0.5);
            color: #dc3545;
        }

        .status-alert.pending {
            background: rgba(255, 193, 7, 0.15);
            border: 2px solid rgba(255, 193, 7, 0.5);
            color: #ffc107;
        }

        .status-alert.active {
            background: rgba(40, 167, 69, 0.15);
            border: 2px solid rgba(40, 167, 69, 0.5);
            color: #40a747;
        }

        .status-alert h3 {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .status-alert p {
            font-size: 14px;
            line-height: 1.6;
            margin: 0;
        }

        .status-badge {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 13px;
        }

        .status-badge.rejected {
            background: rgba(220, 53, 69, 0.3);
            color: #dc3545;
        }

        .status-badge.pending {
            background: rgba(255, 193, 7, 0.3);
            color: #ffc107;
        }

        .status-badge.active {
            background: rgba(40, 167, 69, 0.3);
            color: #40a747;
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

        .dashboard-header {
            text-align: center;
            color: #1a1a1a;
            margin-bottom: 50px;
            text-shadow: 1px 1px 2px rgba(255, 255, 255, 0.5);
        }

        .dashboard-header h1 {
            font-size: 42px;
            margin-bottom: 10px;
            color: #1a1a1a;
            font-weight: 700;
        }

        .dashboard-header p {
            font-size: 18px;
            color: #333;
            font-weight: 500;
        }

        /* Transparent Cards Container */
        .cards-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 30px;
            margin-top: 30px;
        }

        /* Transparent Card Styling */
        .card {
            background: rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(31, 38, 135, 0.15);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
        }

        .card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .card:hover::before {
            transform: scaleX(1);
        }

        .card:hover {
            background: rgba(255, 255, 255, 0.35);
            transform: translateY(-15px) scale(1.02);
            box-shadow: 0 20px 50px rgba(102, 126, 234, 0.25);
            border: 1px solid rgba(255, 255, 255, 0.4);
        }

        /* Disabled Card Styling */
        .card.disabled {
            opacity: 0.5;
            cursor: not-allowed;
            background: rgba(200, 200, 200, 0.15);
            border: 1px solid rgba(200, 200, 200, 0.3);
        }

        .card.disabled:hover {
            transform: none;
            background: rgba(200, 200, 200, 0.15);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        }

        .card-icon {
            font-size: 50px;
            margin-bottom: 20px;
            display: inline-block;
            transition: transform 0.3s ease;
        }

        .card:hover .card-icon {
            transform: scale(1.2) rotate(5deg);
        }

        .card.disabled .card-icon {
            filter: grayscale(100%);
        }

        .card h3 {
            font-size: 26px;
            color: #1a1a1a;
            margin-bottom: 15px;
            font-weight: 600;
        }

        .card p {
            color: #333;
            margin-bottom: 25px;
            line-height: 1.6;
            font-size: 15px;
            font-weight: 500;
        }

        .card a, .card button {
            display: inline-block;
            text-decoration: none;
            color: white;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 12px 30px;
            border-radius: 30px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
            border: none;
            cursor: pointer;
            font-size: 15px;
        }

        .card a:hover, .card button:hover {
            transform: scale(1.05);
            box-shadow: 0 6px 25px rgba(102, 126, 234, 0.5);
        }

        /* Disabled Button */
        .card.disabled a, .card.disabled button {
            background: linear-gradient(135deg, #999999 0%, #666666 100%);
            cursor: not-allowed;
            box-shadow: 0 4px 15px rgba(100, 100, 100, 0.2);
        }

        .card.disabled a:hover, .card.disabled button:hover {
            transform: scale(1);
            box-shadow: 0 4px 15px rgba(100, 100, 100, 0.2);
        }

        .rejection-notice {
            background: rgba(220, 53, 69, 0.2);
            border-left: 4px solid #dc3545;
            padding: 15px;
            border-radius: 5px;
            color: #dc3545;
            font-size: 13px;
            margin-top: 10px;
            font-weight: 500;
        }

        @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
                gap: 15px;
                padding: 20px;
                align-items: flex-start;
            }

            .navbar .welcome {
                width: 100%;
            }

            .navbar .nav-links {
                width: 100%;
                flex-wrap: wrap;
            }

            .cards-container {
                grid-template-columns: 1fr;
            }

            .dashboard-header h1 {
                font-size: 32px;
            }

            .dashboard-header p {
                font-size: 16px;
            }

            .card {
                padding: 30px;
            }

            .card h3 {
                font-size: 22px;
            }

            .card p {
                font-size: 14px;
            }

            .status-alert {
                flex-direction: column;
                text-align: center;
                gap: 15px;
            }

            .navbar a {
                font-size: 13px;
                padding: 8px 15px;
            }
        }
    </style>
</head>
<body>
<div class="navbar">
    <div class="welcome">Welcome, <?php echo htmlspecialchars($_SESSION['company_name'] ?? 'Company'); ?></div>
    <div class="nav-links">
        <a href="company_dashboard.php">🏠 Dashboard</a>
        <a href="company_edit.php">✏️ Edit Profile</a>
        <a href="post_job.php">📝 Post Job</a>
        <a href="manage_jobs.php" class="jobs-badge">📋 Manage Jobs <span class="jobs-count"><?php echo $jobs_count; ?></span></a>
        <a href="view_applications.php">📋 Applications</a>
        <a href="logout.php">🚪 Logout</a>
    </div>
</div>

<div class="container">
    <!-- Status Alert -->
    <?php if($is_rejected): ?>
    <div class="status-alert rejected">
        <div style="flex: 1;">
            <h3>❌ Your Account Has Been Rejected</h3>
            <p>Your company registration has been rejected by the admin. You cannot post jobs or access other features. Please contact the administration for more information.</p>
        </div>
        <span class="status-badge rejected">Rejected</span>
    </div>
    <?php elseif($is_pending): ?>
    <div class="status-alert pending">
        <div style="flex: 1;">
            <h3>⏳ Account Pending Approval</h3>
            <p>Your company registration is under review. You'll be able to post jobs once your account is approved by the admin.</p>
        </div>
        <span class="status-badge pending">Pending</span>
    </div>
    <?php elseif($is_active): ?>
    <div class="status-alert active">
        <div style="flex: 1;">
            <h3>✅ Account Approved</h3>
            <p>Your company account is active and approved. You can now post jobs and manage applications.</p>
        </div>
        <span class="status-badge active">Active</span>
    </div>
    <?php endif; ?>

    <div class="dashboard-header">
        <h1>🏢 Company Dashboard</h1>
        <p>Post job opportunities and review student applications</p>
    </div>

    <div class="cards-container">
        <!-- Post Job Card -->
        <div class="card <?php echo ($is_rejected || $is_pending) ? 'disabled' : ''; ?>">
            <div class="card-icon">📢</div>
            <h3>Post New Job</h3>
            <p>Create and publish new job opportunities for students. Reach qualified candidates and grow your team.</p>
            
            <?php if($is_rejected): ?>
                <button disabled title="Your account has been rejected">Post a Job →</button>
                <div class="rejection-notice">
                    ❌ Your account has been rejected. You cannot post jobs.
                </div>
            <?php elseif($is_pending): ?>
                <button disabled title="Your account is pending approval">Post a Job →</button>
                <div class="rejection-notice">
                    ⏳ Your account is pending approval. You can post jobs once approved.
                </div>
            <?php else: ?>
                <a href="post_job.php">Post a Job →</a>
            <?php endif; ?>
        </div>

        <!-- Manage Jobs Card -->
        <div class="card <?php echo ($is_rejected || $is_pending) ? 'disabled' : ''; ?>">
            <div class="card-icon">📋</div>
            <h3>Manage Posted Jobs</h3>
            <p>View, edit, and remove your job postings. Track which jobs are active and manage applications easily.</p>
            
            <?php if($is_rejected): ?>
                <button disabled title="Your account has been rejected">Manage Jobs →</button>
                <div class="rejection-notice">
                    ❌ Your account has been rejected.
                </div>
            <?php elseif($is_pending): ?>
                <button disabled title="Your account is pending approval">Manage Jobs →</button>
                <div class="rejection-notice">
                    ⏳ Your account is pending approval.
                </div>
            <?php else: ?>
                <a href="manage_jobs.php">Manage Jobs → <span style="margin-left: 5px; background: rgba(255,255,255,0.3); padding: 2px 8px; border-radius: 10px;"><?php echo $jobs_count; ?></span></a>
            <?php endif; ?>
        </div>

        <!-- View Applications Card -->
        <div class="card <?php echo ($is_rejected) ? 'disabled' : ''; ?>">
            <div class="card-icon">👥</div>
            <h3>View Student Applications</h3>
            <p>Review and manage applications from talented students. Find the perfect match for your company.</p>
            
            <?php if($is_rejected): ?>
                <button disabled title="Your account has been rejected">View Applications →</button>
                <div class="rejection-notice">
                    ❌ Your account has been rejected. You cannot access applications.
                </div>
            <?php else: ?>
                <a href="view_applications.php">View Applications →</a>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>