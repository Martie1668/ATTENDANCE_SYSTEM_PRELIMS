<?php
session_start();
require_once '../config/timezone.php';
require_once '../config/database.php';
require_once '../classes/User.php';
require_once '../classes/Student.php';
require_once '../classes/Admin.php';
require_once '../classes/Course.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $confirmPassword = trim($_POST['confirm_password']);
    $firstName = trim($_POST['first_name']);
    $lastName = trim($_POST['last_name']);
    $role = $_POST['role'];
    $courseId = isset($_POST['course_id']) ? $_POST['course_id'] : null;
    $yearLevel = isset($_POST['year_level']) ? $_POST['year_level'] : null;
    $studentNumber = isset($_POST['student_number']) ? trim($_POST['student_number']) : null;

    if (empty($username) || empty($email) || empty($password) || empty($firstName) || empty($lastName)) {
        $error = 'Please fill in all required fields.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($role === 'student' && (empty($courseId) || empty($yearLevel) || empty($studentNumber))) {
        $error = 'Please fill in all student-specific fields.';
    } else {
        $database = new Database();
        $db = $database->getConnection();

        if ($role === 'student') {
            $user = new Student($db);
        } else {
            $user = new Admin($db);
        }

        if ($user->usernameExists($username)) {
            $error = 'Username already exists.';
        } elseif ($user->emailExists($email)) {
            $error = 'Email already exists.';
        } else {
            $user->setUsername($username);
            $user->setEmail($email);
            $user->setPassword($password);
            $user->setFirstName($firstName);
            $user->setLastName($lastName);

            if ($role === 'student') {
                $user->setCourseId($courseId);
                $user->setYearLevel($yearLevel);
                $user->setStudentNumber($studentNumber);
            }

            if ($user->register()) {
                $success = 'Registration successful! You can now login.';
                $_POST = array();
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}

$database = new Database();
$db = $database->getConnection();
$course = new Course($db);
$courses = $course->getCoursesForSelection();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Attendance System</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1 class="auth-title">Register</h1>
                <p class="auth-subtitle">Create your account</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label" for="role">Select Role</label>
                    <div class="role-selector">
                        <label class="role-option">
                            <input type="radio" name="role" value="student" required>
                            <div>Student</div>
                        </label>
                        <label class="role-option">
                            <input type="radio" name="role" value="admin" required>
                            <div>Admin</div>
                        </label>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="username">Username</label>
                    <input type="text" class="form-control" id="username" name="username" 
                           value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="email">Email</label>
                    <input type="email" class="form-control" id="email" name="email" 
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="first_name">First Name</label>
                    <input type="text" class="form-control" id="first_name" name="first_name" 
                           value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="last_name">Last Name</label>
                    <input type="text" class="form-control" id="last_name" name="last_name" 
                           value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" class="form-control" id="password" name="password" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="confirm_password">Confirm Password</label>
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                </div>  

                <div id="student-fields" style="display: none;">
                    <div class="form-group">
                        <label class="form-label" for="course_id">Course/Program</label>
                        <select class="form-control form-select" id="course_id" name="course_id">
                            <option value="">Select Course</option>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?php echo $course['id']; ?>" 
                                        <?php echo (isset($_POST['course_id']) && $_POST['course_id'] == $course['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="year_level">Year Level</label>
                        <select class="form-control form-select" id="year_level" name="year_level">
                            <option value="">Select Year Level</option>
                            <option value="1" <?php echo (isset($_POST['year_level']) && $_POST['year_level'] == '1') ? 'selected' : ''; ?>>1st Year</option>
                            <option value="2" <?php echo (isset($_POST['year_level']) && $_POST['year_level'] == '2') ? 'selected' : ''; ?>>2nd Year</option>
                            <option value="3" <?php echo (isset($_POST['year_level']) && $_POST['year_level'] == '3') ? 'selected' : ''; ?>>3rd Year</option>
                            <option value="4" <?php echo (isset($_POST['year_level']) && $_POST['year_level'] == '4') ? 'selected' : ''; ?>>4th Year</option>
                            <option value="5" <?php echo (isset($_POST['year_level']) && $_POST['year_level'] == '5') ? 'selected' : ''; ?>>5th Year</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="student_number">Student Number</label>
                        <input type="text" class="form-control" id="student_number" name="student_number" 
                               value="<?php echo isset($_POST['student_number']) ? htmlspecialchars($_POST['student_number']) : ''; ?>">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100">Register</button>
            </form>

            <div class="text-center mt-3">
                <p>Already have an account? <a href="login.php" style="color: #667eea; text-decoration: none;">Login here</a></p>
            </div>
        </div>
    </div>

    <script>
        document.querySelectorAll('input[name="role"]').forEach(radio => {
            radio.addEventListener('change', function() {
                const studentFields = document.getElementById('student-fields');
                const courseSelect = document.getElementById('course_id');
                const yearSelect = document.getElementById('year_level');
                const studentNumber = document.getElementById('student_number');
                
                if (this.value === 'student') {
                    studentFields.style.display = 'block';
                    courseSelect.required = true;
                    yearSelect.required = true;
                    studentNumber.required = true;
                } else {
                    studentFields.style.display = 'none';
                    courseSelect.required = false;
                    yearSelect.required = false;
                    studentNumber.required = false;
                }
                
                // Update visual selection
                document.querySelectorAll('.role-option').forEach(option => {
                    option.classList.remove('selected');
                });
                this.closest('.role-option').classList.add('selected');
            });
        });

        const selectedRole = document.querySelector('input[name="role"]:checked');
        if (selectedRole) {
            selectedRole.dispatchEvent(new Event('change'));
        }
    </script>
</body>
</html>