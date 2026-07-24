<!DOCTYPE html>
<html>
<head>
    <title>Placement Portal</title>
    <style>
        /* Full page style */
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: url('images/background.jpg') no-repeat center center fixed;
            background-size: cover;
            position: relative;
            color: white;
        }

        /* Optional overlay to make text readable */
        body::before {
            content: "";
            position: absolute;
            top:0; left:0; right:0; bottom:0;
            background: rgba(0,0,0,0.5); /* semi-transparent black */
            z-index: 0;
        }

        /* Center content */
        .content {
            text-align: center;
            z-index: 1; /* Above overlay */
        }

        h1 {
            font-size: 48px;
            margin-bottom: 50px;
        }

        .button {
            padding: 15px 50px;
            background-color: #1e3c72;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-size: 20px;
            transition: 0.3s;
        }

        .button:hover {
            background-color: #16325c;
        }
    </style>
</head>
<body>
    <div class="content">
        <h1>Welcome to Placement Portal</h1>
        <a class="button" href="login_selection.php">Login</a>
    </div>
</body>
</html>
s