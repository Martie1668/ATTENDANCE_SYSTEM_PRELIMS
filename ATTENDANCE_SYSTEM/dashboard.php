<?php
session_start();

require_once 'config/timezone.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: auth/login.php');
    exit();
}

require_once 'config/database.php';
require_once 'classes/Student.php';
require_once 'classes/Admin.php';
require_once 'classes/Attendance.php';

$database = new Database();
$db = $database->getConnection();

$user = null;
$isStudent = ($_SESSION['role'] === 'student');

if ($isStudent) {
    $user = new Student($db);
    $user->loadByUserId($_SESSION['user_id']);
} else {
    $user = new Admin($db);
    $user->authenticate($_SESSION['username'], ''); // Load admin data
}

$stats = [];
if ($isStudent) {
    $stats = $user->getAttendanceStats();
} else {
    $attendance = new Attendance($db);
    $allAttendance = $attendance->getAllAttendanceWithFilters();
    $stats = [
        'total_attendance' => count($allAttendance),
        'present_count' => count(array_filter($allAttendance, function($a) { return $a['status'] === 'present'; })),
        'late_count' => count(array_filter($allAttendance, function($a) { return $a['status'] === 'late'; })),
        'absent_count' => count(array_filter($allAttendance, function($a) { return $a['status'] === 'absent'; }))
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Attendance System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="header">
        <div class="header-content">
            <a href="index.php" class="logo">Attendance System</a>
            <div class="user-info">
                <span class="user-name">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
                <a href="auth/logout.php" class="btn btn-secondary btn-sm">Logout</a>
            </div>
        </div>
    </div>

    <div class="container">
        <nav class="nav">
            <ul class="nav-list">
                <li class="nav-item">
                    <a href="dashboard.php" class="active">Dashboard</a>
                </li>
                <?php if ($isStudent): ?>
                    <li class="nav-item">
                        <a href="student/attendance.php">File Attendance</a>
                    </li>
                    <li class="nav-item">
                        <a href="student/history.php">Attendance History</a>
                    </li>
                    <li class="nav-item">
                        <a href="student/excuse.php">Submit Excuse</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a href="admin/courses.php">Manage Courses</a>
                    </li>
                    <li class="nav-item">
                        <a href="admin/students.php">View Students</a>
                    </li>
                    <li class="nav-item">
                        <a href="admin/reports.php">Attendance Reports</a>
                    </li>
                    <li class="nav-item">
                        <a href="admin/excuses.php">Excuse Letters</a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>

        <div class="card">
            <h2 style="margin-bottom: 30px;">
                <?php echo $isStudent ? 'Student Dashboard' : 'Admin Dashboard'; ?>
            </h2>

            <?php if ($isStudent): ?>
                <div class="dashboard-grid">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['total_days'] ?? 0; ?></div>
                        <div class="stat-label">Total Days</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['present_days'] ?? 0; ?></div>
                        <div class="stat-label">Present Days</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['late_days'] ?? 0; ?></div>
                        <div class="stat-label">Late Days</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['absent_days'] ?? 0; ?></div>
                        <div class="stat-label">Absent Days</div>
                    </div>
                </div>

                <div class="card">
                    <h3>Quick Actions</h3>
                    <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                        <a href="student/attendance.php" class="btn btn-primary">File Today's Attendance</a>
                        <a href="student/history.php" class="btn btn-secondary">View History</a>
                    </div>
                </div>

                <div class="card">
                    <h3>Recent Attendance</h3>
                    <?php
                    $recentAttendance = $user->getAttendanceHistory(5);
                    if (empty($recentAttendance)):
                    ?>
                        <p>No attendance records found.</p>
                    <?php else: ?>
                        <div class="table-container">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Time In</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentAttendance as $record): ?>
                                        <tr>
                                            <td><?php echo date('M d, Y', strtotime($record['attendance_date'])); ?></td>
                                            <td><?php echo date('h:i A', strtotime($record['time_in'])); ?></td>
                                            <td>
                                                <span class="badge badge-<?php echo $record['status']; ?>">
                                                    <?php echo ucfirst($record['status']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

            <?php else: ?>
                <div class="dashboard-grid">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['total_attendance'] ?? 0; ?></div>
                        <div class="stat-label">Total Records</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['present_count'] ?? 0; ?></div>
                        <div class="stat-label">Present</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['late_count'] ?? 0; ?></div>
                        <div class="stat-label">Late</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['absent_count'] ?? 0; ?></div>
                        <div class="stat-label">Absent</div>
                    </div>
                </div>

                <div class="card">
                    <h3>Quick Actions</h3>
                    <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                        <a href="admin/courses.php" class="btn btn-primary">Manage Courses</a>
                        <a href="admin/students.php" class="btn btn-secondary">View Students</a>
                        <a href="admin/reports.php" class="btn btn-warning">Generate Reports</a>
                    </div>
                </div>

                <div class="card">
                    <h3>System Overview</h3>
                    <p>Welcome to the admin dashboard. Use the navigation menu above to:</p>
                    <ul style="margin-left: 20px; margin-top: 10px;">
                        <li>Add and manage courses/programs</li>
                        <li>View all registered students</li>
                        <li>Generate attendance reports by course and year level</li>
                        <li>Monitor overall attendance statistics</li>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>