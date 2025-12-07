<?php
session_start();
require_once 'config.php';

// Only allow student access
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$success_msg = $error_msg = "";

// Fetch current student data
$stmt = $mysqli->prepare("SELECT fullname, email FROM users WHERE id = ?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$stmt->bind_result($fullname, $email);
$stmt->fetch();
$stmt->close();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname_new = trim($_POST['fullname'] ?? '');
    $email_new = trim($_POST['email'] ?? '');
    $password_new = trim($_POST['password'] ?? '');

    if ($fullname_new === '' || $email_new === '') {
        $error_msg = "Name and Email are required.";
    } else {
        if ($password_new !== '') {
            $password_hash = password_hash($password_new, PASSWORD_DEFAULT);
            $stmt = $mysqli->prepare("UPDATE users SET fullname=?, email=?, password=? WHERE id=?");
            $stmt->bind_param("sssi", $fullname_new, $email_new, $password_hash, $student_id);
        } else {
            $stmt = $mysqli->prepare("UPDATE users SET fullname=?, email=? WHERE id=?");
            $stmt->bind_param("ssi", $fullname_new, $email_new, $student_id);
        }

        if ($stmt->execute()) {
            $success_msg = "Profile updated successfully.";
            $fullname = $fullname_new;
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
<title>Student Profile</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<style>
body { background-color: #e8f5e9; font-family: 'Montserrat', sans-serif; }
.sidebar { height: 100vh; background-color: #00B24A; color: #fff; position: fixed; width: 220px; padding-top: 20px; }
.sidebar a { color: #fff; text-decoration: none; display: block; padding: 12px 20px; margin-bottom: 5px; border-radius: 5px; }
.sidebar a:hover { background-color: #028a36; }
.content { margin-left: 240px; padding: 20px; }
.card { border-radius: 20px; padding: 30px; background-color: #f9faef; border: 2px solid #b8d08d; }
</style>
</head>
<body>

<div class="sidebar">
    <h4 class="text-center mb-4">Student Panel</h4>
    <a href="student_dashboard.php"><i class="bi bi-house-door"></i> Dashboard</a>
    <a href="student_courses.php"><i class="bi bi-journal-bookmark"></i> My Courses</a>
    <a href="student_profile.php"><i class="bi bi-person"></i> Profile</a>
    <a href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
</div>

<div class="content">
<h2 class="text-success fw-bold mb-4">My Profile</h2>

<?php if ($success_msg): ?>
<div class="alert alert-success"><?php echo $success_msg; ?></div>
<?php endif; ?>
<?php if ($error_msg): ?>
<div class="alert alert-danger"><?php echo $error_msg; ?></div>
<?php endif; ?>

<div class="card" style="max-width: 600px;">
<form method="POST">
    <div class="mb-3">
        <label for="fullname" class="form-label">Full Name</label>
        <input type="text" name="fullname" id="fullname" class="form-control" value="<?php echo htmlspecialchars($fullname); ?>" required>
    </div>
    <div class="mb-3">
        <label for="email" class="form-label">Email Address</label>
        <input type="email" name="email" id="email" class="form-control" value="<?php echo htmlspecialchars($email); ?>" required>
    </div>
    <div class="mb-3">
        <label for="password" class="form-label">New Password (leave blank to keep current)</label>
        <input type="password" name="password" id="password" class="form-control">
    </div>
    <button type="submit" class="btn btn-success"><i class="bi bi-check-circle"></i> Update Profile</button>
</form>
</div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
