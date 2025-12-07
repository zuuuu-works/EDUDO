<?php
session_start();
require_once 'config.php'; // expects $mysqli

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: login.php");
    exit();
}

$course_id = intval($_POST['course_id'] ?? 0);
$task_name = trim($_POST['task_name'] ?? '');
$description = trim($_POST['description'] ?? '');
$reward_points = intval($_POST['reward_points'] ?? 0);
$assigned_rfid = ($_POST['assigned_rfid'] ?? '') !== '' ? trim($_POST['assigned_rfid']) : null;
$due_date = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
$due_time = !empty($_POST['due_time']) ? $_POST['due_time'] : null;
$status = 'in-progress';

if (!$course_id || $task_name === '') {
    header("Location: teacher_course_detail.php?course_id=$course_id&error=" . urlencode('Task name required.'));
    exit();
}

try {
    $mysqli->begin_transaction();

    // If RFID set, verify available & mark assigned
    if ($assigned_rfid) {
        $stmt = $mysqli->prepare("SELECT status FROM rfids WHERE rfid_code=? FOR UPDATE");
        $stmt->bind_param("s", $assigned_rfid);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row) throw new Exception('RFID not found.');
        if ($row['status'] !== 'available') throw new Exception('Selected RFID is not available.');

        $stmt = $mysqli->prepare("UPDATE rfids SET status='assigned' WHERE rfid_code=?");
        $stmt->bind_param("s", $assigned_rfid);
        $stmt->execute();
        $stmt->close();
    }

    // Insert task
    $stmt = $mysqli->prepare("INSERT INTO tasks (course_id, task_name, description, reward_points, assigned_rfid, due_date, due_time, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ississss", $course_id, $task_name, $description, $reward_points, $assigned_rfid, $due_date, $due_time, $status);
    if (!$stmt->execute()) {
        $stmt->close();
        throw new Exception('Failed to create task.');
    }
    $stmt->close();

    $mysqli->commit();
    header("Location: teacher_course_detail.php?course_id=$course_id&success=" . urlencode('Task created.'));
    exit();

} catch (Exception $ex) {
    $mysqli->rollback();
    header("Location: teacher_course_detail.php?course_id=$course_id&error=" . urlencode($ex->getMessage()));
    exit();
}
