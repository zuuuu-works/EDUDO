<?php
session_start();
require_once 'config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin'){
    header("Location: login.php");
    exit();
}

$course_id = intval($_GET['id'] ?? 0);

if($course_id){
    $stmt = $mysqli->prepare("DELETE FROM courses WHERE id=?");
    $stmt->bind_param("i", $course_id);
    if($stmt->execute()){
        $_SESSION['flash_message'] = ['type'=>'success','msg'=>'Course deleted successfully.'];
    } else {
        $_SESSION['flash_message'] = ['type'=>'danger','msg'=>'Failed to delete course.'];
    }
    $stmt->close();
}

header("Location: manage_courses.php");
exit();
