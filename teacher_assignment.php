<?php
session_start();
require_once 'config.php';

// Only allow teacher access
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$teacher_name = $_SESSION['fullname'];
$course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;

// Fetch course
$stmt = $mysqli->prepare("SELECT c.course_name, COALESCE(u.name,'') AS teacher_name FROM courses c LEFT JOIN users u ON c.teacher_id=u.id WHERE c.id=?");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$course = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$course) {
    echo "<p>Course not found. <a href='dashboard_teacher.php'>Back to dashboard</a></p>";
    exit();
}

// Fetch tasks
$stmt = $mysqli->prepare("SELECT * FROM tasks WHERE course_id=? ORDER BY due_date ASC, due_time ASC");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$tasks = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch RFIDs
$rfids = [];
$res = $mysqli->query("SELECT rfid_code FROM rfids WHERE status='available'");
if ($res) {
    while ($r = $res->fetch_assoc()) $rfids[] = $r['rfid_code'];
}

// Messages
$success_msg = $_GET['success'] ?? '';
$error_msg = $_GET['error'] ?? '';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Current Tasks — <?= htmlspecialchars($course['course_name']); ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<style>
:root{--sidebar-bg:#2c3e50;--accent:#00bf63;--muted:#6c757d;}
body{font-family:"Montserrat",system-ui,-apple-system,"Segoe UI",Roboto,Arial;background:#f5f5f5;}
.sidebar{width:220px;background:var(--sidebar-bg);color:#fff;height:100vh;position:fixed;padding-top:28px;padding-left:18px;}
.sidebar a{display:flex;align-items:center;gap:10px;color:#fff;text-decoration:none;padding:10px 12px;border-radius:8px;margin-bottom:6px;}
.sidebar a:hover{background:rgba(255,255,255,0.05);}
.sidebar a.active{background:var(--accent);}
.content{margin-left:240px;padding:30px;}
.navbar-custom{background:var(--accent);color:#fff;border-radius:8px;padding:12px 18px;}
.card-task{background:#fff;border-radius:10px;padding:16px;margin-bottom:16px;box-shadow:0 4px 12px rgba(18,18,18,0.04);}
.task-grid{display:flex;flex-wrap:wrap;gap:12px;}
.task-grid .card-task{width:calc(33.333% - 12px);min-width:220px;flex-direction:column;}
.small-muted{color:var(--muted);}
</style>
</head>
<body>

<div class="sidebar">
  <h4>Teacher Panel</h4>
  <a href="dashboard_teacher.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
  <a href="teacher_courses.php"><i class="bi bi-journal-bookmark"></i> My Courses</a>
  <a href="teacher_course_detail.php?course_id=<?= $course_id; ?>"><i class="bi bi-pencil-square"></i> Course Detail</a>
  <a href="#" class="active"><i class="bi bi-list-task"></i> Current Tasks</a>
  <a href="teacher_course_detail.php?course_id=<?= $course_id; ?>#leaderboard"><i class="bi bi-bar-chart-line"></i> Leaderboard</a>
  <a href="teacher_course_detail.php?course_id=<?= $course_id; ?>#students"><i class="bi bi-people"></i> Students</a>
  <div style="height:12px"></div>
  <a href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
</div>

<div class="content">
  <nav class="navbar-custom mb-4">
    <div class="navbar-brand">Course: <?= htmlspecialchars($course['course_name']); ?> | Teacher: <?= htmlspecialchars($course['teacher_name']); ?></div>
  </nav>

  <?php if ($success_msg): ?><div class="alert alert-success"><?= htmlspecialchars($success_msg); ?></div><?php endif; ?>
  <?php if ($error_msg): ?><div class="alert alert-danger"><?= htmlspecialchars($error_msg); ?></div><?php endif; ?>

  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3>Current Tasks</h3>
    <a href="teacher_course_detail.php?course_id=<?= $course_id; ?>" class="btn btn-outline-secondary btn-sm">Back to Course</a>
  </div>

  <div class="task-grid">
    <?php if (empty($tasks)): ?>
      <div class="card-task"><div class="small-muted">No tasks yet.</div></div>
    <?php else: foreach ($tasks as $task): ?>
      <div class="card-task">
        <strong class="task-title"><?= htmlspecialchars($task['task_name']); ?></strong>
        <div class="small-muted task-desc" style="margin-top:6px;"><?= nl2br(htmlspecialchars($task['description'])); ?></div>
        <div class="mt-3 small-muted">
          <div>Points: <span class="task-points"><?= intval($task['reward_points']); ?></span></div>
          <div>RFID: <span class="task-rfid"><?= htmlspecialchars($task['assigned_rfid']); ?></span></div>
          <div>Status: <span class="task-status <?= ($task['status']=='completed') ? 'text-success' : 'text-warning'; ?>"><?= ucfirst($task['status']); ?></span></div>
        </div>

        <div class="mt-3 d-flex justify-content-between">
          <div>
            <button class="btn btn-sm btn-outline-primary me-2" onclick="toggleEdit(<?= $task['id']; ?>)"><i class="bi bi-pencil"></i> Edit</button>
            <a href="delete_task.php?id=<?= $task['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this task?')"><i class="bi bi-trash"></i> Delete</a>
          </div>
          <div class="text-end small-muted">ID: <?= $task['id']; ?></div>
        </div>

        <div id="task-edit-<?= $task['id']; ?>" style="display:none; margin-top:12px;">
          <form class="edit-task-form" action="edit_task_handler.php" method="POST">
            <input type="hidden" name="task_id" value="<?= $task['id']; ?>">
            <input type="hidden" name="course_id" value="<?= $course_id; ?>">

            <div class="mb-2"><label class="form-label">Task Name</label>
            <input class="form-control" name="task_name" value="<?= htmlspecialchars($task['task_name']); ?>" required></div>

            <div class="mb-2"><label class="form-label">Description</label>
            <textarea class="form-control" name="description" rows="2"><?= htmlspecialchars($task['description']); ?></textarea></div>

            <div class="row g-2 align-items-center mb-2">
              <div class="col-md-3"><label class="form-label">Points</label>
                <input class="form-control" type="number" name="reward_points" min="0" value="<?= intval($task['reward_points']); ?>"></div>

              <div class="col-md-4"><label class="form-label">Assigned RFID</label>
                <select name="assigned_rfid" class="form-select">
                  <option value="">-- Select RFID --</option>
                  <?php
                  $cur = $task['assigned_rfid'];
                  $allRfids = $rfids;
                  if ($cur && !in_array($cur, $allRfids)) $allRfids[] = $cur;
                  foreach ($allRfids as $r): ?>
                    <option value="<?= htmlspecialchars($r); ?>" <?= ($r == $task['assigned_rfid']) ? 'selected' : ''; ?>><?= htmlspecialchars($r); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="col-md-2"><label class="form-label">Due Date</label>
                <input class="form-control" type="date" name="due_date" value="<?= htmlspecialchars($task['due_date']); ?>"></div>

              <div class="col-md-3"><label class="form-label">Due Time</label>
                <input class="form-control" type="time" name="due_time" value="<?= htmlspecialchars($task['due_time']); ?>"></div>
            </div>

            <div class="mb-2"><label class="form-label">Status</label>
              <select name="status" class="form-select">
                <option value="in-progress" <?= ($task['status']=='in-progress') ? 'selected' : ''; ?>>In-progress</option>
                <option value="completed" <?= ($task['status']=='completed') ? 'selected' : ''; ?>>Completed</option>
              </select>
            </div>

            <div class="d-flex justify-content-end mt-2">
              <button type="button" class="btn btn-secondary btn-sm me-2" onclick="toggleEdit(<?= $task['id']; ?>)">Cancel</button>
              <button type="submit" class="btn btn-success btn-sm">Update Task</button>
            </div>
          </form>
        </div>

      </div>
    <?php endforeach; endif; ?>
  </div>
</div>

<script>
function toggleEdit(id) {
  const el = document.getElementById('task-edit-' + id);
  if (!el) return;
  el.style.display = (el.style.display === 'block') ? 'none' : 'block';
  if (el.style.display === 'block') el.scrollIntoView({behavior:'smooth', block:'center'});
}

// AJAX submit for inline edits: expects JSON response from edit_task_handler.php
$(document).on('submit', '.edit-task-form', function(e){
  e.preventDefault();
  const form = $(this);
  const btn = form.find('button[type="submit"]');
  btn.prop('disabled', true).text('Saving...');
  $.ajax({
    url: form.attr('action'),
    method: form.attr('method'),
    data: form.serialize(),
    dataType: 'json'
  }).done(function(res){
    if (res && res.status === 'success') {
      const taskId = form.find('input[name="task_id"]').val();
      const card = form.closest('.card-task');
      card.find('.task-title').text(res.data.task_name);
      card.find('.task-desc').html(res.data.description ? res.data.description.replace(/\n/g,'<br>') : '');
      card.find('.task-points').text(res.data.reward_points);
      card.find('.task-rfid').text(res.data.assigned_rfid || '');
      const statusEl = card.find('.task-status');
      statusEl.text(res.data.status);
      statusEl.removeClass('text-success text-warning');
      statusEl.addClass(res.data.status === 'completed' ? 'text-success' : 'text-warning');
      // close
      toggleEdit(taskId);
      showToast('Task updated.');
    } else {
      showToast('Update failed: ' + (res.message || ''), true);
    }
  }).fail(function(){
    showToast('Request error', true);
  }).always(function(){
    btn.prop('disabled', false).text('Update Task');
  });
});

function showToast(msg, isError=false){
  const bg = isError ? '#e74c3c' : '#2ecc71';
  const $t = $('<div>').text(msg).css({position:'fixed', top: 18, right: 18, background:bg, color:'#fff', padding:'10px 14px', borderRadius:6, zIndex:99999});
  $('body').append($t);
  setTimeout(()=>{$t.fadeOut(400, ()=>$t.remove())}, 2000);
}
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>