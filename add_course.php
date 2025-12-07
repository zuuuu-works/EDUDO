<?php
session_start();
require_once 'config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin'){
    header("Location: login.php");
    exit();
}

$course_name = trim($_POST['course_name'] ?? '');
$teacher_id  = intval($_POST['teacher_id'] ?? 0);

if($course_name && $teacher_id){
    // Get teacher name
    $stmt = $mysqli->prepare("SELECT name FROM users WHERE id=? AND role='teacher'");
    $stmt->bind_param("i", $teacher_id);
    $stmt->execute();
    $stmt->bind_result($teacher_name);
    $stmt->fetch();
    $stmt->close();

    if($teacher_name){
        $stmt = $mysqli->prepare("INSERT INTO courses (course_name, teacher_name, teacher_id) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $course_name, $teacher_name, $teacher_id);
        if($stmt->execute()){
            $_SESSION['flash_message'] = ['type'=>'success','msg'=>'Course added successfully!'];
        } else {
            $_SESSION['flash_message'] = ['type'=>'danger','msg'=>'Failed to add course.'];
        }
        $stmt->close();
    } else {
        $_SESSION['flash_message'] = ['type'=>'danger','msg'=>'Invalid teacher selected.'];
    }
} else {
    $_SESSION['flash_message'] = ['type'=>'danger','msg'=>'Course name and teacher are required.'];
}

header("Location: manage_courses.php");
exit();
