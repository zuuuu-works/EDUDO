<?php
session_start();
require_once "config.php";

// Require login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$course_id = intval($_GET['course_id'] ?? 0);

// Fetch course info
$stmt = $mysqli->prepare("SELECT course_name FROM courses WHERE id = ?");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$course = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$course) die("Course not found.");

// Fetch classmates and their total earned points
$stmt = $mysqli->prepare("
    SELECT u.name, u.email, IFNULL(SUM(s.points_earned),0) as total_points
    FROM enrollments e
    INNER JOIN users u ON e.user_id = u.id
    LEFT JOIN task_submissions s ON u.id = s.student_id
    LEFT JOIN tasks t ON s.task_id = t.id AND t.course_id = ?
    WHERE e.course_id = ?
    GROUP BY u.id
    ORDER BY total_points DESC
");
$stmt->bind_param("ii", $course_id, $course_id);
$stmt->execute();
$classmates = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Classmates – <?php echo htmlspecialchars($course['course_name']); ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { font-family: 'Montserrat', sans-serif; background-color: #f8fff3; }
.navbar-custom { background-color: #00B24A; }
.navbar-custom .nav-link { color: #fff; }
.table th { background-color: #b8d08d; color: #000; }
</style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-custom p-3">
  <div class="container">
    <a class="navbar-brand text-white" href="dashboard_student.php">EduDo</a>
    <div class="collapse navbar-collapse">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><a href="dashboard_student.php" class="nav-link">Profile</a></li>
        <li class="nav-item"><a href="dashboard_student.php?view=courses" class="nav-link">Courses</a></li>
        <li class="nav-item"><a href="logout.php" class="nav-link">Logout</a></li>
      </ul>
    </div>
  </div>
</nav>

<div class="container mt-4">
    <h2>Classmates – <?php echo htmlspecialchars($course['course_name']); ?></h2>
    <?php if (count($classmates) > 0): ?>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Total Points</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($classmates as $c): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($c['name']); ?></td>
                        <td><?php echo htmlspecialchars($c['email']); ?></td>
                        <td><?php echo $c['total_points']; ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No classmates found.</p>
    <?php endif; ?>
</div>

</body>
</html>
