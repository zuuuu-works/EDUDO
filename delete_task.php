<?php
session_start();
require_once 'config.php';

// Only allow teacher access
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];

// Validate task ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: dashboard_teacher.php?error=Invalid task ID");
    exit();
}

$task_id = intval($_GET['id']);

// Fetch task info to get course_id
$stmt = $mysqli->prepare("SELECT course_id FROM tasks WHERE id=?");
$stmt->bind_param("i", $task_id);
$stmt->execute();
$result = $stmt->get_result();
$task = $result->fetch_assoc();
$stmt->close();

if (!$task) {
    header("Location: dashboard_teacher.php?error=Task not found");
    exit();
}

$course_id = $task['course_id'];

// DELETE TASK
$delete_stmt = $mysqli->prepare("DELETE FROM tasks WHERE id=?");
$delete_stmt->bind_param("i", $task_id);

if ($delete_stmt->execute()) {
    header("Location: teacher_course_detail.php?course_id=" . $course_id . "&success=Task deleted successfully");
    exit();
} else {
    header("Location: teacher_course_detail.php?course_id=" . $course_id . "&error=Failed to delete task");
    exit();
}

$delete_stmt->close();
?>
