<?php
session_start();
require_once 'config.php';

// Only allow student access
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

// Get task ID from POST
$task_id = intval($_POST['task_id'] ?? 0);

if ($task_id > 0) {
    $stmt = $mysqli->prepare("UPDATE tasks SET status='Completed' WHERE id=?");
    $stmt->bind_param("i", $task_id);
    $stmt->execute();
    $stmt->close();
}

// Redirect back to dashboard
header("Location: student_dashboard.php");
exit();
