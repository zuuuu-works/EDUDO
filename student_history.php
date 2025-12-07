<?php
// student_history.php
require 'config.php';
$student_id = intval($_GET['student_id'] ?? 0);
$course_id = intval($_GET['course_id'] ?? 0);

if (!$student_id) { header('Location: index.php'); exit; }

$stmt = $mysqli->prepare("SELECT * FROM students WHERE id = ?");
$stmt->bind_param("i",$student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

$hist_stmt = $mysqli->prepare("SELECT th.*, t.task_name, t.course_id FROM task_history th LEFT JOIN tasks t ON th.task_id = t.id WHERE th.student_id = ? ORDER BY th.created_at DESC");
$hist_stmt->bind_param("i", $student_id);
$hist_stmt->execute();
$history = $hist_stmt->get_result();

$en_stmt = $mysqli->prepare("SELECT c.* FROM courses c JOIN enrollments e ON c.id=e.course_id WHERE e.student_id = ?");
$en_stmt->bind_param("i", $student_id);
$en_stmt->execute();
$enrolled = $en_stmt->get_result();
?>
<!doctype html><html><head>
  <meta charset="utf-8"><title>Student History</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head><body>
<div class="container mt-4">
  <a href="course_dashboard.php?course_id=<?= $course_id ?>&tab=students" class="btn btn-outline-secondary mb-3">← Back</a>
  <h3><?= htmlspecialchars($student['name']) ?> — <?= htmlspecialchars($student['email']) ?></h3>
  <p>Total Points: <strong><?= intval($student['total_points']) ?></strong></p>

  <h5>Enrolled Subjects</h5>
  <ul>
    <?php while($c = $enrolled->fetch_assoc()): ?>
      <li><?= htmlspecialchars($c['course_name']) ?></li>
    <?php endwhile; ?>
  </ul>

  <h5 class="mt-4">Task / Points History</h5>
  <table class="table table-striped">
    <thead><tr><th>Date</th><th>Change</th><th>Reason</th><th>Task</th></tr></thead>
    <tbody>
      <?php while($h = $history->fetch_assoc()): ?>
        <tr>
          <td><?= htmlspecialchars($h['created_at']) ?></td>
          <td><?= intval($h['change']) ?></td>
          <td><?= htmlspecialchars($h['reason']) ?></td>
          <td><?= htmlspecialchars($h['task_name'] ?? '-') ?></td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>

</div></body></html>
