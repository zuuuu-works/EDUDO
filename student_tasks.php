<?php
session_start();
require_once "config.php";

// Require login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$course_id = intval($_GET['course_id'] ?? 0);
$tab = $_GET['tab'] ?? 'current'; // 'current' or 'finished'

// Fetch course info
$stmt = $mysqli->prepare("SELECT course_name, teacher_name FROM courses WHERE id = ?");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$course = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$course) {
    die("Course not found.");
}

// Fetch tasks for this student in this course
if ($tab === 'finished') {
    $stmt = $mysqli->prepare("
        SELECT t.task_name, t.description, t.reward_points, t.due_date, t.due_time, s.status
        FROM tasks t
        INNER JOIN task_submissions s ON t.id = s.task_id
        WHERE t.course_id = ? AND s.student_id = ? AND s.status = 'completed'
        ORDER BY t.due_date ASC
    ");
} else {
    $stmt = $mysqli->prepare("
        SELECT t.task_name, t.description, t.reward_points, t.due_date, t.due_time, 
               IFNULL(s.status, 'pending') as status
        FROM tasks t
        LEFT JOIN task_submissions s ON t.id = s.task_id AND s.student_id = ?
        WHERE t.course_id = ? AND (s.status IS NULL OR s.status != 'completed')
        ORDER BY t.due_date ASC
    ");
}

if ($tab === 'finished') {
    $stmt->bind_param("ii", $course_id, $student_id);
} else {
    $stmt->bind_param("ii", $student_id, $course_id);
}

$stmt->execute();
$tasks = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Tasks for <?php echo htmlspecialchars($course['course_name']); ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { font-family: 'Montserrat', sans-serif; background-color: #f8fff3; }
.navbar-custom { background-color: #00B24A; }
.navbar-custom .nav-link { color: #fff; }
.card { border-left: 5px solid #2e7d32; margin-bottom: 15px; }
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
    <h2><?php echo htmlspecialchars($course['course_name']); ?> – <?php echo $tab === 'finished' ? 'Finished Tasks' : 'Current Tasks'; ?></h2>
    <p>Teacher: <?php echo htmlspecialchars($course['teacher_name']); ?></p>

    <?php if (count($tasks) > 0): ?>
        <?php foreach ($tasks as $t): ?>
            <div class="card p-3">
                <h5><?php echo htmlspecialchars($t['task_name']); ?> (<?php echo ucfirst($t['status']); ?>)</h5>
                <p><?php echo htmlspecialchars($t['description']); ?></p>
                <small>Points: <?php echo $t['reward_points']; ?> | Due: <?php echo $t['due_date']; ?> <?php echo $t['due_time']; ?></small>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p>No tasks found in this section.</p>
    <?php endif; ?>
</div>

</body>
</html>
