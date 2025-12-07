<?php
session_start();
require_once "config.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$student_id = $_SESSION['user_id'];

// Fetch total points per course for this student
$stmt = $mysqli->prepare("
    SELECT t.course_id, COALESCE(SUM(t.reward_points),0) AS total_points
    FROM tasks t
    WHERE t.assigned_rfid = ?
    AND t.status='Done'
    GROUP BY t.course_id
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
$points = [];
while($row = $result->fetch_assoc()){
    $points[$row['course_id']] = intval($row['total_points']);
}
$stmt->close();

echo json_encode($points);
