<?php
session_start();
require_once 'config.php';

// Only allow admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$admin_name = $_SESSION['fullname'];

// Fetch all courses with teacher info and number of enrolled students
$stmt = $mysqli->prepare("
    SELECT c.id AS course_id, c.course_name, u.name AS teacher_name, 
           COUNT(e.id) AS student_count
    FROM courses c
    LEFT JOIN users u ON c.teacher_id = u.id
    LEFT JOIN enrollments e ON e.course_id = c.id
    GROUP BY c.id
    ORDER BY c.course_name
");
$stmt->execute();
$result = $stmt->get_result();
$courses = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch all students for enrollment dropdown
$students = [];
$stmt = $mysqli->prepare("SELECT id, name FROM users WHERE role='student' ORDER BY name");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) { $students[] = $row; }
$stmt->close();

// Determine current page for sidebar highlighting
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Enrolled Students / Courses</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { font-family: 'Poppins', sans-serif; background: #f8f9fa; }
.sidebar { background: #00a651; min-height: 100vh; color: white; padding-top: 30px; }
.sidebar a { color: white; display: block; padding: 12px 20px; text-decoration: none; margin-bottom: 5px; border-radius: 10px; transition: 0.2s; }
.sidebar a:hover, .sidebar a.active { background: #008f44; }
.main-content { padding: 30px; }
.course-card {
    border: 2px solid #00a651;
    border-radius: 15px;
    padding: 20px;
    background: #e8f5e9;
    cursor: pointer;
    transition: 0.2s;
}
.course-card:hover { background: #d0f0d2; transform: translateY(-3px); }
.modal-header { background-color: #00a651; color: #fff; }
</style>
</head>
<body>

<div class="container-fluid">
    <div class="row">

        <!-- Sidebar -->
        <div class="col-md-3 col-lg-2 sidebar">
            <h3 class="text-center mb-4">Admin Panel</h3>
            <a href="manage_users.php" class="<?= $current_page === 'manage_users.php' ? 'active' : '' ?>">Manage Users</a>
            <a href="manage_courses.php" class="<?= $current_page === 'manage_courses.php' ? 'active' : '' ?>">Manage Courses</a>
            <a href="enrolled_courses.php" class="<?= $current_page === 'enrolled_courses.php' ? 'active' : '' ?>">Enrolled Courses</a>
            <a href="logout.php">Logout</a>
        </div>

        <!-- Main Content -->
        <div class="col-md-9 col-lg-10 main-content">
            <h2 class="mb-4 text-success">📚 Enrolled Courses</h2>

            <!-- Search bar -->
            <div class="mb-4">
                <input type="text" id="courseSearch" class="form-control" placeholder="Search courses by name...">
            </div>

            <div class="row" id="coursesContainer">
                <?php foreach ($courses as $course): ?>
                <div class="col-md-4 mb-4 course-card-wrapper">
                    <div class="course-card p-3" data-bs-toggle="modal" data-bs-target="#courseModal<?= $course['course_id'] ?>">
                        <h5 class="fw-bold course-name"><?= htmlspecialchars($course['course_name']) ?></h5>
                        <p class="mb-1"><strong>Teacher:</strong> <?= htmlspecialchars($course['teacher_name'] ?? 'Unassigned') ?></p>
                        <p class="mb-0"><strong>Enrolled Students:</strong> <?= $course['student_count'] ?></p>
                    </div>
                </div>

                <!-- Modal for course students -->
                <div class="modal fade" id="courseModal<?= $course['course_id'] ?>" tabindex="-1">
                  <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                      <div class="modal-header">
                        <h5 class="modal-title"><?= htmlspecialchars($course['course_name']) ?> — Students</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                      </div>
                      <div class="modal-body">
                          <!-- Enrolled students list -->
                          <?php
                          $stmt = $mysqli->prepare("
                              SELECT u.id, u.name, u.email 
                              FROM enrollments e 
                              INNER JOIN users u ON e.user_id = u.id
                              WHERE e.course_id = ?
                              ORDER BY u.name
                          ");
                          $stmt->bind_param("i", $course['course_id']);
                          $stmt->execute();
                          $result_students = $stmt->get_result();
                          $enrolled_students = $result_students->fetch_all(MYSQLI_ASSOC);
                          $stmt->close();
                          ?>
                          <h6>Enrolled Students:</h6>
                          <?php if (!empty($enrolled_students)): ?>
                              <ul class="list-group mb-3">
                                  <?php foreach ($enrolled_students as $s): ?>
                                      <li class="list-group-item d-flex justify-content-between align-items-center">
                                          <?= htmlspecialchars($s['name']) ?> (<?= htmlspecialchars($s['email']) ?>)
                                          <a href="unenroll_student.php?student_id=<?= $s['id'] ?>&course_id=<?= $course['course_id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Unenroll student?')">Unenroll</a>
                                      </li>
                                  <?php endforeach; ?>
                              </ul>
                          <?php else: ?>
                              <p><em>No students enrolled yet.</em></p>
                          <?php endif; ?>

                          <!-- Enroll new student -->
                          <h6>Enroll a Student:</h6>
                          <form method="POST" action="enroll_student.php" class="row g-3">
                              <div class="col-md-8">
                                  <select name="student_id" class="form-select" required>
                                      <option value="">-- Select Student --</option>
                                      <?php foreach ($students as $s): ?>
                                          <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
                                      <?php endforeach; ?>
                                  </select>
                              </div>
                              <div class="col-md-4">
                                  <input type="hidden" name="course_id" value="<?= $course['course_id'] ?>">
                                  <button type="submit" class="btn btn-success w-100">Enroll</button>
                              </div>
                          </form>
                      </div>
                    </div>
                  </div>
                </div>

                <?php endforeach; ?>
            </div>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Real-time search filter
document.getElementById('courseSearch').addEventListener('input', function() {
    let searchValue = this.value.toLowerCase();
    document.querySelectorAll('.course-card-wrapper').forEach(function(cardWrapper) {
        let courseName = cardWrapper.querySelector('.course-name').textContent.toLowerCase();
        cardWrapper.style.display = courseName.includes(searchValue) ? '' : 'none';
    });
});
</script>
</body>
</html>
