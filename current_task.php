<?php
require 'config.php';

// Fetch all tasks
$result = $mysqli->query("SELECT * FROM tasks ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Current Task</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body { background: #ffffff; }

        .header-bar {
            background: #00b140;
            color: white;
            padding: 15px;
            text-align: center;
            font-size: 30px;
            font-weight: 600;
            letter-spacing: 2px;
        }

        .sidebar {
            background: #2f3a45;
            height: 100vh;
            padding-top: 40px;
        }

        .sidebar a {
            color: white;
            font-size: 20px;
            text-decoration: none;
            display: block;
            padding: 12px 25px;
        }

        .sidebar a.active,
        .sidebar a:hover {
            color: #00b140;
            text-decoration: underline;
        }

        .task-card {
            background: #f7f8ef;
            padding: 25px;
            border-radius: 30px;
            border: 3px solid #8cc63f;
            min-height: 260px;
        }

        .btn-green {
            background: #00b140;
            color: white;
            border-radius: 5px;
            padding: 8px 15px;
            font-weight: 600;
            border: none;
        }
        .btn-green:hover { background: #009933; }
    </style>
</head>

<body>

<div class="header-bar">SUBJECTS NAME</div>

<div class="container-fluid">
    <div class="row">

        <!-- SIDEBAR -->
        <div class="col-md-3 sidebar">
            <a href="set-task.php">Set Task</a>
            <a class="active" href="#">Current Task</a>
            <a href="reports.php">Reports</a>
            <a href="students.php">Students</a>
        </div>

        <!-- MAIN -->
        <div class="col-md-9 p-5">

            <div class="row g-4">

                <?php while ($row = $result->fetch_assoc()): ?>

                <div class="col-md-6">
                    <div class="task-card">
                        <p><b>TASK NAME:</b> <?= htmlspecialchars($row['task_name']) ?></p>
                        <p><b>SUBJECT:</b> <?= htmlspecialchars($row['subject_name']) ?></p>
                        <p><b>ASSIGNED RFID:</b> <?= htmlspecialchars($row['assigned_rfid']) ?></p>
                        <p><b>REWARD POINTS:</b> <?= $row['reward_points'] ?></p>
                        <p><b>STATUS:</b> 
                            <span class="fw-bold">
                                <?= $row['status'] ?>
                            </span>
                        </p>

                        <!-- Buttons -->
                        <?php if ($row['status'] == 'IN PROGRESS'): ?>
                            <a href="update_task.php?complete=<?= $row['id'] ?>" class="btn-green me-2">
                                Mark as Complete
                            </a>
                        <?php endif; ?>

                        <a href="update_task.php?delete=<?= $row['id'] ?>" class="btn-green">
                            Delete Task
                        </a>
                    </div>
                </div>

                <?php endwhile; ?>

            </div>

        </div>

    </div>
</div>

</body>
</html>
