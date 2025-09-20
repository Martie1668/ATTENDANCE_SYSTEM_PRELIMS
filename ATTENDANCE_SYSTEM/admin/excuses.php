<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit();
}

require_once '../config/database.php';
require_once '../classes/Admin.php';
require_once '../classes/Course.php';
require_once '../classes/ExcuseLetter.php';

$database = new Database();
$db = $database->getConnection();
$admin = new Admin($db);
$course = new Course($db);
$excuse = new ExcuseLetter($db);

$message = '';
$messageType = '';

// Actions approve/reject
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    if ($id > 0 && in_array($action, ['approve', 'reject'])) {
        $ok = $action === 'approve' ? $excuse->approve($id, $_SESSION['user_id']) : $excuse->reject($id, $_SESSION['user_id']);
        if ($ok) {
            $message = 'Excuse ' . ($action === 'approve' ? 'approved' : 'rejected') . ' successfully.';
            $messageType = 'success';
        } else {
            $message = 'Operation failed.';
            $messageType = 'error';
        }
    }
}

// Filters
$courseId = isset($_GET['course_id']) ? $_GET['course_id'] : '';
$yearLevel = isset($_GET['year_level']) ? $_GET['year_level'] : '';
$courses = $course->getCoursesForSelection();

$pending = $excuse->listPending($courseId ?: null, $yearLevel ?: null);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Excuse Letters - Attendance System</title>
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
                    <a href="reports.php">Attendance Reports</a>
                </li>
                <li class="nav-item">
                    <a href="excuses.php" class="active">Excuse Letters</a>
                </li>
            </ul>
        </nav>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?>"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <div class="card">
            <h2>Pending Excuse Letters</h2>

            <div class="card">
                <h3>Filter</h3>
                <form method="GET" action="">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 20px;">
                        <div class="form-group">
                            <label class="form-label" for="course_id">Course/Program</label>
                            <select class="form-control form-select" id="course_id" name="course_id">
                                <option value="">All Courses</option>
                                <?php foreach ($courses as $c): ?>
                                    <option value="<?php echo $c['id']; ?>" <?php echo ($courseId == $c['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($c['course_code'] . ' - ' . $c['course_name']); ?>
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
                    </div>
                    <button type="submit" class="btn btn-primary">Apply Filters</button>
                    <a href="excuses.php" class="btn btn-secondary">Clear</a>
                </form>
            </div>

            <?php if (empty($pending)): ?>
                <p>No pending excuses found.</p>
            <?php else: ?>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Student #</th>
                                <th>Course</th>
                                <th>Year</th>
                                <th>Date</th>
                                <th>Reason</th>
                                <th>Attachment</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pending as $row): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['student_number']); ?></td>
                                    <td><?php echo htmlspecialchars($row['course_code'] . ' - ' . $row['course_name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['year_level']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($row['attendance_date'])); ?></td>
                                    <td style="max-width: 320px;">
                                        <div style="white-space: pre-wrap; overflow: hidden; text-overflow: ellipsis;"><?php echo htmlspecialchars($row['reason']); ?></div>
                                    </td>
                                    <td>
                                        <?php if (!empty($row['attachment_path'])): ?>
                                            <a class="btn btn-secondary btn-sm" href="../<?php echo htmlspecialchars($row['attachment_path']); ?>" target="_blank">View Attachment</a>
                                        <?php else: ?>
                                            —
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form method="POST" action="" style="display:inline-block;">
                                            <input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>">
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" class="btn btn-primary btn-sm" onclick="return confirm('Approve this excuse?');">Approve</button>
                                        </form>
                                        <form method="POST" action="" style="display:inline-block; margin-left:6px;">
                                            <input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>">
                                            <input type="hidden" name="action" value="reject">
                                            <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Reject this excuse?');">Reject</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

