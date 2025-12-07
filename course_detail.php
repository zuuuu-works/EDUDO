<?php
session_start();
require_once "config.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$course_id = $_GET['course_id'] ?? 0;

// Fetch course info
$stmt = $mysqli->prepare("SELECT c.course_name, u.name AS teacher_name FROM courses c LEFT JOIN users u ON c.teacher_id = u.id WHERE c.id=?");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$course = $stmt->get_result()->fetch_assoc();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?= htmlspecialchars($course['course_name']); ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
<style>
body { font-family: 'Montserrat', sans-serif; background: #f8f9fa; }
.course-header { border-bottom: 3px solid #00B24A; margin-bottom: 25px; padding-bottom: 15px; }
.task-card { border: 2px solid #b8d08d; border-radius: 15px; padding: 20px; background: #f8fff3; margin-bottom: 15px; transition: 0.2s; cursor: pointer; }
.task-card:hover { background: #e6f9df; transform: translateY(-2px); }
.section-title { border-bottom: 1px solid #ccc; margin-top: 30px; padding-bottom: 5px; margin-bottom: 15px; color: #00B24A; font-weight: 600; }
.classmate-card { border: 1px solid #ccc; border-radius: 10px; padding: 10px; margin-bottom: 10px; background: #fff; }
.back-btn { margin-bottom: 20px; }
</style>
</head>
<body>

<div class="container mt-4">

    <div class="course-header">
        <h2 class="text-success fw-bold"><?= htmlspecialchars($course['course_name']); ?></h2>
        <p>👨‍🏫 Teacher: <?= htmlspecialchars($course['teacher_name'] ?? 'Unassigned'); ?></p>
        <a href="dashboard_student.php?view=courses" class="btn btn-sm btn-secondary back-btn">← Back to Courses</a>
    </div>

    <!-- Current Tasks -->
    <h4 class="section-title">Current Tasks</h4>
    <div id="currentTasksContainer"></div>

    <!-- Finished Tasks -->
    <h4 class="section-title">Finished Tasks</h4>
    <div id="finishedTasksContainer"></div>

    <!-- Classmates -->
    <h4 class="section-title">Classmates</h4>
    <div id="classmatesContainer"></div>

</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
// Fetch tasks and classmates via AJAX
function fetchCourseData() {
    $.getJSON('course_data_ajax.php', { course_id: <?= $course_id ?> }, function(data){
        // Current tasks
        let currentHtml = '';
        if(data.current_tasks.length){
            data.current_tasks.forEach(task => {
                currentHtml += `<div class="task-card" data-task-id="${task.id}">
                    <strong>${task.task_name}</strong><br>
                    ${task.description}
                </div>`;
            });
        } else {
            currentHtml = '<p class="text-muted">No current tasks.</p>';
        }
        $('#currentTasksContainer').html(currentHtml);

        // Finished tasks
        let finishedHtml = '';
        if(data.finished_tasks.length){
            data.finished_tasks.forEach(task => {
                finishedHtml += `<div class="task-card" style="background:#e0e0e0;">
                    <strong>${task.task_name}</strong><br>
                    ${task.description}
                </div>`;
            });
        } else {
            finishedHtml = '<p class="text-muted">No finished tasks yet.</p>';
        }
        $('#finishedTasksContainer').html(finishedHtml);

        // Classmates
        let classmatesHtml = '';
        if(data.classmates.length){
            data.classmates.forEach(c => {
                classmatesHtml += `<div class="classmate-card">
                    ${c.name} (${c.email})
                </div>`;
            });
        } else {
            classmatesHtml = '<p class="text-muted">No classmates enrolled.</p>';
        }
        $('#classmatesContainer').html(classmatesHtml);
    });
}

// Initial fetch
fetchCourseData();
// Refresh every 3 seconds for real-time updates
setInterval(fetchCourseData, 3000);
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
