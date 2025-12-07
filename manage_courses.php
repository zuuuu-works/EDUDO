<?php
session_start();
require_once 'config.php';

// Only admin
if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin'){
    header("Location: login.php");
    exit();
}

$admin_name = $_SESSION['fullname'];
$current_page = basename($_SERVER['PHP_SELF']);

// Fetch courses
$courses = [];
$stmt = $mysqli->prepare("SELECT id, course_name, teacher_name, teacher_id FROM courses ORDER BY id DESC");
$stmt->execute();
$result = $stmt->get_result();
while($row = $result->fetch_assoc()){ $courses[] = $row; }
$stmt->close();

// Fetch all teachers for assigning to course
$teachers = [];
$stmt = $mysqli->prepare("SELECT id, name FROM users WHERE role='teacher'");
$stmt->execute();
$result = $stmt->get_result();
while($row = $result->fetch_assoc()){ $teachers[] = $row; }
$stmt->close();
?>

<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>EduDo — Manage Courses</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { font-family: "Poppins", sans-serif; background: #f8f9fa; }
.sidebar { background: #00a651; min-height: 100vh; color: white; padding-top: 30px; }
.sidebar a { color: white; display: block; padding: 12px 20px; text-decoration: none; margin-bottom: 5px; border-radius: 10px; transition: 0.2s; }
.sidebar a:hover, .sidebar a.active { background: #008f44; }
.main-content { padding: 30px; }
.table td, .table th { vertical-align: middle; }
</style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-md-3 col-lg-2 sidebar">
            <h3 class="text-center mb-4">Admin Panel</h3>
            <a href="dashboard_admin.php" class="<?= $current_page === 'dashboard_admin.php' ? 'active' : '' ?>">Dashboard</a>
            <a href="manage_users.php" class="<?= $current_page === 'manage_users.php' ? 'active' : '' ?>">Manage Users</a>
            <a href="manage_courses.php" class="<?= $current_page === 'manage_courses.php' ? 'active' : '' ?>">Manage Courses</a>
            <a href="enrolled_courses.php" class="<?= $current_page === 'enrolled_courses.php' ? 'active' : '' ?>">Enrolled Courses</a>
            <a href="logout.php">Logout</a>
        </div>

        <!-- Main Content -->
        <div class="col-md-9 col-lg-10 main-content">
            <h4 class="mb-4">All Courses</h4>

            <!-- Flash Messages -->
            <?php
            if(isset($_SESSION['flash_message'])){
                $type = $_SESSION['flash_message']['type']; // success, danger, warning
                $msg  = $_SESSION['flash_message']['msg'];
                echo "<div class='alert alert-{$type} alert-dismissible fade show' role='alert'>
                        {$msg}
                        <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                      </div>";
                unset($_SESSION['flash_message']);
            }
            ?>

            <!-- Courses Table -->
            <div class="table-responsive mb-4">
                <table class="table table-striped table-bordered">
                    <thead class="table-success">
                        <tr>
                            <th>ID</th>
                            <th>Course Name</th>
                            <th>Teacher</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(!empty($courses)): ?>
                            <?php foreach($courses as $c): ?>
                                <tr>
                                    <td><?= $c['id'] ?></td>
                                    <td><?= htmlspecialchars($c['course_name']) ?></td>
                                    <td><?= htmlspecialchars($c['teacher_name']) ?></td>
                                    <td>
                                        <a href="edit_course.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-primary">Edit</a>
                                        <a href="delete_course.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="text-center">No courses found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Add New Course Form -->
            <h5 class="mb-3">Add New Course</h5>
            <form method="POST" action="add_course.php" class="row g-3" style="max-width:600px;">
                <div class="col-md-6">
                    <label for="course_name" class="form-label">Course Name</label>
                    <input type="text" name="course_name" id="course_name" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label for="teacher_id" class="form-label">Assign Teacher</label>
                    <select name="teacher_id" id="teacher_id" class="form-select" required>
                        <option value="">-- Choose Teacher --</option>
                        <?php foreach($teachers as $t): ?>
                            <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-success">Add Course</button>
                </div>
            </form>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
