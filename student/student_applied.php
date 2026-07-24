<?php
session_start();
if(!isset($_SESSION['student_id'])){
    header("Location: student_login.php");
    exit();
}

include("../db/db_connect.php");
$student_id = $_SESSION['student_id'];

// Use prepared statements to prevent SQL injection
$stmt = $conn->prepare("
    SELECT 
        ja.id AS application_id,
        jp.job_title,
        jp.salary_range,
        jp.required_skills,
        cu.company_name,
        ja.status,
        ja.application_date
    FROM job_applications ja
    JOIN job_postings jp ON ja.job_id = jp.id
    JOIN company_users cu ON jp.company_id = cu.id
    WHERE ja.student_id = ?
    ORDER BY ja.application_date DESC
");

if(!$stmt) {
    die("Database error: " . $conn->error);
}

$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();

if(!$result) {
    die("Query error: " . $stmt->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Applications</title>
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
            padding: 35px;
            background: rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
            margin-bottom: 40px;
        }

        h2 { 
            color: #0d1b2a;
            text-align: center; 
            margin-bottom: 30px;
            border-bottom: 3px solid rgba(255, 215, 0, 0.6);
            padding-bottom: 15px;
            font-size: 32px;
            font-weight: 700;
            text-shadow: 2px 2px 4px rgba(255, 255, 255, 0.5);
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

        .no-applications p {
            margin: 10px 0;
        }

        .no-applications a {
            color: #0d1b2a;
            text-decoration: none;
            font-weight: 700;
            padding: 10px 20px;
            background: rgba(255, 215, 0, 0.3);
            border-radius: 8px;
            display: inline-block;
            margin-top: 15px;
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 215, 0, 0.4);
        }

        .no-applications a:hover {
            background: rgba(255, 215, 0, 0.5);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(255, 215, 0, 0.4);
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

        th, td { 
            padding: 16px; 
            text-align: left;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            color: #1a1a1a;
            font-weight: 500;
        }

        th { 
            background: rgba(30, 60, 114, 0.85);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            color: white;
            font-weight: 700;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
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
                gap: 10px;
                padding: 15px 20px;
            }

            .navbar-links {
                width: 100%;
                flex-wrap: wrap;
                justify-content: center;
            }

            .container {
                padding: 20px;
            }

            h2 {
                font-size: 24px;
            }

            .table-container {
                overflow-x: auto;
            }

            table {
                font-size: 13px;
                min-width: 700px;
            }

            th, td {
                padding: 10px;
            }

            .stats {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

<div class="navbar">
    <div class="navbar-brand">📋 My Applications</div>
    <div class="navbar-links">
        <a href="dashboard.php">🏠 Dashboard</a>
        <a href="student_profile.php">👤 Profile</a>
        <a href="logout.php">🚪 Logout</a>
    </div>
</div>

<div class="container">
    <h2>Jobs You Applied For</h2>

    <?php
    $total_applications = $result->num_rows;
    $accepted = 0;
    $pending = 0;
    $rejected = 0;

    // Count statuses
    $result->data_seek(0);
    while($row = $result->fetch_assoc()) {
        if($row['status'] == 'accepted') $accepted++;
        else if($row['status'] == 'pending') $pending++;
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

    <?php if($total_applications == 0) { ?>
        <div class="no-applications">
            <p style="font-size: 48px; margin-bottom: 15px;">🔍</p>
            <p>You have not applied to any jobs yet.</p>
            <a href="dashboard.php">Browse available jobs →</a>
        </div>
    <?php } else { ?>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>💼 Job Title</th>
                        <th>🏢 Company</th>
                        <th>🎯 Skills Required</th>
                        <th>💰 Salary Range</th>
                        <th>📅 Applied On</th>
                        <th>📊 Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $result->data_seek(0);
                    while($app = $result->fetch_assoc()) { 
                    ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($app['job_title']); ?></strong></td>
                        <td><?php echo htmlspecialchars($app['company_name']); ?></td>
                        <td><?php echo htmlspecialchars($app['required_skills'] ?? 'Not specified'); ?></td>
                        <td><?php echo htmlspecialchars($app['salary_range'] ?? 'Not specified'); ?></td>
                        <td><?php echo date('M d, Y', strtotime($app['application_date'])); ?></td>
                        <td>
                            <span class="status-badge status-<?php echo strtolower($app['status'] ?? 'pending'); ?>">
                                <?php echo ucfirst($app['status'] ?? 'pending'); ?>
                            </span>
                        </td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    <?php } ?>
</div>

<?php $stmt->close(); ?>

</body>
</html>