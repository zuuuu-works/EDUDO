<?php
session_start();
require_once 'config.php';

// Only allow admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Get user ID
$user_id = intval($_GET['id'] ?? 0);
if ($user_id <= 0) {
    header("Location: dashboard_admin.php");
    exit();
}

// Prevent admin from deleting themselves
if ($user_id == $_SESSION['user_id']) {
    $_SESSION['error'] = "You cannot delete yourself.";
    header("Location: dashboard_admin.php");
    exit();
}

// Delete user
$stmt = $mysqli->prepare("DELETE FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->close();

$_SESSION['success'] = "User deleted successfully.";
header("Location: dashboard_admin.php");
exit();
