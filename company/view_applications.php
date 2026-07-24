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

// Redirect if rejected
if ($current_status == 'inactive') {
    $_SESSION['error_message'] = '❌ Your account has been rejected. You cannot access applications.';
    header("Location: company_dashboard.php");
    exit;
}

$message = "";

// Handle Accept/Reject actions
if(isset($_GET['action']) && isset($_GET['app_id'])) {
    $app_id = intval($_GET['app_id']);
    $action = $_GET['action'];
    
    if($action == 'accept' || $action == 'reject') {
        $status = ($action == 'accept') ? 'accepted' : 'rejected';
        
        // Verify application belongs to this company
        $verify_stmt = $conn->prepare("
            SELECT ja.id FROM job_applications ja
            JOIN job_postings jp ON ja.job_id = jp.id
            WHERE ja.id = ? AND jp.company_id = ?
        ");
        
        if($verify_stmt) {
            $verify_stmt->bind_param("ii", $app_id, $company_id);
            $verify_stmt->execute();
            $verify_result = $verify_stmt->get_result();
            
            if($verify_result->num_rows > 0) {
                // Update application status
                $update_stmt = $conn->prepare("UPDATE job_applications SET status = ? WHERE id = ?");
                
                if($update_stmt) {
                    $update_stmt->bind_param("si", $status, $app_id);
                    
                    if($update_stmt->execute()) {
                        $message = "Application " . ucfirst($action) . "ed successfully!";
                    } else {
                        $message = "Error updating application: " . $update_stmt->error;
                    }
                    $update_stmt->close();
                }
            } else {
                $message = "Application not found or unauthorized!";
            }
            $verify_stmt->close();
        }
    }
}

// Use prepared statements to prevent SQL injection
$stmt = $conn->prepare("
    SELECT 
        ja.id AS app_id, 
        su.name AS student_name, 
        jp.job_title, 
        ja.application_date,
        ja.status,
        su.email AS student_email
    FROM job_applications ja
    JOIN job_postings jp ON ja.job_id = jp.id
    JOIN student_users su ON ja.student_id = su.id
    WHERE jp.company_id = ?
    ORDER BY ja.application_date DESC
");

if(!$stmt) {
    die("Database error: " . $conn->error);
}

$stmt->bind_param("i", $company_id);
$stmt->execute();
$result = $stmt->get_result();

if(!$result) {
    die("Query error: " . $stmt->error);
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Applications</title>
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
            width: 95%;
            max-width: 1300px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 35px;
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
            margin-bottom: 40px;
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
            color: #0d1b2a;
            margin: 0;
            border-bottom: 3px solid rgba(255, 215, 0, 0.6);
            padding-bottom: 15px;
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

        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-15px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .no-applications {
            text-align: center;
            color: #1a1a1a;
            padding: 50px 20px;
            font-size: 18px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 15px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            font-weight: 600;
        }

        .table-container {
            overflow-x: auto;
            border-radius: 15px;
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 0;
        }

        th {
            background: rgba(102, 126, 234, 0.85);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            color: white;
            padding: 16px;
            text-align: left;
            font-weight: 700;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        td {
            padding: 16px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            color: #1a1a1a;
            font-weight: 500;
        }

        tbody tr {
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            transition: all 0.3s ease;
        }

        tbody tr:hover {
            background: rgba(255, 255, 255, 0.35);
            transform: scale(1.01);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        tbody tr:nth-child(even) {
            background: rgba(255, 255, 255, 0.25);
        }

        tbody tr:nth-child(even):hover {
            background: rgba(255, 255, 255, 0.4);
        }

        .status-badge {
            padding: 8px 16px;
            border-radius: 8px;
            font-weight: 700;
            text-align: center;
            display: inline-block;
            font-size: 13px;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
        }

        .status-badge:hover {
            transform: scale(1.05);
        }

        .status-pending {
            background: rgba(255, 193, 7, 0.85);
            color: #704d00;
        }

        .status-accepted {
            background: rgba(40, 167, 69, 0.85);
            color: #0a3d0f;
        }

        .status-rejected {
            background: rgba(220, 53, 69, 0.85);
            color: #5a0000;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 9px 16px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 8px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 700;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.2);
        }

        .btn-view {
            background: rgba(13, 110, 253, 0.85);
            color: white;
        }

        .btn-view:hover {
            background: rgba(11, 94, 215, 0.95);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(13, 110, 253, 0.4);
        }

        .btn-accept {
            background: rgba(40, 167, 69, 0.85);
            color: white;
        }

        .btn-accept:hover {
            background: rgba(33, 136, 56, 0.95);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.4);
        }

        .btn-reject {
            background: rgba(220, 53, 69, 0.85);
            color: white;
        }

        .btn-reject:hover {
            background: rgba(200, 35, 51, 0.95);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(220, 53, 69, 0.4);
        }

        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            background: rgba(108, 117, 125, 0.5);
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 35px;
        }

        .stat-card {
            background: rgba(102, 126, 234, 0.85);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: white;
            padding: 28px;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }

        .stat-card:hover::before {
            left: 100%;
        }

        .stat-card:hover {
            transform: translateY(-10px) scale(1.03);
            box-shadow: 0 15px 40px rgba(102, 126, 234, 0.4);
        }

        .stat-card:nth-child(1) {
            background: rgba(102, 126, 234, 0.85);
        }

        .stat-card:nth-child(2) {
            background: rgba(255, 193, 7, 0.85);
        }

        .stat-card:nth-child(3) {
            background: rgba(40, 167, 69, 0.85);
        }

        .stat-card:nth-child(4) {
            background: rgba(220, 53, 69, 0.85);
        }

        .stat-card h3 {
            margin: 0;
            font-size: 42px;
            font-weight: 800;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }

        .stat-card p {
            margin: 8px 0 0 0;
            opacity: 0.95;
            font-size: 16px;
            font-weight: 600;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.2);
        }

        .stat-icon {
            font-size: 32px;
            margin-bottom: 10px;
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

            .container {
                padding: 20px;
            }

            .header-section {
                flex-direction: column-reverse;
            }

            h2 {
                border-bottom: none;
                padding-bottom: 0;
                font-size: 24px;
            }

            .table-container {
                overflow-x: auto;
            }

            table {
                font-size: 13px;
                min-width: 900px;
            }

            th, td {
                padding: 10px;
            }

            .action-buttons {
                flex-direction: column;
                gap: 5px;
            }

            .btn {
                width: 100%;
                padding: 8px;
            }

            .back-btn {
                width: 100%;
                text-align: center;
            }

            .stats {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
<div class="navbar">
    <div class="navbar-brand">Welcome, <?php echo htmlspecialchars($_SESSION['company_name']); ?></div>
    <div class="navbar-links">
        <a href="company_dashboard.php">🏠 Dashboard</a>
        <a href="post_job.php">📝 Post Job</a>
        <a href="logout.php">🚪 Logout</a>
    </div>
</div>

<div class="container">
    <div class="header-section">
        <h2>📋 Student Applications</h2>
        <a href="company_dashboard.php" class="back-btn">← Back to Dashboard</a>
    </div>
    
    <?php
    if($message != "") {
        if(strpos($message, 'Error') !== false) {
            echo "<div class='message error'>✗ $message</div>";
        } else {
            echo "<div class='message success'>✓ $message</div>";
        }
    }

    $total_applications = $result->num_rows;
    $pending = 0;
    $accepted = 0;
    $rejected = 0;

    // Count statuses
    $result->data_seek(0);
    while($row = $result->fetch_assoc()) {
        if(empty($row['status']) || $row['status'] == 'pending') $pending++;
        else if($row['status'] == 'accepted') $accepted++;
        else if($row['status'] == 'rejected') $rejected++;
    }
    $result->data_seek(0);
    ?>

    <div class="stats">
        <div class="stat-card">
            <div class="stat-icon">📊</div>
            <h3><?php echo $total_applications; ?></h3>
            <p>Total Applications</p>
        </div>
        <div class="stat-card">
            <div class="stat-icon">⏳</div>
            <h3><?php echo $pending; ?></h3>
            <p>Pending</p>
        </div>
        <div class="stat-card">
            <div class="stat-icon">✅</div>
            <h3><?php echo $accepted; ?></h3>
            <p>Accepted</p>
        </div>
        <div class="stat-card">
            <div class="stat-icon">❌</div>
            <h3><?php echo $rejected; ?></h3>
            <p>Rejected</p>
        </div>
    </div>

    <?php if($total_applications == 0): ?>
        <div class="no-applications">
            <p style="font-size: 48px; margin-bottom: 15px;">🔍</p>
            <p>No applications received yet.</p>
        </div>
    <?php else: ?>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>👤 Student Name</th>
                        <th>📧 Email</th>
                        <th>💼 Job Title</th>
                        <th>📅 Applied On</th>
                        <th>📊 Status</th>
                        <th>⚙️ Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $app_num = 1;
                    $result->data_seek(0);
                    while($row = $result->fetch_assoc()): 
                        $status = !empty($row['status']) ? $row['status'] : 'pending';
                        $is_pending = ($status == 'pending');
                    ?>
                    <tr>
                        <td><?php echo $app_num++; ?></td>
                        <td><strong><?php echo htmlspecialchars($row['student_name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($row['student_email']); ?></td>
                        <td><?php echo htmlspecialchars($row['job_title']); ?></td>
                        <td><?php echo date('M d, Y', strtotime($row['application_date'])); ?></td>
                        <td>
                            <span class="status-badge status-<?php echo $status; ?>">
                                <?php echo ucfirst($status); ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <a href="view_application_details.php?id=<?php echo $row['app_id']; ?>" class="btn btn-view">👁 View</a>
                                
                                <?php if($is_pending): ?>
                                    <a href="?action=accept&app_id=<?php echo $row['app_id']; ?>" class="btn btn-accept" onclick="return confirm('Accept this application?')">✓ Accept</a>
                                    <a href="?action=reject&app_id=<?php echo $row['app_id']; ?>" class="btn btn-reject" onclick="return confirm('Reject this application?')">✗ Reject</a>
                                <?php else: ?>
                                    <button class="btn" disabled><?php echo ucfirst($status); ?></button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php $stmt->close(); ?>
</body>
</html>