<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: login.php");
    exit();
}

$student_id = intval($_POST['student_id'] ?? 0);
$course_id = intval($_POST['course_id'] ?? 0);
$deduct_points = intval($_POST['deduct_points'] ?? 0);

if (!$student_id || $deduct_points <= 0) {
    header("Location: teacher_course_detail.php?course_id=$course_id&error=" . urlencode('Invalid input.'));
    exit();
}

try {
    // Check if users table has 'points' column
    $has_points_col = false;
    $res = $mysqli->query("SHOW COLUMNS FROM users LIKE 'points'");
    if ($res && $res->num_rows > 0) $has_points_col = true;

    if ($has_points_col) {
        // Update users.points (ensure not negative)
        $stmt = $mysqli->prepare("UPDATE users SET points = GREATEST(0, COALESCE(points,0) - ?) WHERE id = ?");
        $stmt->bind_param("ii", $deduct_points, $student_id);
        $ok = $stmt->execute();
        $stmt->close();
        if (!$ok) throw new Exception('Failed to deduct points.');
    } else {
        // create point_adjustments table if not exists and insert negative adjustment
        $create = "
            CREATE TABLE IF NOT EXISTS point_adjustments (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                course_id INT DEFAULT NULL,
                points INT NOT NULL,
                reason VARCHAR(255) DEFAULT 'manual deduction',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ";
        $mysqli->query($create);
        $stmt = $mysqli->prepare("INSERT INTO point_adjustments (user_id, course_id, points, reason) VALUES (?, ?, ?, ?)");
        $neg = -abs($deduct_points);
        $reason = 'manual deduction';
        $stmt->bind_param("iiis", $student_id, $course_id, $neg, $reason);
        $ok = $stmt->execute();
        $stmt->close();
        if (!$ok) throw new Exception('Failed to record deduction.');
    }

    header("Location: teacher_course_detail.php?course_id=$course_id&success=" . urlencode('Points deducted.'));
    exit();

} catch (Exception $ex) {
    header("Location: teacher_course_detail.php?course_id=$course_id&error=" . urlencode($ex->getMessage()));
    exit();
}
