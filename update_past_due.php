<?php
require_once 'config.php';

// Points to deduct for past due tasks
$points_to_deduct = 5;

// Update all past due tasks that are not done
$stmt = $mysqli->prepare("
    UPDATE tasks
    SET reward_points = GREATEST(reward_points - ?, 0),
        status = 'Past Due'
    WHERE due_date < CURDATE() AND status != 'Done' AND status != 'Past Due'
");
$stmt->bind_param("i", $points_to_deduct);
$stmt->execute();

echo "Updated {$stmt->affected_rows} past due tasks and deducted {$points_to_deduct} points.\n";

$stmt->close();
