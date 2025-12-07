<?php
session_start();
require_once "config.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    echo json_encode(['success'=>false,'message'=>'Unauthorized']);
    exit();
}

$student_id = $_SESSION['user_id'];
$course_id = $_GET['course_id'] ?? 0;

// Current tasks
$stmt = $mysqli->prepare("SELECT id, task_name, description FROM tasks WHERE course_id=? AND status='current'");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$current_tasks = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Finished tasks
$stmt = $mysqli->prepare("SELECT id, task_name, description FROM tasks WHERE course_id=? AND status='finished'");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$finished_tasks = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Classmates
$stmt = $mysqli->prepare("SELECT u.id, u.name, u.email FROM enrollments e INNER JOIN users u ON e.user_id=u.id WHERE e.course_id=? AND u.id<>?");
$stmt->bind_param("ii", $course_id, $student_id);
$stmt->execute();
$classmates = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

echo json_encode([
    'success' => true,
    'current_tasks' => $current_tasks,
    'finished_tasks' => $finished_tasks,
    'classmates' => $classmates
]);
