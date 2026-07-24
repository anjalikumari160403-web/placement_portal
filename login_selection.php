<!DOCTYPE html>
<html>
<head>
    <title>Login Selection</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
            color: white;
            overflow: hidden;
        }

        /* Video Background */
        .video-background {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            z-index: -2;
        }

        /* Animated gradient overlay */
        body::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, 
                rgba(30, 60, 114, 0.7) 0%,
                rgba(42, 82, 152, 0.6) 50%,
                rgba(88, 28, 135, 0.7) 100%);
            z-index: -1;
            animation: gradientShift 15s ease infinite;
        }

        @keyframes gradientShift {
            0%, 100% {
                opacity: 0.7;
            }
            50% {
                opacity: 0.5;
            }
        }

        /* Floating particles effect */
        body::after {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image: 
                radial-gradient(circle, rgba(255, 255, 255, 0.1) 1px, transparent 1px),
                radial-gradient(circle, rgba(255, 255, 255, 0.15) 1px, transparent 1px);
            background-size: 50px 50px, 80px 80px;
            background-position: 0 0, 40px 40px;
            animation: float 20s linear infinite;
            z-index: 0;
        }

        @keyframes float {
            from {
                transform: translateY(0);
            }
            to {
                transform: translateY(-100px);
            }
        }

        .content {
            text-align: center;
            z-index: 1;
            position: relative;
            animation: fadeInUp 1s ease-out;
        }

        @keyframes fadeInUp {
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
            font-size: 48px;
            margin-bottom: 20px;
            font-weight: 700;
            text-shadow: 0 4px 15px rgba(0, 0, 0, 0.5);
            background: linear-gradient(to right, #ffffff, #a8d8ff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            animation: titleGlow 3s ease-in-out infinite;
            letter-spacing: -0.5px;
        }

        @keyframes titleGlow {
            0%, 100% {
                filter: drop-shadow(0 0 10px rgba(255, 255, 255, 0.3));
            }
            50% {
                filter: drop-shadow(0 0 20px rgba(255, 255, 255, 0.6));
            }
        }

        .subtitle {
            font-size: 18px;
            margin-bottom: 50px;
            color: #e8e8e8;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.5);
            letter-spacing: 0.3px;
            font-weight: 500;
        }

        .buttons-container {
            display: flex;
            flex-direction: column;
            gap: 20px;
            align-items: center;
        }

        .button {
            padding: 18px 60px;
            color: white;
            text-decoration: none;
            border-radius: 50px;
            font-size: 20px;
            font-weight: 600;
            display: inline-block;
            position: relative;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.25);
            backdrop-filter: blur(10px);
            border: 2px solid rgba(255, 255, 255, 0.2);
            min-width: 280px;
            letter-spacing: 0.5px;
        }

        /* Admin Button - Blue/Purple gradient */
        .button.admin {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .button.admin:hover {
            background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
            transform: translateY(-8px) scale(1.08);
            box-shadow: 0 15px 40px rgba(102, 126, 234, 0.7);
            border-color: rgba(255, 255, 255, 0.4);
        }

        /* Student Button - Pink/Red gradient */
        .button.student {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        .button.student:hover {
            background: linear-gradient(135deg, #f5576c 0%, #f093fb 100%);
            transform: translateY(-8px) scale(1.08);
            box-shadow: 0 15px 40px rgba(240, 147, 251, 0.7);
            border-color: rgba(255, 255, 255, 0.4);
        }

        /* Company Button - Cyan/Blue gradient */
        .button.company {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }

        .button.company:hover {
            background: linear-gradient(135deg, #00f2fe 0%, #4facfe 100%);
            transform: translateY(-8px) scale(1.08);
            box-shadow: 0 15px 40px rgba(79, 172, 254, 0.7);
            border-color: rgba(255, 255, 255, 0.4);
        }

        /* Ripple effect on click */
        .button::before {
            content: "";
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.4);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
            z-index: 0;
        }

        .button:active::before {
            width: 350px;
            height: 350px;
        }

        /* Icon styling */
        .button-icon {
            margin-right: 10px;
            font-size: 24px;
            vertical-align: middle;
            display: inline-block;
            transition: transform 0.3s ease;
        }

        .button:hover .button-icon {
            transform: scale(1.2) rotate(5deg);
        }

        /* Glassmorphism card effect */
        .glass-card {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-radius: 30px;
            padding: 60px 80px;
            border: 1px solid rgba(255, 255, 255, 0.25);
            box-shadow: 0 8px 32px rgba(31, 38, 135, 0.37),
                        inset 0 1px 2px rgba(255, 255, 255, 0.2);
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .glass-card:hover {
            background: rgba(255, 255, 255, 0.12);
            border-color: rgba(255, 255, 255, 0.35);
            box-shadow: 0 12px 40px rgba(31, 38, 135, 0.5),
                        inset 0 1px 2px rgba(255, 255, 255, 0.3);
        }

        /* Logo styling */
        .logo {
            width: 450px;
            height: 130px;
            margin: 0 auto 40px;
            display: block;
            animation: logoFloat 3s ease-in-out infinite;
            filter: drop-shadow(0 4px 15px rgba(255, 255, 255, 0.2));
            transition: transform 0.3s ease;
        }

        @keyframes logoFloat {
            0%, 100% {
                transform: translateY(0px);
            }
            50% {
                transform: translateY(-10px);
            }
        }

        .glass-card:hover .logo {
            transform: scale(1.05);
        }

        /* Responsive design */
        @media (max-width: 768px) {
            h2 {
                font-size: 36px;
            }

            .glass-card {
                padding: 40px 30px;
                border-radius: 25px;
            }

            .button {
                min-width: 240px;
                padding: 15px 40px;
                font-size: 18px;
            }

            .logo {
                width: 100px;
                height: 100px;
                margin: 0 auto 30px;
            }
        }

        /* Add subtle animation delay to buttons */
        .button:nth-child(1) {
            animation: slideIn 0.5s ease-out 0.2s both;
        }

        .button:nth-child(2) {
            animation: slideIn 0.5s ease-out 0.4s both;
        }

        .button:nth-child(3) {
            animation: slideIn 0.5s ease-out 0.6s both;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(-30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
    </style>
</head>
<body>
    <!-- Video Background -->
    <video class="video-background" autoplay muted loop playsinline>
        <source src="uploads/kju.mp4" type="video/mp4">
        <source src="uploads/kju.webm" type="video/webm">
        Your browser does not support the video tag.
    </video>

    <div class="content">
        <div class="glass-card">
            <img src="uploads/kjulogo.png" alt="KJU Logo" class="logo">
            <h2>Welcome Back!</h2>
            <p class="subtitle">Please select your login type to continue</p>
            <div class="buttons-container">
                <a class="button admin" href="admin/admin_login.php">
                    <span class="button-icon">👨‍💼</span>
                    Admin Login
                </a>
                <a class="button student" href="student/student_login.php">
                    <span class="button-icon">🎓</span>
                    Student Login
                </a>
                <a class="button company" href="company/company_login.php">
                    <span class="button-icon">🏢</span>
                    Company Login
                </a>
            </div>
        </div>
    </div>
</body>
</html>