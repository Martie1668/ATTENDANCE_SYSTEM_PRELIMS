
<?php
session_start();

// Check if user is logged in and is student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: ../auth/login.php');
    exit();
}

require_once '../config/database.php';
require_once '../classes/Student.php';
require_once '../classes/Attendance.php';

$database = new Database();
$db = $database->getConnection();
$student = new Student($db);
$attendance = new Attendance($db);

$student->loadByUserId($_SESSION['user_id']);

$message = '';
$messageType = '';
$hasAttendedToday = false;

// Check if student already attended today
$today = date('Y-m-d');
$hasAttendedToday = $attendance->hasAttendedToday($student->getStudentId(), $today);

// Handle attendance filing
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['file_attendance'])) {
    if ($hasAttendedToday) {
        $message = 'You have already filed your attendance for today.';
        $messageType = 'warning';
    } else {
        if ($student->fileAttendance()) {
            $message = 'Attendance filed successfully!';
            $messageType = 'success';
            $hasAttendedToday = true;
        } else {
            $message = 'Failed to file attendance. Please try again.';
            $messageType = 'error';
        }
    }
}

// Get today's attendance record if exists
$todayAttendance = null;
if ($hasAttendedToday) {
    $attendanceHistory = $student->getAttendanceHistory(1);
    if (!empty($attendanceHistory) && $attendanceHistory[0]['attendance_date'] == $today) {
        $todayAttendance = $attendanceHistory[0];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>File Attendance - Attendance System</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="header">
        <div class="header-content">
            <a href="../index.php" class="logo">Attendance System</a>
            <div class="user-info">
                <span class="user-name">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
                <a href="../auth/logout.php" class="btn btn-secondary btn-sm">Logout</a>
            </div>
        </div>
    </div>

    <div class="container">
        <nav class="nav">
            <ul class="nav-list">
                <li class="nav-item">
                    <a href="../dashboard.php">Dashboard</a>
                </li>
                <li class="nav-item">
                    <a href="attendance.php" class="active">File Attendance</a>
                </li>
                <li class="nav-item">
                    <a href="history.php">Attendance History</a>
                </li>
            </ul>
        </nav>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?>"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <div class="card">
            <h2>File Attendance</h2>
            
            <!-- Student Information -->
            <div class="card">
                <h3>Student Information</h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                    <div>
                        <strong>Name:</strong> <?php echo htmlspecialchars($student->getFullName()); ?>
                    </div>
                    <div>
                        <strong>Student Number:</strong> <?php echo htmlspecialchars($student->getStudentNumber()); ?>
                    </div>
                    <div>
                        <strong>Course:</strong> 
                        <?php
                        require_once '../classes/Course.php';
                        $course = new Course($db);
                        $course->loadById($student->getCourseId());
                        echo htmlspecialchars($course->getCourseCode() . ' - ' . $course->getCourseName());
                        ?>
                    </div>
                    <div>
                        <strong>Year Level:</strong> <?php echo $student->getYearLevel(); ?> Year
                    </div>
                </div>
            </div>

            <!-- Today's Attendance Status -->
            <div class="card">
                <h3>Today's Attendance Status</h3>
                <div style="text-align: center; padding: 30px;">
                    <div style="margin-bottom: 20px; color: #6b7280;">
                        <strong>Current Time (Philippines):</strong> 
                        <?php 
                        date_default_timezone_set('Asia/Manila');
                        echo date('M d, Y h:i A'); 
                        ?>
                    </div>
                    <?php if ($hasAttendedToday && $todayAttendance): ?>
                        <div style="font-size: 4rem; margin-bottom: 20px;">✅</div>
                        <h4 style="color: #22c55e; margin-bottom: 20px;">Attendance Already Filed</h4>
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-top: 20px;">
                            <div>
                                <strong>Date:</strong><br>
                                <?php echo date('M d, Y', strtotime($todayAttendance['attendance_date'])); ?>
                            </div>
                            <div>
                                <strong>Time In:</strong><br>
                                <?php echo date('h:i A', strtotime($todayAttendance['time_in'])); ?>
                            </div>
                            <div>
                                <strong>Status:</strong><br>
                                <span class="badge badge-<?php echo $todayAttendance['status']; ?>">
                                    <?php echo ucfirst($todayAttendance['status']); ?>
                                </span>
                            </div>
                        </div>
                    <?php else: ?>
                        <div style="font-size: 4rem; margin-bottom: 20px;">📝</div>
                        <h4 style="color: #667eea; margin-bottom: 20px;">Ready to File Attendance</h4>
                        <p style="color: #6b7280; margin-bottom: 30px;">
                            Click the button below to file your attendance for today.
                        </p>
                        
                        <form method="POST" action="" style="display: inline-block;">
                            <button type="submit" name="file_attendance" class="btn btn-primary btn-lg">
                                File Today's Attendance
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Attendance Guidelines -->
            <div class="card">
                <h3>Attendance Guidelines</h3>
                <ul style="margin-left: 20px;">
                    <li>You can only file attendance once per day</li>
                    <li>Attendance filed before 8:00 AM (Philippines time) is marked as "Present"</li>
                    <li>Attendance filed after 8:00 AM (Philippines time) is marked as "Late"</li>
                    <li>All times are displayed in Philippines Standard Time (PST/UTC+8)</li>
                    <li>Your attendance history is tracked and can be viewed anytime</li>
                    <li>Contact your administrator if you have any issues</li>
                </ul>
            </div>

            <!-- Quick Stats -->
            <div class="card">
                <h3>Your Attendance Summary</h3>
                <?php
                $stats = $student->getAttendanceStats();
                ?>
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
            </div>
        </div>
    </div>
</body>
</html>
