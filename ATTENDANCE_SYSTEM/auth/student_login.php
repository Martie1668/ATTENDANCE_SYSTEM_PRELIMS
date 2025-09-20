<?php
session_start();
require_once '../config/timezone.php';
require_once '../config/database.php';
require_once '../classes/Student.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (empty($username) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        $database = new Database();
        $db = $database->getConnection();
        $student = new Student($db);

        if ($student->authenticate($username, $password)) {
            $_SESSION['user_id'] = $student->getId();
            $_SESSION['username'] = $student->getUsername();
            $_SESSION['role'] = $student->getRole();
            $_SESSION['full_name'] = $student->getFullName();

            // Load additional student data
            $student->loadByUserId($student->getId());
            $_SESSION['student_id'] = $student->getStudentId();
            $_SESSION['course_id'] = $student->getCourseId();
            $_SESSION['year_level'] = $student->getYearLevel();
            $_SESSION['student_number'] = $student->getStudentNumber();

            header('Location: ../dashboard.php');
            exit();
        } else {
            $error = 'Invalid username or password.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Login - Attendance System</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <div style="font-size: 4rem; margin-bottom: 20px;">👨‍🎓</div>
                <h1 class="auth-title">Student Login</h1>
                <p class="auth-subtitle">Sign in to your student account</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label" for="username">Username</label>
                    <input type="text" class="form-control" id="username" name="username" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" class="form-control" id="password" name="password" required>
                </div>

                <button type="submit" class="btn btn-primary w-100">Login as Student</button>
            </form>

            <div class="text-center mt-3">
                <p>Don't have an account? <a href="register.php" style="color: #667eea; text-decoration: none;">Register here</a></p>
                <p><a href="../index.php" style="color: #6b7280; text-decoration: none;">← Back to Home</a></p>
            </div>
        </div>
    </div>
</body>
</html>