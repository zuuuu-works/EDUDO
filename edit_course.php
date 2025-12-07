<?php
session_start();
require_once 'config.php';

// Only admin
if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin'){
    header("Location: login.php");
    exit();
}

// Get course ID
$course_id = intval($_GET['id'] ?? 0);
if(!$course_id){
    header("Location: manage_courses.php");
    exit();
}

// Fetch course details
$stmt = $mysqli->prepare("SELECT course_name, teacher_id FROM courses WHERE id=?");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$stmt->bind_result($course_name, $teacher_id);
$stmt->fetch();
$stmt->close();

// Fetch all teachers
$teachers = [];
$stmt = $mysqli->prepare("SELECT id, name FROM users WHERE role='teacher'");
$stmt->execute();
$result = $stmt->get_result();
while($row = $result->fetch_assoc()){ $teachers[] = $row; }
$stmt->close();

// Handle form submission
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $new_course_name = trim($_POST['course_name'] ?? '');
    $new_teacher_id  = intval($_POST['teacher_id'] ?? 0);

    if($new_course_name && $new_teacher_id){
        // Get teacher name
        $stmt = $mysqli->prepare("SELECT name FROM users WHERE id=? AND role='teacher'");
        $stmt->bind_param("i", $new_teacher_id);
        $stmt->execute();
        $stmt->bind_result($new_teacher_name);
        $stmt->fetch();
        $stmt->close();

        if($new_teacher_name){
            $stmt = $mysqli->prepare("UPDATE courses SET course_name=?, teacher_id=?, teacher_name=? WHERE id=?");
            $stmt->bind_param("si si", $new_course_name, $new_teacher_id, $new_teacher_name, $course_id);
            if($stmt->execute()){
                $_SESSION['flash_message'] = ['type'=>'success','msg'=>'Course updated successfully!'];
            } else {
                $_SESSION['flash_message'] = ['type'=>'danger','msg'=>'Failed to update course.'];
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
}
?>

<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Edit Course</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { font-family: "Poppins", sans-serif; background: #f8f9fa; padding: 30px; }
</style>
</head>
<body>

<div class="container">
    <h3>Edit Course</h3>
    <form method="POST" class="mt-4" style="max-width:600px;">
        <div class="mb-3">
            <label for="course_name" class="form-label">Course Name</label>
            <input type="text" name="course_name" id="course_name" class="form-control" value="<?= htmlspecialchars($course_name) ?>" required>
        </div>
        <div class="mb-3">
            <label for="teacher_id" class="form-label">Assign Teacher</label>
            <select name="teacher_id" id="teacher_id" class="form-select" required>
                <option value="">-- Choose Teacher --</option>
                <?php foreach($teachers as $t): ?>
                    <option value="<?= $t['id'] ?>" <?= $t['id'] == $teacher_id ? 'selected' : '' ?>><?= htmlspecialchars($t['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Update Course</button>
        <a href="manage_courses.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
