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

$message = '';
$messageType = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];
    
    if ($action === 'add') {
        $courseCode = trim($_POST['course_code']);
        $courseName = trim($_POST['course_name']);
        $description = trim($_POST['description']);
        
        if (empty($courseCode) || empty($courseName)) {
            $message = 'Course code and name are required.';
            $messageType = 'error';
        } elseif ($course->courseCodeExists($courseCode)) {
            $message = 'Course code already exists.';
            $messageType = 'error';
        } else {
            if ($admin->addCourse($courseCode, $courseName, $description)) {
                $message = 'Course added successfully.';
                $messageType = 'success';
            } else {
                $message = 'Failed to add course.';
                $messageType = 'error';
            }
        }
    } elseif ($action === 'edit') {
        $courseId = $_POST['course_id'];
        $courseCode = trim($_POST['course_code']);
        $courseName = trim($_POST['course_name']);
        $description = trim($_POST['description']);
        
        if (empty($courseCode) || empty($courseName)) {
            $message = 'Course code and name are required.';
            $messageType = 'error';
        } elseif ($course->courseCodeExists($courseCode, $courseId)) {
            $message = 'Course code already exists.';
            $messageType = 'error';
        } else {
            if ($admin->updateCourse($courseId, $courseCode, $courseName, $description)) {
                $message = 'Course updated successfully.';
                $messageType = 'success';
            } else {
                $message = 'Failed to update course.';
                $messageType = 'error';
            }
        }
    } elseif ($action === 'delete') {
        $courseId = $_POST['course_id'];
        if ($admin->deleteCourse($courseId)) {
            $message = 'Course deleted successfully.';
            $messageType = 'success';
        } else {
            $message = 'Failed to delete course.';
            $messageType = 'error';
        }
    }
}

// Get all courses
$courses = $admin->getAllCourses();

// Get course for editing
$editCourse = null;
if (isset($_GET['edit'])) {
    $editCourse = $admin->getCourseById($_GET['edit']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Courses - Attendance System</title>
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
                    <a href="courses.php" class="active">Manage Courses</a>
                </li>
                <li class="nav-item">
                    <a href="students.php">View Students</a>
                </li>
                <li class="nav-item">
                    <a href="reports.php">Attendance Reports</a>
                </li>
            </ul>
        </nav>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?>"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <div class="card">
            <h2>Manage Courses/Programs</h2>
            
            <!-- Add/Edit Course Form -->
            <div class="card">
                <h3><?php echo $editCourse ? 'Edit Course' : 'Add New Course'; ?></h3>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="<?php echo $editCourse ? 'edit' : 'add'; ?>">
                    <?php if ($editCourse): ?>
                        <input type="hidden" name="course_id" value="<?php echo $editCourse['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label class="form-label" for="course_code">Course Code</label>
                        <input type="text" class="form-control" id="course_code" name="course_code" 
                               value="<?php echo $editCourse ? htmlspecialchars($editCourse['course_code']) : ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="course_name">Course Name</label>
                        <input type="text" class="form-control" id="course_name" name="course_name" 
                               value="<?php echo $editCourse ? htmlspecialchars($editCourse['course_name']) : ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="description">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"><?php echo $editCourse ? htmlspecialchars($editCourse['description']) : ''; ?></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <?php echo $editCourse ? 'Update Course' : 'Add Course'; ?>
                    </button>
                    
                    <?php if ($editCourse): ?>
                        <a href="courses.php" class="btn btn-secondary">Cancel</a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Courses List -->
            <div class="card">
                <h3>Existing Courses</h3>
                <?php if (empty($courses)): ?>
                    <p>No courses found.</p>
                <?php else: ?>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Course Code</th>
                                    <th>Course Name</th>
                                    <th>Description</th>
                                    <th>Created By</th>
                                    <th>Created At</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($courses as $course): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($course['course_code']); ?></td>
                                        <td><?php echo htmlspecialchars($course['course_name']); ?></td>
                                        <td><?php echo htmlspecialchars($course['description']); ?></td>
                                        <td><?php echo htmlspecialchars($course['first_name'] . ' ' . $course['last_name']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($course['created_at'])); ?></td>
                                        <td>
                                            <a href="?edit=<?php echo $course['id']; ?>" class="btn btn-warning btn-sm">Edit</a>
                                            <form method="POST" action="" style="display: inline-block;" 
                                                  onsubmit="return confirm('Are you sure you want to delete this course?');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="course_id" value="<?php echo $course['id']; ?>">
                                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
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
    </div>
</body>
</html>