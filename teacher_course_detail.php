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

// Fetch course info
$stmt = $mysqli->prepare("
    SELECT c.course_name, COALESCE(u.name, '') AS teacher_name 
    FROM courses c 
    LEFT JOIN users u ON c.teacher_id = u.id 
    WHERE c.id = ?
");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$course = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$course) {
    // Graceful fallback / user-friendly message
    echo "<!doctype html><html><body><h2>Course not found.</h2><p>Please go back to <a href='dashboard_teacher.php'>Dashboard</a>.</p></body></html>";
    exit();
}

// Fetch tasks for this course
$stmt = $mysqli->prepare("SELECT * FROM tasks WHERE course_id=? ORDER BY due_date ASC, due_time ASC");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$tasks = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch students in this course with points and tasks completed
$stmt = $mysqli->prepare("
    SELECT u.id, u.name, u.email,
        COALESCE(SUM(t.reward_points),0) AS total_points,
        COALESCE(SUM(CASE WHEN t.status='completed' THEN 1 ELSE 0 END),0) AS tasks_completed
    FROM enrollments e
    INNER JOIN users u ON e.user_id = u.id
    LEFT JOIN tasks t ON t.course_id = e.course_id
    WHERE e.course_id = ?
    GROUP BY u.id
");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Leaderboard (sorted)
$stmt = $mysqli->prepare("
    SELECT u.id, u.name,
        COALESCE(SUM(t.reward_points),0) AS total_points,
        COALESCE(SUM(CASE WHEN t.status='completed' THEN 1 ELSE 0 END),0) AS tasks_completed
    FROM enrollments e
    INNER JOIN users u ON e.user_id = u.id
    LEFT JOIN tasks t ON t.course_id = e.course_id
    WHERE e.course_id = ?
    GROUP BY u.id
    ORDER BY total_points DESC
");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$leaderboard = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch available RFIDs
$rfids = [];
$rfid_result = $mysqli->query("SELECT rfid_code FROM rfids WHERE status='available'");
if ($rfid_result) {
    while ($row = $rfid_result->fetch_assoc()) {
        $rfids[] = $row['rfid_code'];
    }
}

// Messages
$success_msg = isset($_GET['success']) ? $_GET['success'] : '';
$error_msg = isset($_GET['error']) ? $_GET['error'] : '';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Course Detail — <?= htmlspecialchars($course['course_name']); ?></title>

<!-- Bootstrap CSS & Icons -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<!-- jQuery for optional dynamic behaviors (small) -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<style>
  :root{
    --sidebar-bg: #2c3e50;
    --accent: #00bf63;
    --card-bg: #ffffff;
    --muted: #6c757d;
  }
  body { font-family: "Montserrat", system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial; background: #f5f5f5; }
  .sidebar {
    width: 220px;
    background: var(--sidebar-bg);
    color: #fff;
    height: 100vh;
    position: fixed;
    padding-top: 28px;
    padding-left: 18px;
    padding-right: 18px;
  }
  .sidebar h4 { font-weight: 600; margin-bottom: 14px; }
  .sidebar a {
    display: flex;
    align-items: center;
    gap: 10px;
    color: #fff;
    text-decoration: none;
    padding: 10px 12px;
    border-radius: 8px;
    margin-bottom: 6px;
    transition: background .12s ease;
  }
  .sidebar a .bi { font-size: 1.05rem; }
  .sidebar a:hover { background: rgba(255,255,255,0.05); }
  .sidebar a.active { background: var(--accent); color: #fff; }
  .content { margin-left: 240px; padding: 30px; min-height: 100vh; }
  .navbar-custom { background-color: var(--accent); color: #fff; border-radius: 8px; padding: 12px 18px; }
  .navbar-custom .navbar-brand { color: #fff; font-weight: 700; }
  .section-title { font-weight: 700; margin-bottom: 18px; }
  .card-task, .card-student, .card-leaderboard {
    background: var(--card-bg);
    border-radius: 10px;
    padding: 16px;
    margin-bottom: 16px;
    box-shadow: 0 4px 12px rgba(18, 18, 18, 0.04);
  }
  .card-task { display: flex; justify-content: space-between; align-items: center; gap: 12px; }
  .card-task .meta { color: var(--muted); font-size: .95rem; }
  .card-student { width: 220px; display: inline-block; vertical-align: top; text-align: center; margin-right: 12px; }
  .btn-status { font-size: .85rem; padding: .28rem .6rem; border-radius: 6px; font-weight: 700; display:inline-block; }
  .completed { color: #2ecc71; }
  .in-progress { color: #f1c40f; }
  .task-grid { display:flex; flex-wrap:wrap; gap:12px; }
  .task-grid .card-task { width: calc(33.333% - 12px); min-width: 220px; flex-direction: column; align-items:flex-start; }
  .small-muted { color: var(--muted); font-size: .9rem; }
  .toast-custom { position: fixed; top: 18px; right: 18px; z-index: 1050; }
  @media (max-width: 992px) {
    .sidebar { display:none; }
    .content { margin-left: 20px; padding: 18px; }
    .task-grid .card-task { width: 100%; }
    .card-student { width: 100%; display:block; }
  }
</style>

<script>
function showSection(sectionId) {
    const sections = ['set-task', 'current-tasks', 'leaderboard', 'students'];
    sections.forEach(id => {
        const el = document.getElementById(id);
        if (el) el.style.display = (id === sectionId) ? 'block' : 'none';
    });
    // highlight sidebar
    sections.forEach(id => {
        const link = document.getElementById('link-'+id);
        if (link) {
            if (id === sectionId) link.classList.add('active'); else link.classList.remove('active');
        }
    });
    // scroll to top of content
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

document.addEventListener('DOMContentLoaded', function(){
    // default visible section
    showSection('set-task');
});
</script>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <h4>Teacher Panel</h4>
    <a href="dashboard_teacher.php"><i class="bi bi-speedometer2"></i> <span>Dashboard</span></a>
    <a href="teacher_courses.php"><i class="bi bi-journal-bookmark"></i> <span>My Courses</span></a>
    <a href="#" id="link-set-task" onclick="showSection('set-task')" class="active"><i class="bi bi-pencil-square"></i> <span>Set Task</span></a>
    <a href="#" id="link-current-tasks" onclick="showSection('current-tasks')"><i class="bi bi-list-task"></i> <span>Current Tasks</span></a>
    <a href="#" id="link-reports" onclick="showSection('leaderboard')"><i class="bi bi-bar-chart-line"></i> <span>Leaderboard</span></a>
    <a href="#" id="link-students" onclick="showSection('students')"><i class="bi bi-people"></i> <span>Students</span></a>
    <div style="height:14px"></div>
    <a href="logout.php" style="margin-top:8px"><i class="bi bi-box-arrow-right"></i> <span>Logout</span></a>
</div>

<!-- Content -->
<div class="content">
  <nav class="navbar-custom mb-4 d-flex align-items-center">
    <div class="navbar-brand">Course: <?= htmlspecialchars($course['course_name']); ?> &nbsp; | &nbsp; Teacher: <?= htmlspecialchars($course['teacher_name']); ?></div>
  </nav>

  <?php if ($success_msg): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success_msg); ?></div>
  <?php endif; ?>
  <?php if ($error_msg): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error_msg); ?></div>
  <?php endif; ?>

  <!-- SET TASK -->
  <div id="set-task">
    <h3 class="section-title">Set New Task</h3>
    <div class="card-task" style="flex-direction: column;">
      <form action="set_task_handler.php" method="POST" class="w-100">
        <input type="hidden" name="course_id" value="<?= $course_id; ?>">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Task Name</label>
            <input type="text" name="task_name" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Reward Points</label>
            <input type="number" name="reward_points" class="form-control" min="0" value="0">
          </div>
          <div class="col-12">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="2"></textarea>
          </div>
          <div class="col-md-4">
            <label class="form-label">Assigned RFID</label>
            <select name="assigned_rfid" class="form-select">
              <option value="">-- Select Available RFID --</option>
              <?php foreach($rfids as $rfid): ?>
                <option value="<?= htmlspecialchars($rfid); ?>"><?= htmlspecialchars($rfid); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Due Date</label>
            <input type="date" name="due_date" class="form-control">
          </div>
          <div class="col-md-4">
            <label class="form-label">Due Time</label>
            <input type="time" name="due_time" class="form-control">
          </div>
        </div>

        <div class="mt-3 d-flex justify-content-end">
          <button type="submit" class="btn btn-success"><i class="bi bi-plus-circle"></i> Add Task</button>
        </div>
      </form>
    </div>
  </div>

  <!-- CURRENT TASKS -->
  <div id="current-tasks" style="display:none;">
    <h3 class="section-title">Current Tasks</h3>

    <?php if (empty($tasks)): ?>
      <div class="card-task"><div class="small-muted">No tasks have been created yet.</div></div>
    <?php else: ?>
      <div class="task-grid">
        <?php foreach($tasks as $task): ?>
          <div class="card-task">
            <div style="width:100%">
              <strong class="task-title"><?= htmlspecialchars($task['task_name']); ?></strong>
              <div class="small-muted task-desc" style="margin-top:6px;"><?= nl2br(htmlspecialchars($task['description'])); ?></div>

              <div class="mt-3 small-muted">
                <div>Points: <span class="task-points"><?= intval($task['reward_points']); ?></span></div>
                <div>RFID: <span class="task-rfid"><?= htmlspecialchars($task['assigned_rfid']); ?></span></div>
                <div>Status: 
                  <span class="task-status <?= ($task['status']=='completed') ? 'completed' : 'in-progress'; ?>">
                    <?= ucfirst($task['status']); ?>
                  </span>
                </div>
                <?php if(!empty($task['due_date']) || !empty($task['due_time'])): ?>
                  <div>Due: <span class="small-muted"><?= htmlspecialchars($task['due_date']); ?> <?= htmlspecialchars($task['due_time']); ?></span></div>
                <?php endif; ?>
              </div>
            </div>

            <div class="mt-3 w-100 d-flex justify-content-between">
              <div>
                <button class="btn btn-sm btn-outline-primary me-2" onclick="toggleEdit(<?= $task['id']; ?>)"><i class="bi bi-pencil"></i> Edit</button>
                <a href="delete_task.php?id=<?= $task['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this task?')"><i class="bi bi-trash"></i> Delete</a>
              </div>
              <div class="text-end small-muted" style="min-width:120px;">
                <div class="mb-1">ID: <?= $task['id']; ?></div>
                <div class="small-muted"><?= !empty($task['due_date']) ? htmlspecialchars($task['due_date']) : '' ?></div>
              </div>
            </div>

            <!-- Inline edit form (hidden) -->
            <div id="task-edit-<?= $task['id']; ?>" style="display:none; margin-top:12px; width:100%;">
              <form class="edit-task-form" method="POST" action="edit_task_handler.php">
                <input type="hidden" name="task_id" value="<?= $task['id']; ?>">
                <input type="hidden" name="course_id" value="<?= $course_id; ?>">

                <div class="mb-2">
                  <label class="form-label">Task Name</label>
                  <input class="form-control" name="task_name" value="<?= htmlspecialchars($task['task_name']); ?>" required>
                </div>

                <div class="mb-2">
                  <label class="form-label">Description</label>
                  <textarea class="form-control" name="description" rows="2"><?= htmlspecialchars($task['description']); ?></textarea>
                </div>

                <div class="row g-2 align-items-center">
                  <div class="col-md-3">
                    <label class="form-label">Points</label>
                    <input class="form-control" type="number" name="reward_points" min="0" value="<?= intval($task['reward_points']); ?>">
                  </div>
                  <div class="col-md-4">
                    <label class="form-label">Assigned RFID</label>
                    <select name="assigned_rfid" class="form-select">
                      <option value="">-- Select RFID --</option>
                      <?php
                      // include current assigned RFID in the dropdown if not in $rfids
                      $cur = $task['assigned_rfid'];
                      $allRfids = $rfids;
                      if ($cur && !in_array($cur, $allRfids)) $allRfids[] = $cur;
                      foreach ($allRfids as $r): ?>
                        <option value="<?= htmlspecialchars($r); ?>" <?= ($r == $task['assigned_rfid']) ? 'selected' : ''; ?>>
                          <?= htmlspecialchars($r); ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="col-md-2">
                    <label class="form-label">Due Date</label>
                    <input class="form-control" type="date" name="due_date" value="<?= htmlspecialchars($task['due_date']); ?>">
                  </div>

                  <div class="col-md-3">
                    <label class="form-label">Due Time</label>
                    <input class="form-control" type="time" name="due_time" value="<?= htmlspecialchars($task['due_time']); ?>">
                  </div>
                </div>

                <div class="mt-2">
                  <label class="form-label">Status</label>
                  <select name="status" class="form-select">
                    <option value="in-progress" <?= ($task['status']=='in-progress') ? 'selected' : ''; ?>>In-progress</option>
                    <option value="completed" <?= ($task['status']=='completed') ? 'selected' : ''; ?>>Completed</option>
                  </select>
                </div>

                <div class="mt-3 d-flex justify-content-end">
                  <button type="button" class="btn btn-secondary btn-sm me-2" onclick="toggleEdit(<?= $task['id']; ?>)">Cancel</button>
                  <button type="submit" class="btn btn-success btn-sm">Update Task</button>
                </div>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <!-- LEADERBOARD -->
  <div id="leaderboard" style="display:none;">
    <h3 class="section-title">Leaderboard</h3>
    <?php if (empty($leaderboard)): ?>
      <div class="card-leaderboard small-muted">No student data available.</div>
    <?php else: ?>
      <div class="card-leaderboard">
        <table class="table table-hover align-middle mb-0">
          <thead>
            <tr>
              <th style="width:70px">Rank</th>
              <th>Name</th>
              <th style="width:140px">Total Points</th>
              <th style="width:160px">Tasks Completed</th>
            </tr>
          </thead>
          <tbody>
            <?php $rank = 1; foreach ($leaderboard as $lb): ?>
              <tr>
                <td><?= $rank++; ?></td>
                <td><?= htmlspecialchars($lb['name']); ?></td>
                <td><?= intval($lb['total_points']); ?></td>
                <td><?= intval($lb['tasks_completed']); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <!-- STUDENTS -->
  <div id="students" style="display:none;">
    <h3 class="section-title">Students</h3>
    <?php if (empty($students)): ?>
      <div class="card-student small-muted">No students enrolled in this course.</div>
    <?php else: ?>
      <div class="d-flex flex-wrap">
        <?php foreach($students as $s): ?>
          <div class="card-student">
            <h5 class="mb-1"><?= htmlspecialchars($s['name']); ?></h5>
            <div class="small-muted mb-2"><?= htmlspecialchars($s['email']); ?></div>
            <div class="mb-2"><strong>Total Points:</strong> <?= intval($s['total_points']); ?></div>
            <div class="mb-2"><strong>Tasks Completed:</strong> <?= intval($s['tasks_completed']); ?></div>

            <form action="adjust_points.php" method="POST" onsubmit="return confirm('Deduct points from this student?');">
              <input type="hidden" name="student_id" value="<?= intval($s['id']); ?>">
              <input type="hidden" name="course_id" value="<?= $course_id; ?>">
              <div class="mb-2">
                <input type="number" name="deduct_points" class="form-control form-control-sm" placeholder="Points to deduct" min="1" required>
              </div>
              <button type="submit" class="btn btn-danger btn-sm w-100"><i class="bi bi-dash-circle"></i> Deduct Points</button>
            </form>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

</div>

<!-- Optional small script to toggle inline edit forms -->
<script>
function toggleEdit(id) {
    const edit = document.getElementById('task-edit-' + id);
    if (!edit) return;
    if (edit.style.display === 'none' || edit.style.display === '') {
        edit.style.display = 'block';
        // optionally scroll to the opened edit form
        edit.scrollIntoView({ behavior: 'smooth', block: 'center' });
    } else {
        edit.style.display = 'none';
    }
}

// Optional: handle edit form submission via AJAX for instant update (non-blocking).
// If you prefer page reload behavior, leave the forms to submit normally.
// Below is an unobtrusive AJAX handler that returns JSON from `edit_task_handler.php`.
// Make sure edit_task_handler.php outputs JSON when request is AJAX (Content-Type: application/json).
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
            // update UI fields inside the card
            const taskId = form.find('input[name="task_id"]').val();
            const view = $('#task-edit-' + taskId).prev(); // previous block matches the view area
            // safer selectors:
            $('#task-edit-' + taskId).closest('.card-task').find('.task-title').text(res.data.task_name);
            $('#task-edit-' + taskId).closest('.card-task').find('.task-desc').html(res.data.description ? res.data.description.replace(/\n/g, '<br>') : '');
            $('#task-edit-' + taskId).closest('.card-task').find('.task-points').text(res.data.reward_points);
            $('#task-edit-' + taskId).closest('.card-task').find('.task-rfid').text(res.data.assigned_rfid || '');
            $('#task-edit-' + taskId).closest('.card-task').find('.task-status').text(res.data.status).removeClass('completed in-progress').addClass(res.data.status === 'completed' ? 'completed' : 'in-progress');
            // close edit
            toggleEdit(taskId);
            showToast('Task updated successfully.');
        } else {
            showToast('Error: ' + (res.message || 'Update failed.'), true);
        }
    }).fail(function(){
        showToast('An error occurred while saving.', true);
    }).always(function(){
        btn.prop('disabled', false).text('Update Task');
    });
});

function showToast(msg, isError = false) {
    const bg = isError ? '#e74c3c' : '#2ecc71';
    const $t = $('<div class="toast-custom p-2 text-white rounded shadow-sm"></div>').css({position:'fixed', top:'18px', right:'18px', background:bg, zIndex:99999}).text(msg);
    $('body').append($t);
    setTimeout(function(){ $t.fadeOut(400, function(){ $t.remove(); }); }, 2000);
}
</script>

<!-- Bootstrap JS bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
