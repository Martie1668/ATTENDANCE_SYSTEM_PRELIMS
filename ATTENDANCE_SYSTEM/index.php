
<?php
// Set timezone to Philippines
require_once 'config/timezone.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <div class="text-center" style="padding: 100px 0;">
            <div class="card" style="max-width: 600px; margin: 0 auto;">
                <div class="auth-header">
                    <h1 class="auth-title" style="font-size: 3rem; margin-bottom: 20px;">Attendance System</h1>
                    <p class="auth-subtitle" style="font-size: 1.2rem; margin-bottom: 40px;">
                        A comprehensive attendance management system for students and administrators
                    </p>
                </div>

                <div class="dashboard-grid" style="grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 40px;">
                    <div class="stat-card" style="cursor: pointer;" onclick="window.location.href='auth/student_login.php'">
                        <div class="stat-number" style="font-size: 3rem;">👨‍🎓</div>
                        <div class="stat-label">Student Portal</div>
                        <p style="margin-top: 15px; color: #6b7280;">
                            File attendance, view history, and track your attendance status
                        </p>
                    </div>
                    
                    <div class="stat-card" style="cursor: pointer;" onclick="window.location.href='auth/admin_login.php'">
                        <div class="stat-number" style="font-size: 3rem;">👨‍💼</div>
                        <div class="stat-label">Admin Portal</div>
                        <p style="margin-top: 15px; color: #6b7280;">
                            Manage courses, view attendance reports, and monitor student attendance
                        </p>
                    </div>
                </div>

                <div class="text-center">
                    <a href="auth/login.php" class="btn btn-primary btn-lg" style="margin-right: 15px;">Login</a>
                    <a href="auth/register.php" class="btn btn-secondary btn-lg">Register</a>
                </div>

                <div style="margin-top: 40px; padding-top: 30px; border-top: 1px solid #e5e7eb;">
                    <h3 style="margin-bottom: 20px; color: #374151;">Features</h3>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; text-align: left;">
                        <div>
                            <h4 style="color: #667eea; margin-bottom: 10px;">For Students</h4>
                            <ul style="list-style: none; padding: 0;">
                                <li style="margin-bottom: 8px;">📝 File daily attendance</li>
                                <li style="margin-bottom: 8px;">📊 View attendance history</li>
                                <li style="margin-bottom: 8px;">⏰ Track late arrivals</li>
                                <li style="margin-bottom: 8px;">📈 View attendance statistics</li>
                            </ul>
                        </div>
                        <div>
                            <h4 style="color: #667eea; margin-bottom: 10px;">For Administrators</h4>
                            <ul style="list-style: none; padding: 0;">
                                <li style="margin-bottom: 8px;">🏫 Manage courses/programs</li>
                                <li style="margin-bottom: 8px;">👥 View student lists</li>
                                <li style="margin-bottom: 8px;">📋 Generate attendance reports</li>
                                <li style="margin-bottom: 8px;">📊 Monitor by course and year level</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
