<?php
session_start();
if(!isset($_SESSION['student_id'])){
    header("Location: student_login.php");
    exit();
}

include("../db/db_connect.php");
$student_id = $_SESSION['student_id'];

// Check if student account is still approved (not rejected by admin)
$status_check = $conn->prepare("SELECT COALESCE(application_status, 'Pending') as application_status FROM student_users WHERE id = ?");
$status_check->bind_param("i", $student_id);
$status_check->execute();
$status_result = $status_check->get_result();
if($status_result->num_rows > 0){
    $status_row = $status_result->fetch_assoc();
    if($status_row['application_status'] == 'Rejected'){
        session_destroy();
        header("Location: student_login.php?rejected=1");
        exit();
    }
}
$status_check->close();

// Fetch student CV
$cv_stmt = $conn->prepare("SELECT cv_file FROM student_users WHERE id = ?");
$cv_stmt->bind_param("i", $student_id);
$cv_stmt->execute();
$cv_result = $cv_stmt->get_result();
$student_cv = $cv_result->fetch_assoc();
$cv_stmt->close();

// Handle search & sort with prepared statements
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : '';
$order = 'ORDER BY jp.id DESC';

if($sort == 'asc') {
    $order = 'ORDER BY jp.salary_range ASC';
} else if($sort == 'desc') {
    $order = 'ORDER BY jp.salary_range DESC';
}

// Fetch jobs using prepared statements - ONLY ACTIVE JOBS (status != 'removed')
$jobs_query = "
    SELECT jp.id, jp.job_title, jp.salary_range, jp.required_skills, jp.job_type, jp.location, jp.job_description, jp.status, c.company_name as company_name
    FROM job_postings jp
    LEFT JOIN company_users c ON jp.company_id = c.id
    WHERE (jp.job_title LIKE ? OR c.company_name LIKE ? OR jp.job_description LIKE ?)
    AND jp.status != 'removed'
    $order
    LIMIT 100
";

$stmt = $conn->prepare($jobs_query);

if(!$stmt) {
    die("Database error: " . htmlspecialchars($conn->error));
}

$search_term = "%".$search."%";
$stmt->bind_param("sss", $search_term, $search_term, $search_term);
$stmt->execute();
$jobs = $stmt->get_result();

if(!$jobs) {
    die("Query error: " . htmlspecialchars($stmt->error));
}

// Handle Apply
$message = "";
if(isset($_GET['apply'])){
    $job_id = intval($_GET['apply']);
    
    // Verify job exists and is not removed
    $verify_job = $conn->prepare("SELECT id, status FROM job_postings WHERE id = ?");
    if($verify_job){
        $verify_job->bind_param("i", $job_id);
        $verify_job->execute();
        $verify_result = $verify_job->get_result();
        $job_exists = $verify_result->fetch_assoc();
        $verify_job->close();
        
        if(!$job_exists || $job_exists['status'] == 'removed'){
            $message = "❌ This job is no longer available. It has been removed by the company.";
        } else {
            // Check if already applied
            $check_stmt = $conn->prepare("SELECT id FROM job_applications WHERE student_id = ? AND job_id = ?");
            
            if($check_stmt) {
                $check_stmt->bind_param("ii", $student_id, $job_id);
                $check_stmt->execute();
                $check_result = $check_stmt->get_result();
                
                if($check_result->num_rows == 0){
                    $apply_stmt = $conn->prepare("INSERT INTO job_applications(student_id, job_id, application_date, status) VALUES(?, ?, NOW(), 'pending')");
                    
                    if($apply_stmt) {
                        $apply_stmt->bind_param("ii", $student_id, $job_id);
                        
                        if($apply_stmt->execute()) {
                            $message = "✅ Applied successfully!";
                        } else {
                            $message = "❌ Error applying for job: " . htmlspecialchars($apply_stmt->error);
                        }
                        $apply_stmt->close();
                    }
                } else {
                    $message = "⚠️ You already applied for this job.";
                }
                $check_stmt->close();
            }
        }
    }
}

// Handle CV Download
if(isset($_GET['download_cv']) && $_GET['download_cv'] == 1) {
    if($student_cv && $student_cv['cv_file']) {
        $upload_dir = "../uploads/cv/";
        $filepath = $upload_dir . $student_cv['cv_file'];
        
        if(file_exists($filepath)) {
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . basename($filepath) . '"');
            header('Content-Length: ' . filesize($filepath));
            readfile($filepath);
            exit;
        } else {
            $message = "❌ CV file not found!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Dashboard</title>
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
    flex-wrap: wrap;
    gap: 15px;
    position: sticky;
    top: 0;
    z-index: 1000;
}

.navbar-brand {
    font-size: 24px;
    font-weight: 700;
    color: #fff;
    text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
}

.navbar-welcome {
    color: #FFD700;
    font-weight: 600;
    text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
}

.navbar-links {
    display: flex;
    gap: 15px;
    align-items: center;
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
    width: 95%; 
    max-width: 1200px; 
    margin: 30px auto; 
    padding-bottom: 40px;
}

.header-section {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    flex-wrap: wrap;
    gap: 20px;
}

h2 { 
    color: #1a1a1a;
    font-size: 36px;
    font-weight: 700;
    text-shadow: 2px 2px 4px rgba(255, 255, 255, 0.5);
    background: rgba(255, 255, 255, 0.25);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    padding: 15px 25px;
    border-radius: 12px;
    border: 1px solid rgba(255, 255, 255, 0.3);
}

.cv-section {
    background: rgba(255, 255, 255, 0.25);
    backdrop-filter: blur(15px);
    -webkit-backdrop-filter: blur(15px);
    border: 1px solid rgba(255, 255, 255, 0.3);
    padding: 18px 25px;
    border-radius: 12px;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
    display: flex;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    transition: all 0.3s ease;
}

.cv-section:hover {
    background: rgba(255, 255, 255, 0.35);
    transform: translateY(-3px);
    box-shadow: 0 12px 40px rgba(0, 0, 0, 0.25);
}

.cv-status {
    display: flex;
    align-items: center;
    gap: 10px;
    font-weight: 700;
    font-size: 15px;
    text-shadow: 1px 1px 2px rgba(255, 255, 255, 0.5);
}

.cv-status.has-cv {
    color: #0d5c1e;
}

.cv-status.no-cv {
    color: #8b1a1a;
}

.btn-cv-download {
    padding: 11px 22px;
    background: rgba(40, 167, 69, 0.85);
    color: white;
    border: 1px solid rgba(255, 255, 255, 0.3);
    border-radius: 10px;
    cursor: pointer;
    font-weight: 600;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-block;
    font-size: 14px;
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
}

.btn-cv-download:hover {
    background: rgba(32, 201, 151, 0.95);
    transform: translateY(-3px);
    box-shadow: 0 6px 20px rgba(40, 167, 69, 0.4);
}

.btn-cv-view {
    padding: 11px 22px;
    background: rgba(23, 162, 184, 0.85);
    color: white;
    border: 1px solid rgba(255, 255, 255, 0.3);
    border-radius: 10px;
    cursor: pointer;
    font-weight: 600;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-block;
    font-size: 14px;
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
}

.btn-cv-view:hover {
    background: rgba(19, 132, 150, 0.95);
    transform: translateY(-3px);
    box-shadow: 0 6px 20px rgba(23, 162, 184, 0.4);
}

.message { 
    text-align: center; 
    color: #0a3d0f; 
    margin-bottom: 20px;
    padding: 15px;
    background: rgba(212, 237, 218, 0.85);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border: 2px solid rgba(195, 230, 203, 0.6);
    border-radius: 12px;
    animation: slideIn 0.4s ease-in;
    font-weight: 600;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
}

.error-message {
    text-align: center;
    color: #721c24;
    margin-bottom: 20px;
    padding: 15px;
    background: rgba(248, 215, 218, 0.85);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border: 2px solid rgba(245, 198, 203, 0.6);
    border-radius: 12px;
    animation: slideIn 0.4s ease-in;
    font-weight: 600;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
}

.warning-message {
    text-align: center;
    color: #856404;
    margin-bottom: 20px;
    padding: 15px;
    background: rgba(255, 243, 205, 0.85);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border: 2px solid rgba(255, 235, 177, 0.6);
    border-radius: 12px;
    animation: slideIn 0.4s ease-in;
    font-weight: 600;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
}

@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateY(-15px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

form.search { 
    text-align: center; 
    margin-bottom: 35px;
    background: rgba(255, 255, 255, 0.25);
    backdrop-filter: blur(15px);
    -webkit-backdrop-filter: blur(15px);
    border: 1px solid rgba(255, 255, 255, 0.3);
    padding: 25px;
    border-radius: 15px;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
    transition: all 0.3s ease;
}

form.search:hover {
    background: rgba(255, 255, 255, 0.35);
    box-shadow: 0 12px 40px rgba(0, 0, 0, 0.25);
}

input[type=text] { 
    padding: 14px 18px; 
    width: 320px; 
    border-radius: 10px; 
    border: 2px solid rgba(255, 255, 255, 0.4);
    background: rgba(255, 255, 255, 0.3);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    font-size: 15px;
    transition: all 0.3s ease;
    color: #1a1a1a;
    font-weight: 500;
}

input[type=text]::placeholder {
    color: #333;
    opacity: 0.7;
}

input[type=text]:focus {
    outline: none;
    border-color: rgba(255, 215, 0, 0.8);
    background: rgba(255, 255, 255, 0.4);
    box-shadow: 0 0 15px rgba(255, 215, 0, 0.3);
}

select { 
    padding: 14px 18px; 
    border-radius: 10px; 
    border: 2px solid rgba(255, 255, 255, 0.4);
    background: rgba(255, 255, 255, 0.3);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    font-size: 15px;
    margin-left: 10px;
    transition: all 0.3s ease;
    cursor: pointer;
    color: #1a1a1a;
    font-weight: 500;
}

select:focus {
    outline: none;
    border-color: rgba(255, 215, 0, 0.8);
    background: rgba(255, 255, 255, 0.4);
    box-shadow: 0 0 15px rgba(255, 215, 0, 0.3);
}

button { 
    padding: 14px 25px; 
    border-radius: 10px; 
    border: none; 
    background: rgba(30, 60, 114, 0.85);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    color: white; 
    cursor: pointer;
    font-size: 15px;
    font-weight: 700;
    margin-left: 10px;
    transition: all 0.3s ease;
    border: 1px solid rgba(255, 255, 255, 0.2);
    text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
}

button:hover { 
    background: rgba(42, 82, 152, 0.95);
    transform: translateY(-3px);
    box-shadow: 0 6px 20px rgba(30, 60, 114, 0.4);
}

.jobs-grid { 
    display: grid; 
    grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); 
    gap: 28px; 
}

.job-card { 
    background: rgba(255, 255, 255, 0.25);
    backdrop-filter: blur(15px);
    -webkit-backdrop-filter: blur(15px);
    border: 1px solid rgba(255, 255, 255, 0.3);
    border-radius: 16px; 
    padding: 28px; 
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2); 
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    border-left: 5px solid rgba(30, 60, 114, 0.7);
    position: relative;
    overflow: hidden;
}

.job-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.1) 0%, rgba(255, 255, 255, 0) 100%);
    opacity: 0;
    transition: opacity 0.3s ease;
}

.job-card:hover::before {
    opacity: 1;
}

.job-card:hover { 
    background: rgba(255, 255, 255, 0.35);
    box-shadow: 0 16px 48px rgba(0, 0, 0, 0.3); 
    transform: translateY(-12px) scale(1.02);
    border-left-color: #FFD700;
}

.job-card.removed {
    opacity: 0.6;
    pointer-events: none;
    border-left-color: #dc3545;
}

.job-card h3 { 
    color: #0d1b2a;
    margin: 0 0 18px 0; 
    font-size: 20px;
    font-weight: 700;
    text-shadow: 1px 1px 2px rgba(255, 255, 255, 0.5);
}

.job-card p { 
    margin: 14px 0;
    color: #1a1a1a;
    font-size: 14px;
    line-height: 1.6;
    font-weight: 500;
}

.job-card strong {
    color: #0d1b2a;
    font-weight: 700;
}

.job-meta {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
    margin: 18px 0;
    padding: 18px;
    border-top: 2px solid rgba(255, 255, 255, 0.3);
    border-bottom: 2px solid rgba(255, 255, 255, 0.3);
    background: rgba(255, 255, 255, 0.15);
    border-radius: 10px;
}

.job-meta-item {
    font-size: 13px;
    color: #1a1a1a;
    font-weight: 500;
}

.job-status-badge {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    margin-top: 8px;
}

.job-status-badge.active {
    background: rgba(40, 167, 69, 0.3);
    color: #0d5c1e;
}

.job-status-badge.closed {
    background: rgba(255, 193, 7, 0.3);
    color: #856404;
}

a.button { 
    display: inline-block; 
    margin-top: 18px; 
    width: 100%;
    padding: 14px 24px; 
    background: rgba(30, 60, 114, 0.85);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    color: white; 
    border-radius: 10px; 
    text-decoration: none; 
    transition: all 0.3s ease; 
    font-weight: 700;
    text-align: center;
    cursor: pointer;
    border: 1px solid rgba(255, 255, 255, 0.2);
    font-size: 15px;
    text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
}

a.button:hover { 
    background: rgba(42, 82, 152, 0.95);
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(30, 60, 114, 0.5);
}

a.button:active {
    transform: scale(0.98);
}

.no-jobs {
    text-align: center;
    padding: 70px 30px;
    color: #1a1a1a;
    background: rgba(255, 255, 255, 0.25);
    backdrop-filter: blur(15px);
    -webkit-backdrop-filter: blur(15px);
    border: 1px solid rgba(255, 255, 255, 0.3);
    border-radius: 16px;
    grid-column: 1 / -1;
    font-weight: 600;
    font-size: 16px;
}

.no-jobs-icon {
    font-size: 56px;
    margin-bottom: 18px;
    opacity: 0.8;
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

    .header-section {
        flex-direction: column;
        align-items: flex-start;
    }

    h2 {
        font-size: 28px;
    }

    .cv-section {
        flex-direction: column;
        align-items: flex-start;
        width: 100%;
    }

    form.search {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    input[type=text] {
        width: 100%;
        margin: 0 !important;
    }

    select {
        width: 100%;
        margin: 0 !important;
    }

    button {
        width: 100%;
        margin: 0 !important;
    }

    .jobs-grid {
        grid-template-columns: 1fr;
    }

    .job-meta {
        grid-template-columns: 1fr;
    }
}
</style>
</head>
<body>

<div class="navbar">
    <div class="navbar-brand">📊 Student Dashboard</div>
    <div class="navbar-links">
        <span class="navbar-welcome">Welcome, <?= htmlspecialchars($_SESSION['student_name'] ?? 'Student'); ?></span>
        <a href="student_applied.php">📋 My Applications</a>
        <a href="student_profile.php">👤 Profile</a>
        <a href="logout.php">🚪 Logout</a>
    </div>
</div>

<div class="container">
    <div class="header-section">
        <h2>📋 Available Jobs</h2>
        
        <!-- CV Section -->
        <div class="cv-section">
            <?php if($student_cv && $student_cv['cv_file']): ?>
                <div class="cv-status has-cv">
                    ✅ CV Uploaded
                </div>
                <a href="?download_cv=1" class="btn-cv-download">⬇ Download CV</a>
            <?php else: ?>
                <div class="cv-status no-cv">
                    ❌ No CV Uploaded
                </div>
                <a href="student_profile.php" class="btn-cv-view">📤 Upload CV</a>
            <?php endif; ?>
        </div>
    </div>

    <?php 
    if($message != "") {
        if(strpos($message, '✅') !== false || strpos($message, 'successfully') !== false) {
            echo "<div class='message'>$message</div>";
        } elseif(strpos($message, '⚠️') !== false) {
            echo "<div class='warning-message'>$message</div>";
        } else {
            echo "<div class='error-message'>$message</div>";
        }
    }
    ?>

    <!-- Search & Sort Form -->
    <form method="get" class="search">
        <div>
            <input type="text" name="search" placeholder="🔍 Search Job Title or Company Name..." value="<?= htmlspecialchars($search) ?>">
        </div>
        <div style="display: flex; gap: 10px; justify-content: center; flex-wrap: wrap;">
            <select name="sort" onchange="this.form.submit()">
                <option value="">💰 Sort by Salary</option>
                <option value="asc" <?= ($sort=='asc')?'selected':'' ?>>Low to High</option>
                <option value="desc" <?= ($sort=='desc')?'selected':'' ?>>High to Low</option>
            </select>
            <button type="submit">🔎 Search</button>
        </div>
    </form>

    <div class="jobs-grid">
    <?php 
    if($jobs->num_rows > 0) {
        while($job = $jobs->fetch_assoc()) { 
    ?>
    <div class="job-card <?php echo ($job['status'] == 'removed') ? 'removed' : ''; ?>">
        <h3>💼 <?= htmlspecialchars($job['job_title']); ?></h3>
        <p><strong>🏢 Company:</strong> <?= htmlspecialchars($job['company_name'] ?? 'Unknown'); ?></p>
        <p><strong>📍 Location:</strong> <?= htmlspecialchars($job['location'] ?? 'Not specified'); ?></p>
        
        <div class="job-meta">
            <div class="job-meta-item">
                <strong>💰 Salary:</strong><br>
                <?= htmlspecialchars($job['salary_range'] ?? 'Not specified'); ?>
            </div>
            <div class="job-meta-item">
                <strong>📅 Type:</strong><br>
                <?= htmlspecialchars($job['job_type'] ?? 'Not specified'); ?>
            </div>
        </div>
        
        <p><strong>🎯 Skills Required:</strong><br><?= htmlspecialchars($job['required_skills'] ?? 'Not specified'); ?></p>
        
        <?php if($job['status'] == 'closed'): ?>
            <span class="job-status-badge closed">🔒 Applications Closed</span>
        <?php else: ?>
            <span class="job-status-badge active">✅ Active</span>
        <?php endif; ?>
        
        <a class="button" href="?apply=<?= $job['id']; ?>">✅ Apply Now</a>
    </div>
    <?php 
        }
    } else {
        echo "<div class='no-jobs'><div class='no-jobs-icon'>🔍</div><div>No active jobs found. Try a different search or check back later!</div></div>";
    }
    ?>
    </div>

</div>

</body>
</html>