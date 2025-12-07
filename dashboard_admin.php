<?php
session_start();
require_once 'config.php';

// Only allow admin access
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Fetch admin name
$admin_name = $_SESSION['fullname'];

// Determine active page for sidebar highlighting
$current_page = basename($_SERVER['PHP_SELF']);

// Fetch all users
$users = [];
$stmt = $mysqli->prepare("SELECT id, name, email, role FROM users ORDER BY id DESC");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) { $users[] = $row; }
$stmt->close();

// Fetch all courses
$courses = [];
$stmt = $mysqli->prepare("SELECT id, course_name FROM courses ORDER BY course_name");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) { $courses[] = $row; }
$stmt->close();
?>

<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>EduDo — Admin Dashboard</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { font-family: "Poppins", sans-serif; background: #f8f9fa; }
.sidebar { background: #00a651; min-height: 100vh; color: white; padding-top: 30px; }
.sidebar a { color: white; display: block; padding: 12px 20px; text-decoration: none; margin-bottom: 5px; border-radius: 10px; transition: 0.2s; }
.sidebar a:hover, .sidebar a.active { background: #008f44; }
.main-content { padding: 30px; }
.navbar-custom { background: white; padding: 10px 20px; border-bottom: 1px solid #ddd; }
.navbar-custom h4 { color: #00a651; font-weight: 700; }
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
            <div class="navbar-custom d-flex justify-content-between align-items-center mb-4">
                <h4>Welcome, <?= htmlspecialchars($admin_name) ?></h4>
            </div>

            <?php if ($current_page === 'dashboard_admin.php'): ?>
                <h5>Admin Overview</h5>
                <p>Quick overview of system statistics:</p>
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <div class="p-3 bg-success text-white rounded">Total Users: <?= count($users) ?></div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="p-3 bg-info text-white rounded">Total Teachers: <?= count(array_filter($users, fn($u)=>$u['role']==='teacher')) ?></div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="p-3 bg-warning text-white rounded">Total Students: <?= count(array_filter($users, fn($u)=>$u['role']==='student')) ?></div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="p-3 bg-primary text-white rounded">Total Courses: <?= count($courses) ?></div>
                    </div>
                </div>
            <?php elseif ($current_page === 'manage_users.php'): ?>
                <h5 class="mb-3">All Registered Users</h5>
                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead class="table-success">
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!empty($users)): ?>
                            <?php foreach ($users as $u): ?>
                            <tr>
                                <td><?= $u['id'] ?></td>
                                <td><?= htmlspecialchars($u['name']) ?></td>
                                <td><?= htmlspecialchars($u['email']) ?></td>
                                <td><?= ucfirst($u['role']) ?></td>
                                <td>
                                    <a href="edit_user.php?id=<?= $u['id'] ?>" class="btn btn-sm btn-primary">Edit</a>
                                    <a href="delete_user.php?id=<?= $u['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">Delete</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="text-center">No users found.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php elseif ($current_page === 'manage_courses.php'): ?>
                <h5 class="mb-3">All Courses</h5>
                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead class="table-success">
                            <tr>
                                <th>ID</th>
                                <th>Course Name</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!empty($courses)): ?>
                            <?php foreach ($courses as $c): ?>
                            <tr>
                                <td><?= $c['id'] ?></td>
                                <td><?= htmlspecialchars($c['course_name']) ?></td>
                                <td>
                                    <a href="edit_course.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-primary">Edit</a>
                                    <a href="delete_course.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">Delete</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="3" class="text-center">No courses found.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
