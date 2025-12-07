<?php
// update_task.php
require 'config.php';

$course_id = intval($_GET['course_id'] ?? 0);

if (isset($_GET['complete'])) {
    $id = intval($_GET['complete']);
    // update task status
    $stmt = $mysqli->prepare("UPDATE tasks SET status='COMPLETED' WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    // Optionally: award points to all enrolled students? — That's domain-specific.
    // Here we do NOT auto-award to students; awarding should happen via student confirmation.
    header("Location: course_dashboard.php?course_id={$course_id}&tab=current");
    exit;
}

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $mysqli->prepare("DELETE FROM tasks WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: course_dashboard.php?course_id={$course_id}&tab=current");
    exit;
}

header("Location: course_dashboard.php?course_id={$course_id}");
exit;
