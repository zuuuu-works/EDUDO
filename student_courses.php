<?php
session_start();
require_once "config.php";

// Require login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$fullname   = $_SESSION['fullname'];

// Load enrolled courses (fixed subject_id)
$stmt = $mysqli->prepare("
    SELECT c.id AS course_id, c.course_name, c.teacher_name
    FROM enrollments e
    INNER JOIN courses c ON e.subject_id = c.id
    WHERE e.user_id = ?
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
$courses = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Courses</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
<style>
body { font-family: 'Montserrat', sans-serif; background: #f8fff3; }
.header-title { font-size: 2.5rem; font-weight: 700; color: #00B24A; margin-top: 30px; }
.course-card { border: 2px solid #b8d08d; border-radius: 20px; padding: 20px; background: #ffffff; cursor: pointer; transition: 0.2s; }
.course-card:hover { box-shadow: 0 4px 10px rgba(0,0,0,0.15); }
.task-table { margin-top: 15px; }
.badge-pending { background-color: #ffc107; }
.badge-done { background-color: #28a745; }
.badge-past { background-color: #dc3545; }
</style>
</head>
<body>

<div class="container text-center">
    <h1 class="header-title">📚 My Courses</h1>
    <p class="text-success fw-bold">Hello, <?= htmlspecialchars($fullname) ?>!</p>
</div>

<div class="container mt-4">
    <?php if(count($courses) > 0): ?>
        <div class="row">
            <?php foreach($courses as $course): ?>
                <div class="col-md-6 mb-4">
                    <div class="course-card" data-bs-toggle="collapse" data-bs-target="#tasks-<?= $course['course_id'] ?>">
                        <h4 class="text-success fw-bold"><?= htmlspecialchars($course['course_name']) ?></h4>
                        <p class="text-secondary mb-0">Teacher: <?= htmlspecialchars($course['teacher_name']) ?></p>
                        <small class="text-muted">Click to view tasks</small>
                    </div>

                    <div class="collapse task-table mt-2" id="tasks-<?= $course['course_id'] ?>">
                        <?php
                        // Load tasks for this course
                        $stmt = $mysqli->prepare("
                            SELECT task_name, due_date, status, reward_points
                            FROM tasks
                            WHERE course_id=? AND assigned_rfid=?
                            ORDER BY due_date ASC
                        ");
                        $stmt->bind_param("ii", $course['course_id'], $student_id);
                        $stmt->execute();
                        $result_tasks = $stmt->get_result();
                        $tasks = $result_tasks->fetch_all(MYSQLI_ASSOC);
                        $stmt->close();
                        ?>

                        <?php if(count($tasks) > 0): ?>
                            <table class="table table-bordered mt-2">
                                <thead>
                                    <tr>
                                        <th>Task</th>
                                        <th>Due Date</th>
                                        <th>Status</th>
                                        <th>Points</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($tasks as $task): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($task['task_name']) ?></td>
                                        <td><?= $task['due_date'] ?></td>
                                        <td>
                                            <?php if($task['status'] === 'Done'): ?>
                                                <span class="badge badge-done">Done</span>
                                            <?php elseif($task['status'] === 'Past Due'): ?>
                                                <span class="badge badge-past">Past Due</span>
                                            <?php else: ?>
                                                <span class="badge badge-pending">Pending</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= $task['reward_points'] ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <p class="text-muted mt-2">No tasks assigned for this course yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="text-muted">You are not enrolled in any courses yet.</p>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
