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

// Get company status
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

// Redirect if rejected
if ($is_rejected) {
    $_SESSION['error_message'] = '❌ Your account has been rejected. You cannot manage jobs!';
    header("Location: company_dashboard.php");
    exit;
}

// Handle job deletion/removal
$delete_message = '';
$delete_error = '';

if(isset($_POST['delete_job']) && isset($_POST['job_id'])){
    $job_id = intval($_POST['job_id']);
    
    // Validate job_id is numeric
    if($job_id <= 0){
        $delete_error = "❌ Invalid job ID!";
    } else {
        // Verify job belongs to this company
        $verify_query = "SELECT company_id, status FROM job_postings WHERE id = ? AND company_id = ?";
        $verify_stmt = $conn->prepare($verify_query);
        
        if(!$verify_stmt){
            $delete_error = "❌ Database error: " . htmlspecialchars($conn->error);
        } else {
            $verify_stmt->bind_param("ii", $job_id, $company_id);
            $verify_stmt->execute();
            $verify_result = $verify_stmt->get_result();
            $job_data = $verify_result->fetch_assoc();
            $verify_stmt->close();
            
            if($job_data){
                // Update job status to 'removed' instead of deleting
                $update_job_query = "UPDATE job_postings SET status = 'removed' WHERE id = ? AND company_id = ?";
                $update_job_stmt = $conn->prepare($update_job_query);
                
                if(!$update_job_stmt){
                    $delete_error = "❌ Database error: " . htmlspecialchars($conn->error);
                } else {
                    $update_job_stmt->bind_param("ii", $job_id, $company_id);
                    
                    if($update_job_stmt->execute()){
                        $delete_message = "✅ Job posting removed successfully! It will no longer appear to students.";
                    } else {
                        $delete_error = "❌ Error removing job: " . htmlspecialchars($update_job_stmt->error);
                    }
                    $update_job_stmt->close();
                }
            } else {
                $delete_error = "❌ Unauthorized job deletion attempt or job not found!";
            }
        }
    }
}

// Fetch company's posted jobs (only non-removed jobs)
$jobs_count = 0;
$jobs_list = [];

// Try fetching with all columns first
$jobs_query = "SELECT id, job_title, job_description, salary_range, location, experience_required, status, posted_date FROM job_postings WHERE company_id = ? AND status != 'removed' ORDER BY id DESC";
$jobs_stmt = $conn->prepare($jobs_query);

if(!$jobs_stmt){
    // If full query fails, try without posted_date and salary_range
    $jobs_query = "SELECT id, job_title, job_description, location, experience_required, status FROM job_postings WHERE company_id = ? AND status != 'removed' ORDER BY id DESC";
    $jobs_stmt = $conn->prepare($jobs_query);
    
    if(!$jobs_stmt){
        $delete_error = "❌ Database error: " . htmlspecialchars($conn->error);
        error_log("Database error in jobs query: " . $conn->error);
    }
}

if($jobs_stmt){
    $jobs_stmt->bind_param("i", $company_id);
    
    if(!$jobs_stmt->execute()){
        $delete_error = "❌ Execute error: " . htmlspecialchars($jobs_stmt->error);
        error_log("Execute error: " . $jobs_stmt->error);
    } else {
        $jobs_result = $jobs_stmt->get_result();
        
        if($jobs_result){
            $jobs_count = $jobs_result->num_rows;
            while($row = $jobs_result->fetch_assoc()){
                $jobs_list[] = $row;
            }
        }
    }
    $jobs_stmt->close();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Jobs - Company Dashboard</title>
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

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 50px 30px;
            position: relative;
            z-index: 1;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .page-header h1 {
            font-size: 36px;
            color: #1a1a1a;
            font-weight: 700;
            text-shadow: 1px 1px 2px rgba(255, 255, 255, 0.5);
        }

        .back-btn {
            padding: 12px 25px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            cursor: pointer;
            display: inline-block;
        }

        .back-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 6px 25px rgba(102, 126, 234, 0.5);
        }

        .success-message, .error-message {
            padding: 18px;
            border-radius: 10px;
            margin-bottom: 25px;
            animation: slideDown 0.4s ease-out;
            font-weight: 600;
            font-size: 15px;
        }
        
        .success-message { 
            background: rgba(40, 167, 69, 0.95); 
            border: 2px solid rgba(40, 167, 69, 1); 
            color: white;
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
        }
        
        .error-message { 
            background: rgba(220, 53, 69, 0.95); 
            border: 2px solid rgba(220, 53, 69, 1); 
            color: white;
            box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3);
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

        /* Posted Jobs Section */
        .posted-jobs-section {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 35px;
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(31, 38, 135, 0.37);
        }

        .posted-jobs-section h2 {
            color: white;
            margin-bottom: 25px;
            font-size: 28px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .job-counter {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 10px 18px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 700;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }

        .job-card {
            background: rgba(255, 255, 255, 0.08);
            padding: 28px;
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.15);
            margin-bottom: 22px;
            transition: all 0.3s ease;
            position: relative;
        }

        .job-card:hover {
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.25);
            transform: translateY(-8px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.25);
        }

        .job-card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
            flex-wrap: wrap;
            gap: 12px;
        }

        .job-card h4 {
            color: #667eea;
            font-size: 22px;
            margin: 0;
            flex: 1;
            min-width: 200px;
            font-weight: 700;
        }

        .job-status-badge {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            white-space: nowrap;
        }

        .job-status-badge.active {
            background: rgba(40, 167, 69, 0.3);
            color: #40a747;
            border: 1px solid rgba(40, 167, 69, 0.5);
        }

        .job-status-badge.closed {
            background: rgba(220, 53, 69, 0.3);
            color: #dc3545;
            border: 1px solid rgba(220, 53, 69, 0.5);
        }

        .job-card > p {
            color: rgba(255, 255, 255, 0.85);
            font-size: 14px;
            margin-bottom: 15px;
            line-height: 1.6;
        }

        .job-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 18px;
            margin: 20px 0;
            padding: 18px 0;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .job-detail-item {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .job-detail-item label {
            color: rgba(255, 255, 255, 0.6);
            font-weight: 700;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }

        .job-detail-item span {
            color: rgba(255, 255, 255, 0.95);
            font-size: 14px;
            font-weight: 600;
        }

        .job-actions {
            display: flex;
            gap: 12px;
            margin-top: 18px;
            flex-wrap: wrap;
        }

        .btn-delete-job {
            background: linear-gradient(135deg, #dc3545 0%, #a02834 100%);
            color: white;
            padding: 11px 24px;
            border-radius: 25px;
            border: none;
            cursor: pointer;
            font-weight: 700;
            font-size: 13px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .btn-delete-job:hover {
            transform: scale(1.08);
            box-shadow: 0 8px 25px rgba(220, 53, 69, 0.5);
        }

        .btn-delete-job:active {
            transform: scale(0.98);
        }

        .no-jobs-message {
            text-align: center;
            padding: 80px 40px;
            color: rgba(255, 255, 255, 0.8);
            font-style: italic;
            font-size: 16px;
        }

        .no-jobs-message p {
            margin-bottom: 20px;
        }

        .no-jobs-message a {
            color: #667eea;
            text-decoration: none;
            font-style: normal;
            font-weight: 700;
            display: inline-block;
            padding: 12px 28px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 25px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }

        .no-jobs-message a:hover {
            transform: scale(1.05);
            box-shadow: 0 6px 25px rgba(102, 126, 234, 0.5);
        }

        @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
                padding: 15px 20px;
            }

            .navbar .nav-links {
                width: 100%;
                flex-wrap: wrap;
                gap: 8px;
            }

            .navbar a {
                font-size: 12px;
                padding: 8px 15px;
            }

            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .page-header h1 {
                font-size: 28px;
                width: 100%;
            }

            .back-btn {
                width: 100%;
                text-align: center;
            }

            .job-card-header {
                flex-direction: column;
            }

            .job-card h4 {
                width: 100%;
                font-size: 19px;
            }

            .job-status-badge {
                width: 100%;
                text-align: center;
            }

            .job-details {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .job-actions {
                flex-direction: column;
            }

            .btn-delete-job {
                width: 100%;
                padding: 13px;
            }

            .posted-jobs-section h2 {
                flex-direction: column;
                align-items: flex-start;
            }

            .posted-jobs-section h2 span {
                width: 100%;
            }

            .job-counter {
                width: 100%;
                text-align: center;
            }

            .container {
                padding: 20px 15px;
            }

            .posted-jobs-section {
                padding: 20px;
            }

            .no-jobs-message {
                padding: 50px 20px;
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
        <a href="view_applications.php">📋 Applications</a>
        <a href="logout.php">🚪 Logout</a>
    </div>
</div>

<div class="container">
    <div class="page-header">
        <h1>📋 Manage Your Jobs</h1>
        <a href="company_dashboard.php" class="back-btn">← Back to Dashboard</a>
    </div>

    <?php if($delete_message): ?>
        <div class="success-message"><?php echo htmlspecialchars($delete_message); ?></div>
    <?php endif; ?>

    <?php if($delete_error): ?>
        <div class="error-message"><?php echo htmlspecialchars($delete_error); ?></div>
    <?php endif; ?>

    <!-- Posted Jobs Section -->
    <div class="posted-jobs-section">
        <h2>
            📝 Your Job Postings
            <span class="job-counter"><?php echo $jobs_count; ?> Job<?php echo $jobs_count != 1 ? 's' : ''; ?></span>
        </h2>
        
        <?php if($jobs_count > 0): ?>
            <?php foreach($jobs_list as $job): ?>
                <div class="job-card">
                    <div class="job-card-header">
                        <h4><?php echo htmlspecialchars($job['job_title']); ?></h4>
                        <span class="job-status-badge <?php echo htmlspecialchars($job['status']); ?>">
                            <?php 
                            $status = $job['status'];
                            if($status == 'active') {
                                echo '✅ Active';
                            } elseif($status == 'closed') {
                                echo '🔒 Closed';
                            } elseif($status == 'removed') {
                                echo '❌ Removed';
                            } else {
                                echo '📌 ' . htmlspecialchars(ucfirst($status));
                            }
                            ?>
                        </span>
                    </div>
                    
                    <p><?php echo htmlspecialchars(substr($job['job_description'], 0, 180)); ?>...</p>
                    
                    <div class="job-details">
                        <div class="job-detail-item">
                            <label>💰 Salary</label>
                            <span><?php echo htmlspecialchars($job['salary_range'] ?? 'Not specified'); ?></span>
                        </div>
                        <div class="job-detail-item">
                            <label>📍 Location</label>
                            <span><?php echo htmlspecialchars($job['location'] ?? 'Not specified'); ?></span>
                        </div>
                        <div class="job-detail-item">
                            <label>⭐ Experience</label>
                            <span><?php echo htmlspecialchars($job['experience_required'] ?? 'Not specified'); ?></span>
                        </div>
                        <div class="job-detail-item">
                            <label>📅 Posted On</label>
                            <span><?php echo isset($job['posted_date']) ? date('d M, Y', strtotime($job['posted_date'])) : 'N/A'; ?></span>
                        </div>
                    </div>

                    <div class="job-actions">
                        <form method="POST" action="" style="display: inline;" onsubmit="return confirm('⚠️ Are you sure you want to remove this job posting?\n\nStudents will no longer be able to see or apply for it.');;">
                            <input type="hidden" name="delete_job" value="1">
                            <input type="hidden" name="job_id" value="<?php echo intval($job['id']); ?>">
                            <button type="submit" class="btn-delete-job">🗑️ Remove Job</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="no-jobs-message">
                <p>📭 You haven't posted any jobs yet.</p>
                <p><a href="post_job.php">📝 Post your first job now! →</a></p>
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>