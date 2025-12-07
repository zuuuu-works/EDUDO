<?php
require_once "config.php";

$rfid_code  = $_POST['rfid_code'] ?? '';
$course_id  = $_POST['course_id'] ?? '';

if (!$rfid_code || !$course_id) {
    echo json_encode(['success'=>false,'message'=>'Missing data']);
    exit;
}

// Find student by RFID
$stmt = $mysqli->prepare("SELECT id FROM users WHERE rfid_code=?");
$stmt->bind_param("s", $rfid_code);
$stmt->execute();
$result = $stmt->get_result();
$student = $result->fetch_assoc();
$stmt->close();

if (!$student) {
    echo json_encode(['success'=>false,'message'=>'Student not found']);
    exit;
}

// Mark current task as finished
$stmt = $mysqli->prepare("UPDATE tasks SET status='finished' WHERE course_id=? AND assigned_rfid=? AND status='current'");
$stmt->bind_param("is", $course_id, $rfid_code);
$updated = $stmt->execute();
$stmt->close();

echo json_encode(['success'=>$updated]);
