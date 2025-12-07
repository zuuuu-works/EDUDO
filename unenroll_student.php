<?php
session_start();
require_once 'config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin'){
    header("Location: login.php");
    exit();
}

$student_id = intval($_GET['student_id'] ?? 0);
$course_id  = intval($_GET['course_id'] ?? 0);

if($student_id && $course_id){
    $stmt = $mysqli->prepare("DELETE FROM enrollments WHERE user_id=? AND subject_id=?");
    $stmt->bind_param("ii", $student_id, $course_id);
    if($stmt->execute()){
        $_SESSION['flash_message'] = ['type'=>'success','msg'=>'Student successfully unenrolled from course.'];
    } else {
        $_SESSION['flash_message'] = ['type'=>'danger','msg'=>'Failed to unenroll student.'];
    }
    $stmt->close();
} else {
    $_SESSION['flash_message'] = ['type'=>'danger','msg'=>'Invalid request.'];
}

header("Location: manage_users.php");
exit();
