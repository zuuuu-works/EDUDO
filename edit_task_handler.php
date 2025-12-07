<?php
session_start();
require_once 'config.php'; // expects $mysqli

// Only teachers
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    http_response_code(403);
    exit('Forbidden');
}

// Helpers
function is_ajax_request() {
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') return true;
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    if (strpos($accept, 'application/json') !== false) return true;
    return false;
}

$task_id = intval($_POST['task_id'] ?? 0);
$course_id = intval($_POST['course_id'] ?? 0);
$task_name = trim($_POST['task_name'] ?? '');
$description = trim($_POST['description'] ?? '');
$reward_points = intval($_POST['reward_points'] ?? 0);
$assigned_rfid = ($_POST['assigned_rfid'] ?? '') !== '' ? trim($_POST['assigned_rfid']) : null;
$due_date = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
$due_time = !empty($_POST['due_time']) ? $_POST['due_time'] : null;
$status = in_array($_POST['status'] ?? 'in-progress', ['in-progress','completed']) ? $_POST['status'] : 'in-progress';

if (!$task_id || !$course_id || $task_name === '') {
    if (is_ajax_request()) {
        header('Content-Type: application/json');
        echo json_encode(['status'=>'error','message'=>'Required fields missing.']);
        exit;
    } else {
        header("Location: edit_task.php?id=$task_id&error=" . urlencode('Required fields missing.'));
        exit;
    }
}

try {
    $mysqli->begin_transaction();

    // Fetch current task and current assigned RFID
    $stmt = $mysqli->prepare("SELECT assigned_rfid FROM tasks WHERE id=? FOR UPDATE");
    $stmt->bind_param("i", $task_id);
    $stmt->execute();
    $current_task = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$current_task) {
        throw new Exception('Task not found.');
    }
    $current_rfid = $current_task['assigned_rfid'] ?: null;

    // If assigned RFID changed:
    if ($assigned_rfid !== $current_rfid) {
        if ($assigned_rfid) {
            // check availability of new RFID
            $stmt = $mysqli->prepare("SELECT status FROM rfids WHERE rfid_code=? FOR UPDATE");
            $stmt->bind_param("s", $assigned_rfid);
            $stmt->execute();
            $r = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$r) {
                throw new Exception('Selected RFID does not exist.');
            }
            if ($r['status'] !== 'available') {
                throw new Exception('Selected RFID is not available.');
            }

            // mark new RFID as assigned
            $stmt = $mysqli->prepare("UPDATE rfids SET status='assigned' WHERE rfid_code=?");
            $stmt->bind_param("s", $assigned_rfid);
            $stmt->execute();
            $stmt->close();
        }

        // free previous RFID if any
        if ($current_rfid) {
            $stmt = $mysqli->prepare("UPDATE rfids SET status='available' WHERE rfid_code=?");
            $stmt->bind_param("s", $current_rfid);
            $stmt->execute();
            $stmt->close();
        }
    }

    // Update task row
    $stmt = $mysqli->prepare("UPDATE tasks SET task_name=?, description=?, reward_points=?, assigned_rfid=?, due_date=?, due_time=?, status=? WHERE id=?");
    $stmt->bind_param("ssissssi", $task_name, $description, $reward_points, $assigned_rfid, $due_date, $due_time, $status, $task_id);
    if (!$stmt->execute()) {
        $stmt->close();
        throw new Exception('Failed to update task.');
    }
    $stmt->close();

    $mysqli->commit();

    // Successful response
    if (is_ajax_request()) {
        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'success',
            'data' => [
                'task_id' => $task_id,
                'task_name' => $task_name,
                'description' => $description,
                'reward_points' => $reward_points,
                'assigned_rfid' => $assigned_rfid,
                'due_date' => $due_date,
                'due_time' => $due_time,
                'status' => $status
            ]
        ]);
        exit;
    } else {
        header("Location: teacher_assignment.php?course_id=$course_id&success=" . urlencode('Task updated.'));
        exit;
    }

} catch (Exception $ex) {
    $mysqli->rollback();
    $msg = $ex->getMessage();
    if (is_ajax_request()) {
        header('Content-Type: application/json');
        echo json_encode(['status'=>'error','message'=>$msg]);
        exit;
    } else {
        header("Location: edit_task.php?id=$task_id&error=" . urlencode($msg));
        exit;
    }
}