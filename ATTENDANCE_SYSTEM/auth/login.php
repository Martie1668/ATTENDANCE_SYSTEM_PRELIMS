<?php
session_start();
require_once '../config/timezone.php';
require_once '../config/database.php';
require_once '../classes/User.php';
require_once '../classes/Student.php';
require_once '../classes/Admin.php';

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Attendance System</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1 class="auth-title">Login</h1>
                <p class="auth-subtitle">Sign in to your account</p>
            </div>


            <div class="role-selector" style="margin-bottom: 30px;">
                <a href="student_login.php" class="role-option" style="text-decoration: none; color: inherit;">
                    <div style="font-size: 3rem; margin-bottom: 10px;">👨‍🎓</div>
                    <div style="font-weight: 600; margin-bottom: 5px;">Student Login</div>
                    <div style="font-size: 20px; color: #6b7280;">File attendance and view history</div>
                </a>
                <a href="admin_login.php" class="role-option" style="text-decoration: none; color: inherit;">
                    <div style="font-size: 3rem; margin-bottom: 10px;">👨‍💼</div>
                    <div style="font-weight: 600; margin-bottom: 5px;">Admin Login</div>
                    <div style="font-size: 20px; color: #6b7280;">Manage courses and view reports</div>
                </a>
            </div>

            <div class="text-center mt-3">
                <p>Don't have an account? <a href="register.php" style="color: #667eea; text-decoration: none;">Register here</a></p>
            </div>
        </div>
    </div>

</body>
</html>