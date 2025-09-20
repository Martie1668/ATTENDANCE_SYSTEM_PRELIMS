
<?php
session_start();

// Check if user is logged in and is student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: ../auth/login.php');
    exit();
}

require_once '../config/database.php';
require_once '../classes/Student.php';

$database = new Database();
$db = $database->getConnection();
$student = new Student($db);

$student->loadByUserId($_SESSION['user_id']);

// Get filter parameters
$dateFrom = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$dateTo = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$status = isset($_GET['status']) ? $_GET['status'] : '';

// Get attendance history
$attendanceHistory = $student->getAttendanceHistory(100); // Get last 100 records

// Filter data if filters are applied
if ($dateFrom || $dateTo || $status) {
    $attendanceHistory = array_filter($attendanceHistory, function($record) use ($dateFrom, $dateTo, $status) {
        $recordDate = $record['attendance_date'];
        $recordStatus = $record['status'];
        
        $dateMatch = true;
        if ($dateFrom && $recordDate < $dateFrom) $dateMatch = false;
        if ($dateTo && $recordDate > $dateTo) $dateMatch = false;
        
        $statusMatch = !$status || $recordStatus === $status;
        
        return $dateMatch && $statusMatch;
    });
}

// Get statistics
$stats = $student->getAttendanceStats();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance History - Attendance System</title>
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
                    <a href="attendance.php">File Attendance</a>
                </li>
                <li class="nav-item">
                    <a href="history.php" class="active">Attendance History</a>
                </li>
            </ul>
        </nav>

        <div class="card">
            <h2>Attendance History</h2>
            
            <!-- Statistics Overview -->
            <div class="card">
                <h3>Your Attendance Overview</h3>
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
                
                <?php if ($stats['total_days'] > 0): ?>
                    <div style="margin-top: 20px; text-align: center;">
                        <h4>Attendance Rate</h4>
                        <div style="background: #f3f4f6; border-radius: 10px; padding: 20px; margin-top: 10px;">
                            <?php 
                            $attendanceRate = round((($stats['present_days'] + $stats['late_days']) / $stats['total_days']) * 100, 1);
                            ?>
                            <div style="font-size: 2rem; font-weight: bold; color: #667eea;">
                                <?php echo $attendanceRate; ?>%
                            </div>
                            <div style="color: #6b7280; margin-top: 5px;">
                                (Present + Late) / Total Days
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Filter Form -->
            <div class="card">
                <h3>Filter Records</h3>
                <form method="GET" action="">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 20px;">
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
                        
                        <div class="form-group">
                            <label class="form-label" for="status">Status</label>
                            <select class="form-control form-select" id="status" name="status">
                                <option value="">All Status</option>
                                <option value="present" <?php echo ($status === 'present') ? 'selected' : ''; ?>>Present</option>
                                <option value="late" <?php echo ($status === 'late') ? 'selected' : ''; ?>>Late</option>
                                <option value="absent" <?php echo ($status === 'absent') ? 'selected' : ''; ?>>Absent</option>
                            </select>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Apply Filters</button>
                    <a href="history.php" class="btn btn-secondary">Clear Filters</a>
                </form>
            </div>

            <!-- Attendance Records -->
            <div class="card">
                <h3>Attendance Records</h3>
                <?php if (empty($attendanceHistory)): ?>
                    <div class="alert alert-info">
                        No attendance records found.
                    </div>
                <?php else: ?>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Day</th>
                                    <th>Time In</th>
                                    <th>Time Out</th>
                                    <th>Status</th>
                                    <th>Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($attendanceHistory as $record): ?>
                                    <tr>
                                        <td><?php echo date('M d, Y', strtotime($record['attendance_date'])); ?></td>
                                        <td><?php echo date('l', strtotime($record['attendance_date'])); ?></td>
                                        <td><?php echo date('h:i A', strtotime($record['time_in'])); ?></td>
                                        <td>
                                            <?php 
                                            if ($record['time_out']) {
                                                echo date('h:i A', strtotime($record['time_out']));
                                            } else {
                                                echo '-';
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <span class="badge badge-<?php echo $record['status']; ?>">
                                                <?php echo ucfirst($record['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($record['notes'] ?: '-'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Export Options -->
            <div class="card">
                <h3>Export Options</h3>
                <p>Download your attendance history for record keeping.</p>
                <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                    <button class="btn btn-success" onclick="exportToCSV()">Export to CSV</button>
                    <button class="btn btn-warning" onclick="window.print()">Print Records</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function exportToCSV() {
            // Get table data
            const table = document.querySelector('.table');
            const rows = table.querySelectorAll('tr');
            
            let csv = [];
            for (let i = 0; i < rows.length; i++) {
                const row = [];
                const cols = rows[i].querySelectorAll('td, th');
                for (let j = 0; j < cols.length; j++) {
                    row.push('"' + cols[j].innerText.replace(/"/g, '""') + '"');
                }
                csv.push(row.join(','));
            }
            
            // Download CSV
            const csvContent = csv.join('\n');
            const blob = new Blob([csvContent], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'attendance_history_<?php echo date('Y-m-d'); ?>.csv';
            a.click();
            window.URL.revokeObjectURL(url);
        }
    </script>
</body>
</html>
