
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: ../auth/login.php');
    exit();
}

require_once '../config/database.php';
require_once '../classes/Student.php';
require_once '../classes/ExcuseLetter.php';

$database = new Database();
$db = $database->getConnection();

$student = new Student($db);
$student->loadByUserId($_SESSION['user_id']);
$excuse = new ExcuseLetter($db);

$message = '';
$messageType = '';

// Ensure uploads directory
$uploadDir = __DIR__ . '/../uploads/excuses';
if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0777, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $attendanceDate = $_POST['attendance_date'];
    $reason = trim($_POST['reason']);
    $attachmentPath = null;

    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
        $originalName = basename($_FILES['attachment']['name']);
        $ext = pathinfo($originalName, PATHINFO_EXTENSION);
        $safeName = 'excuse_' . $student->getStudentId() . '_' . date('Ymd_His') . ($ext ? ('.' . $ext) : '');
        $targetPath = $uploadDir . '/' . $safeName;
        if (move_uploaded_file($_FILES['attachment']['tmp_name'], $targetPath)) {
            $attachmentPath = 'uploads/excuses/' . $safeName;
        }
    }

    if (empty($attendanceDate) || empty($reason)) {
        $message = 'Date and reason are required.';
        $messageType = 'error';
    } else {
        if ($excuse->submit($student->getStudentId(), $attendanceDate, $reason, $attachmentPath)) {
            $message = 'Excuse submitted successfully and is pending review.';
            $messageType = 'success';
        } else {
            $message = 'Failed to submit excuse.';
            $messageType = 'error';
        }
    }
}

$myExcuses = $excuse->listForStudent($student->getStudentId());
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Excuse - Attendance System</title>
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
                    <a href="history.php">Attendance History</a>
                </li>
                <li class="nav-item">
                    <a href="excuse.php" class="active">Submit Excuse</a>
                </li>
            </ul>
        </nav>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?>"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <div class="card">
            <h2>Submit Excuse Letter</h2>
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="form-group">
                    <label class="form-label" for="attendance_date">Date of Absence/Late</label>
                    <input type="date" class="form-control" id="attendance_date" name="attendance_date" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="reason">Reason</label>
                    <textarea class="form-control" id="reason" name="reason" rows="4" required></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label" for="attachment">Attachment (optional, PDF/JPG/PNG)</label>
                    <input type="file" class="form-control" id="attachment" name="attachment" accept=".pdf,.jpg,.jpeg,.png">
                </div>

                <button type="submit" class="btn btn-primary">Submit Excuse</button>
            </form>
        </div>

        <div class="card">
            <h3>My Excuse Submissions</h3>
            <?php if (empty($myExcuses)): ?>
                <p>No excuse submissions yet.</p>
            <?php else: ?>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Reason</th>
                                <th>Attachment</th>
                                <th>Status</th>
                                <th>Reviewed At</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($myExcuses as $row): ?>
                                <tr>
                                    <td><?php echo date('M d, Y', strtotime($row['attendance_date'])); ?></td>
                                    <td><?php echo nl2br(htmlspecialchars($row['reason'])); ?></td>
                                    <td>
                                        <?php if (!empty($row['attachment_path'])): ?>
                                            <a class="btn btn-secondary btn-sm" href="../<?php echo htmlspecialchars($row['attachment_path']); ?>" target="_blank">View Attachment</a>
                                        <?php else: ?>
                                            —
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?php echo $row['status']; ?>"><?php echo ucfirst($row['status']); ?></span>
                                    </td>
                                    <td>
                                        <?php echo $row['reviewed_at'] ? date('M d, Y h:i A', strtotime($row['reviewed_at'])) : '—'; ?>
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


