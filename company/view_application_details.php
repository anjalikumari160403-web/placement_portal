<?php
session_start();
if(!isset($_SESSION['company_id'])){ 
    header("Location: company_login.php"); 
    exit; 
}
include("../db/db_connect.php");

$company_id = $_SESSION['company_id'];
$app_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if($app_id == 0) {
    header("Location: view_applications.php");
    exit;
}

$stmt = $conn->prepare("
    SELECT 
        ja.id,
        ja.student_id,
        su.name,
        su.email,
        su.phone,
        su.dob,
        su.gender,
        su.department,
        su.cgpa,
        su.skills,
        su.cv_file,
        jp.job_title,
        ja.application_date
    FROM job_applications ja
    JOIN job_postings jp ON ja.job_id = jp.id
    JOIN student_users su ON ja.student_id = su.id
    WHERE ja.id = ? AND jp.company_id = ?
");

$stmt->bind_param("ii", $app_id, $company_id);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows == 0) {
    header("Location: view_applications.php");
    exit;
}

$application = $result->fetch_assoc();

// Handle CV Download
if(isset($_GET['download_cv']) && $_GET['download_cv'] == 1) {
    if($application['cv_file']) {
        $upload_dir = "../uploads/cv/";
        $filepath = $upload_dir . $application['cv_file'];
        
        if(file_exists($filepath)) {
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . htmlspecialchars($application['name']) . '_CV.pdf"');
            header('Content-Length: ' . filesize($filepath));
            readfile($filepath);
            exit;
        } else {
            $error = "CV file not found on server!";
        }
    }
}

// Handle CV View in new tab
if(isset($_GET['view_cv']) && $_GET['view_cv'] == 1) {
    if($application['cv_file']) {
        $upload_dir = "../uploads/cv/";
        $filepath = $upload_dir . $application['cv_file'];
        
        if(file_exists($filepath)) {
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . htmlspecialchars($application['name']) . '_CV.pdf"');
            readfile($filepath);
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application Details</title>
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
        }

        .navbar {
            background: rgba(30, 60, 114, 0.95);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            color: white;
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
            position: sticky;
            top: 0;
            z-index: 100;
            border-bottom: 2px solid rgba(255, 255, 255, 0.1);
        }

        .navbar strong {
            font-size: 22px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 700;
        }

        .navbar a {
            color: white;
            text-decoration: none;
            font-weight: bold;
            transition: all 0.3s ease;
            padding: 10px 18px;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .navbar a:hover {
            background: rgba(255, 255, 255, 0.25);
            color: #FFD700;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(255, 255, 255, 0.2);
        }

        /* Transparent Container */
        .container {
            max-width: 900px;
            margin: 40px auto;
            background: rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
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
            color: #1a1a1a;
            border-bottom: 3px solid #667eea;
            padding-bottom: 15px;
            margin-bottom: 30px;
            font-size: 28px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 700;
            text-shadow: 1px 1px 2px rgba(255, 255, 255, 0.3);
        }

        /* Transparent Info Section */
        .info-section {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        /* Transparent Info Group */
        .info-group {
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            padding: 20px;
            border-radius: 12px;
            border-left: 4px solid #667eea;
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
        }

        .info-group::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 3px;
            background: linear-gradient(90deg, transparent, #667eea, transparent);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .info-group:hover::before {
            transform: scaleX(1);
        }

        .info-group:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateX(5px) translateY(-5px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .info-group label {
            display: block;
            color: #2c3e50;
            font-weight: bold;
            margin-bottom: 8px;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 1px;
            text-shadow: 1px 1px 1px rgba(255, 255, 255, 0.3);
        }

        .info-group p {
            color: #1a1a1a;
            font-size: 15px;
            margin: 0;
            line-height: 1.6;
            word-break: break-word;
            font-weight: 500;
        }

        /* Transparent CV Section */
        .cv-section {
            background: rgba(102, 126, 234, 0.15);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            padding: 30px;
            border-radius: 15px;
            border: 2px solid rgba(102, 126, 234, 0.3);
            margin: 30px 0;
            text-align: center;
            transition: all 0.3s ease;
        }

        .cv-section:hover {
            background: rgba(102, 126, 234, 0.2);
            border: 2px solid rgba(102, 126, 234, 0.4);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.15);
        }

        .cv-section h3 {
            color: #1a1a1a;
            margin-bottom: 20px;
            font-size: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-weight: 700;
            text-shadow: 1px 1px 1px rgba(255, 255, 255, 0.3);
        }

        .cv-status {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: bold;
            font-size: 14px;
        }

        .cv-status.has-cv {
            background: rgba(212, 237, 218, 0.8);
            color: #1a1a1a;
            border: 2px solid rgba(21, 87, 36, 0.3);
            backdrop-filter: blur(5px);
        }

        .cv-status.no-cv {
            background: rgba(248, 215, 218, 0.8);
            color: #1a1a1a;
            border: 2px solid rgba(114, 28, 36, 0.3);
            backdrop-filter: blur(5px);
        }

        .cv-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .cv-button {
            padding: 12px 25px;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            min-width: 150px;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        .btn-download-cv {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
        }

        .btn-download-cv:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(40, 167, 69, 0.5);
            background: linear-gradient(135deg, #20c997 0%, #17a2b8 100%);
        }

        .btn-view-cv {
            background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(23, 162, 184, 0.3);
        }

        .btn-view-cv:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(23, 162, 184, 0.5);
            background: linear-gradient(135deg, #138496 0%, #0c5460 100%);
        }

        .button-group {
            display: flex;
            gap: 15px;
            margin-top: 40px;
            flex-wrap: wrap;
            justify-content: center;
        }

        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            min-width: 150px;
            justify-content: center;
        }

        .btn-back {
            background: linear-gradient(135deg, #6c757d 0%, #5a6268 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(108, 117, 125, 0.3);
        }

        .btn-back:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(108, 117, 125, 0.5);
            background: linear-gradient(135deg, #5a6268 0%, #495057 100%);
        }

        .btn-contact {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }

        .btn-contact:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.5);
            background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
        }

        .error-message {
            background: rgba(248, 215, 218, 0.85);
            backdrop-filter: blur(5px);
            -webkit-backdrop-filter: blur(5px);
            color: #1a1a1a;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid rgba(114, 28, 36, 0.3);
            margin-bottom: 20px;
            font-weight: bold;
        }

        .success-message {
            background: rgba(212, 237, 218, 0.85);
            backdrop-filter: blur(5px);
            -webkit-backdrop-filter: blur(5px);
            color: #1a1a1a;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid rgba(21, 87, 36, 0.3);
            margin-bottom: 20px;
            font-weight: bold;
        }

        .divider {
            height: 2px;
            background: linear-gradient(90deg, transparent, rgba(102, 126, 234, 0.3), transparent);
            margin: 30px 0;
        }

        @media (max-width: 768px) {
            .container {
                margin: 20px;
                padding: 25px;
                border-radius: 15px;
            }

            h2 {
                font-size: 24px;
            }

            .info-section {
                grid-template-columns: 1fr;
                gap: 15px;
            }

            .button-group {
                flex-direction: column;
            }

            .btn, .cv-button {
                width: 100%;
            }

            .navbar {
                flex-direction: column;
                gap: 15px;
            }

            .cv-buttons {
                flex-direction: column;
            }

            .info-group {
                padding: 15px;
            }

            .info-group label {
                font-size: 10px;
            }

            .info-group p {
                font-size: 14px;
            }
        }
    </style>
</head>
<body>

<div class="navbar">
    <strong>📄 Application Details</strong>
    <a href="view_applications.php">← Back to Applications</a>
</div>

<div class="container">
    <?php if(isset($error)): ?>
        <div class="error-message">⚠️ <?php echo $error; ?></div>
    <?php endif; ?>

    <h2>👤 Candidate Information</h2>

    <div class="info-section">
        <div class="info-group">
            <label>📝 Full Name</label>
            <p><?php echo htmlspecialchars($application['name']); ?></p>
        </div>

        <div class="info-group">
            <label>📧 Email</label>
            <p><?php echo htmlspecialchars($application['email']); ?></p>
        </div>

        <div class="info-group">
            <label>📱 Phone</label>
            <p><?php echo htmlspecialchars($application['phone'] ?? 'Not provided'); ?></p>
        </div>

        <div class="info-group">
            <label>🎓 Department</label>
            <p><?php echo htmlspecialchars($application['department'] ?? 'Not provided'); ?></p>
        </div>

        <div class="info-group">
            <label>📊 CGPA</label>
            <p><?php echo htmlspecialchars($application['cgpa'] ?? 'Not provided'); ?></p>
        </div>

        <div class="info-group">
            <label>👶 Date of Birth</label>
            <p><?php echo $application['dob'] ? date('d M, Y', strtotime($application['dob'])) : 'Not provided'; ?></p>
        </div>

        <div class="info-group">
            <label>⚧ Gender</label>
            <p><?php echo htmlspecialchars($application['gender'] ?? 'Not provided'); ?></p>
        </div>

        <div class="info-group">
            <label>💼 Job Applied For</label>
            <p><?php echo htmlspecialchars($application['job_title']); ?></p>
        </div>

        <div class="info-group">
            <label>📅 Applied On</label>
            <p><?php echo date('d M, Y H:i A', strtotime($application['application_date'])); ?></p>
        </div>

        <div class="info-group">
            <label>🎯 Skills</label>
            <p><?php echo htmlspecialchars($application['skills'] ?? 'Not provided'); ?></p>
        </div>
    </div>

    <div class="divider"></div>

    <!-- CV Section -->
    <div class="cv-section">
        <h3>📄 Resume/CV</h3>

        <?php if($application['cv_file']): ?>
            <div class="cv-status has-cv">
                ✓ CV Available: <strong><?php echo htmlspecialchars($application['cv_file']); ?></strong>
            </div>
            <div class="cv-buttons">
                <a href="?id=<?php echo $app_id; ?>&view_cv=1" class="cv-button btn-view-cv" target="_blank">
                    👁️ View CV
                </a>
                <a href="?id=<?php echo $app_id; ?>&download_cv=1" class="cv-button btn-download-cv">
                    ⬇️ Download CV
                </a>
            </div>
        <?php else: ?>
            <div class="cv-status no-cv">
                ✗ No CV Uploaded - This candidate has not uploaded their resume yet
            </div>
        <?php endif; ?>
    </div>

    <div class="divider"></div>

    <!-- Action Buttons -->
    <div class="button-group">
        <a href="view_applications.php" class="btn btn-back">← Back to Applications</a>
        
    </div>
</div>

<?php $stmt->close(); ?>
</body>
</html>