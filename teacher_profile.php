<?php
session_start();
require_once 'config.php';

// Only allow teacher access
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$success_msg = $error_msg = "";

// Fetch teacher data
$stmt = $mysqli->prepare("SELECT name, email, role FROM users WHERE id=?");
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$stmt->bind_result($name, $email, $role);
$stmt->fetch();
$stmt->close();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name_new = trim($_POST['name'] ?? '');
    $email_new = trim($_POST['email'] ?? '');
    $password_new = trim($_POST['password'] ?? '');

    if ($name_new === '' || $email_new === '') {
        $error_msg = "Name and Email are required.";
    } else {
        if ($password_new !== '') {
            $password_hash = password_hash($password_new, PASSWORD_DEFAULT);
            $stmt = $mysqli->prepare("UPDATE users SET name=?, email=?, password=? WHERE id=?");
            $stmt->bind_param("sssi", $name_new, $email_new, $password_hash, $teacher_id);
        } else {
            $stmt = $mysqli->prepare("UPDATE users SET name=?, email=? WHERE id=?");
            $stmt->bind_param("ssi", $name_new, $email_new, $teacher_id);
        }

        if ($stmt->execute()) {
            $success_msg = "Profile updated successfully.";
            $name = $name_new;
            $email = $email_new;
        } else {
            $error_msg = "Failed to update profile. Please try again.";
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Teacher Profile</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<style>
body {
    background-color: #f0f4f8;
    font-family: 'Montserrat', sans-serif;
}
.content {
    max-width: 600px;
    margin: 60px auto;
}
.card-profile {
    border-radius: 20px;
    padding: 30px;
    background-color: #ffffff;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
    border: none;
}
.profile-header {
    text-align: center;
    margin-bottom: 30px;
}
.profile-header i {
    font-size: 60px;
    color: #00b24a;
    background-color: #e6f4ea;
    padding: 20px;
    border-radius: 50%;
    margin-bottom: 15px;
}
h2 { color: #28a745; font-weight: 700; }
.back-btn {
    margin-bottom: 20px;
}
.form-label {
    font-weight: 500;
}
</style>
</head>
<body>

<div class="content">

<a href="javascript:history.back()" class="btn btn-secondary back-btn"><i class="bi bi-arrow-left"></i> Back</a>

<div class="card-profile">
    <div class="profile-header">
        <i class="bi bi-person-circle"></i>
        <h2>My Profile</h2>
    </div>

    <?php if ($success_msg): ?>
    <div class="alert alert-success"><?php echo $success_msg; ?></div>
    <?php endif; ?>

    <?php if ($error_msg): ?>
    <div class="alert alert-danger"><?php echo $error_msg; ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <label class="form-label">Full Name</label>
            <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($name); ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Email Address</label>
            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($email); ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Role</label>
            <input type="text" class="form-control" value="<?= htmlspecialchars($role); ?>" readonly>
        </div>
        <div class="mb-3">
            <label class="form-label">New Password (leave blank to keep current)</label>
            <input type="password" name="password" class="form-control">
        </div>
        <div class="text-center mt-4">
            <button type="submit" class="btn btn-success btn-lg"><i class="bi bi-check-circle"></i> Update Profile</button>
        </div>
    </form>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
