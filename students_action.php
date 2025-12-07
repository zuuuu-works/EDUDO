<?php
// students_action.php
require 'config.php';

$action = $_POST['action'] ?? '';
$student_id = intval($_POST['student_id'] ?? 0);
$course_id = intval($_POST['course_id'] ?? 0);

if ($action === 'deduct') {
    $deduct = intval($_POST['deduct_points'] ?? 0);
    if ($deduct > 0 && $student_id) {
        // subtract points
        $stmt = $mysqli->prepare("UPDATE students SET total_points = total_points - ? WHERE id = ?");
        $stmt->bind_param("ii", $deduct, $student_id);
        $stmt->execute();

        // record history
        $reason = "Deducted by teacher for course {$course_id}";
        $stmt = $mysqli->prepare("INSERT INTO task_history (student_id, change, reason) VALUES (?, ?, ?)");
        $neg = -abs($deduct);
        $stmt->bind_param("iis", $student_id, $neg, $reason);
        $stmt->execute();
    }
}

header("Location: course_dashboard.php?course_id={$course_id}&tab=students");
exit;
