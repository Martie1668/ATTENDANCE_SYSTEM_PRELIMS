<?php
session_start();
require_once '../config/timezone.php';
require_once '../config/database.php';
require_once '../classes/Admin.php';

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
        $admin = new Admin($db);

        if ($admin->authenticate($username, $password)) {
            $_SESSION['user_id'] = $admin->getId();
            $_SESSION['username'] = $admin->getUsername();
            $_SESSION['role'] = $admin->getRole();
            $_SESSION['full_name'] = $admin->getFullName();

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
    <title>Admin Login - Attendance System</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <div style="font-size: 4rem; margin-bottom: 20px;">👨‍💼</div>
                <h1 class="auth-title">Admin Login</h1>
                <p class="auth-subtitle">Sign in to your admin account</p>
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

                <button type="submit" class="btn btn-primary w-100">Login as Admin</button>
            </form>

            <div class="text-center mt-3">
                <p>Don't have an account? <a href="register.php" style="color: #667eea; text-decoration: none;">Register here</a></p>
                <p><a href="../index.php" style="color: #6b7280; text-decoration: none;">← Back to Home</a></p>
            </div>
        </div>
    </div>
</body>
</html>