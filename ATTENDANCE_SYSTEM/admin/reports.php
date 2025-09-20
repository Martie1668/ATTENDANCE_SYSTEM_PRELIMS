<?php
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit();
}

require_once '../config/database.php';
require_once '../classes/Admin.php';
require_once '../classes/Course.php';

$database = new Database();
$db = $database->getConnection();
$admin = new Admin($db);
$course = new Course($db);

// Get filter parameters
$courseId = isset($_GET['course_id']) ? $_GET['course_id'] : '';
$yearLevel = isset($_GET['year_level']) ? $_GET['year_level'] : '';
$dateFrom = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$dateTo = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Get courses for filter
$courses = $course->getCoursesForSelection();

// Get attendance data based on filters
$attendanceData = [];
$stats = [];

if ($_SERVER['REQUEST_METHOD'] == 'GET' && ($courseId || $yearLevel || $dateFrom || $dateTo)) {
    $attendanceData = $admin->getAttendanceByCourseAndYear(
        $courseId ?: null, 
        $yearLevel ?: null, 
        $dateFrom ?: null, 
        $dateTo ?: null
    );
    
    $stats = $admin->getAttendanceStatsByCourseAndYear($courseId ?: null, $yearLevel ?: null);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Reports - Attendance System</title>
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
                    <a href="courses.php">Manage Courses</a>
                </li>
                <li class="nav-item">
                    <a href="students.php">View Students</a>
                </li>
                <li class="nav-item">
                    <a href="reports.php" class="active">Attendance Reports</a>
                </li>
            </ul>
        </nav>

        <div class="card">
            <h2>Attendance Reports</h2>
            
            <!-- Filter Form -->
            <div class="card">
                <h3>Filter Attendance Data</h3>
                <form method="GET" action="">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 20px;">
                        <div class="form-group">
                            <label class="form-label" for="course_id">Course/Program</label>
                            <select class="form-control form-select" id="course_id" name="course_id">
                                <option value="">All Courses</option>
                                <?php foreach ($courses as $course): ?>
                                    <option value="<?php echo $course['id']; ?>" 
                                            <?php echo ($courseId == $course['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="year_level">Year Level</label>
                            <select class="form-control form-select" id="year_level" name="year_level">
                                <option value="">All Years</option>
                                <option value="1" <?php echo ($yearLevel == '1') ? 'selected' : ''; ?>>1st Year</option>
                                <option value="2" <?php echo ($yearLevel == '2') ? 'selected' : ''; ?>>2nd Year</option>
                                <option value="3" <?php echo ($yearLevel == '3') ? 'selected' : ''; ?>>3rd Year</option>
                                <option value="4" <?php echo ($yearLevel == '4') ? 'selected' : ''; ?>>4th Year</option>
                                <option value="5" <?php echo ($yearLevel == '5') ? 'selected' : ''; ?>>5th Year</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="date_from">From Date</label>
                            <input type="date" class="form-control" id="date_from" name="date_from" 
                                   value="<?php echo htmlspecialchars($dateFrom); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="date_to">To Date</label>
                            <input type="date" class="form-control" id="date_to" name="date_to" 
                                   value="<?php echo htmlspecialchars($dateTo); ?>">
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Generate Report</button>
                    <a href="reports.php" class="btn btn-secondary">Clear Filters</a>
                </form>
            </div>

            <?php if (!empty($stats)): ?>
                <!-- Statistics -->
                <div class="card">
                    <h3>Attendance Statistics</h3>
                    <div class="dashboard-grid">
                        <?php foreach ($stats as $stat): ?>
                            <div class="stat-card">
                                <div class="stat-number"><?php echo $stat['year_level']; ?></div>
                                <div class="stat-label">Year Level</div>
                                <div style="margin-top: 15px;">
                                    <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                                        <span>Total Students:</span>
                                        <span><?php echo $stat['total_students']; ?></span>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                                        <span>Present:</span>
                                        <span class="badge badge-present"><?php echo $stat['present_count']; ?></span>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                                        <span>Late:</span>
                                        <span class="badge badge-late"><?php echo $stat['late_count']; ?></span>
                                    </div>
                                    <div style="display: flex; justify-content: space-between;">
                                        <span>Absent:</span>
                                        <span class="badge badge-absent"><?php echo $stat['absent_count']; ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($attendanceData)): ?>
                <!-- Attendance Data -->
                <div class="card">
                    <h3>Attendance Records</h3>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Student Number</th>
                                    <th>Course</th>
                                    <th>Year Level</th>
                                    <th>Date</th>
                                    <th>Time In</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($attendanceData as $record): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($record['first_name'] . ' ' . $record['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($record['student_number']); ?></td>
                                        <td><?php echo htmlspecialchars($record['course_code'] . ' - ' . $record['course_name']); ?></td>
                                        <td><?php echo $record['year_level']; ?> Year</td>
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
                </div>
            <?php elseif ($_SERVER['REQUEST_METHOD'] == 'GET' && ($courseId || $yearLevel || $dateFrom || $dateTo)): ?>
                <div class="alert alert-info">
                    No attendance records found for the selected filters.
                </div>
            <?php else: ?>
                <div class="alert alert-info">
                    Please select filters to generate attendance reports.
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>