<?php
session_start();
include 'config.php'; // Make sure this file defines $mysqli

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Validate that fields exist
    $fullname = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role     = trim($_POST['role'] ?? '');

    if (empty($fullname) || empty($email) || empty($password) || empty($role)) {
        $_SESSION['error'] = "Please fill in all fields.";
        header("Location: signup.php");
        exit();
    }

    // Encrypt password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // Prepare insert query using $mysqli
    $stmt = $mysqli->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
    if (!$stmt) {
        $_SESSION['error'] = "Prepare failed: " . $mysqli->error;
        header("Location: signup.php");
        exit();
    }

    $stmt->bind_param("ssss", $name, $email, $hashedPassword, $role);

    if ($stmt->execute()) {
        $_SESSION['success'] = "Account created successfully!";
        header("Location: login.php");
        exit();
    } else {
        $_SESSION['error'] = "Error: " . $stmt->error;
        header("Location: signup.php");
        exit();
    }

    $stmt->close();
    $mysqli->close();
}
?>


