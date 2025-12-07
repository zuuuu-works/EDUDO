<?php
session_start();
include 'config.php'; // ensures $mysqli is defined

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Get form data and trim spaces
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    // Check if fields are empty
    if (empty($email) || empty($password)) {
        $_SESSION['error'] = "Please enter both email and password.";
        header("Location: login.php");
        exit();
    }

    // Ensure database connection exists
    if (!$mysqli) {
        die("Database connection not initialized.");
    }

    // Prepare SQL statement
    $stmt = $mysqli->prepare("SELECT * FROM users WHERE email = ?");
    if (!$stmt) {
        die("Prepare failed: " . $mysqli->error);
    }

    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    // Fetch user
    $user = $result->fetch_assoc();

    if ($user) {
        // Check password (hashed)
        if (password_verify($password, $user['password'])) {

            // Store session info
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['fullname'] = $user['fullname'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];

            // Role-based redirect
            if ($user['role'] === "student") {
                header("Location: dashboard_student.php");
            } elseif ($user['role'] === "teacher") {
                header("Location: dashboard_teacher.php");
            } else {
                header("Location: dashboard_admin.php");
            }
            exit();

        } else {
            // Wrong password
            $_SESSION['error'] = "Invalid email or password.";
            header("Location: login.php");
            exit();
        }
    } else {
        // Email not found
        $_SESSION['error'] = "Invalid email or password.";
        header("Location: login.php");
        exit();
    }

    $stmt->close();
    $mysqli->close();
} else {
    // Accessed directly without POST
    $_SESSION['error'] = "Please submit the login form.";
    header("Location: login.php");
    exit();
}
?>
