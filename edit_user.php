<?php
session_start();
require_once 'config.php';

// Only allow admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Get user ID from GET
$user_id = intval($_GET['id'] ?? 0);
if ($user_id <= 0) {
    header("Location: dashboard_admin.php");
    exit();
}

// Fetch user info
$stmt = $mysqli->prepare("SELECT id, name, email, role FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    header("Location: dashboard_admin.php");
    exit();
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $role = $_POST['role'] ?? 'student';

    if (empty($name) || strlen($name) < 2) $errors[] = "Name must be at least 2 characters.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format.";
    if (!in_array($role, ['student', 'teacher', 'admin'])) $errors[] = "Invalid role.";

    if (empty($errors)) {
        $upd = $mysqli->prepare("UPDATE users SET name = ?, email = ?, role = ? WHERE id = ?");
        $upd->bind_param("sssi", $name, $email, $role, $user_id);
        if ($upd->execute()) {
            $success = "User updated successfully.";
            // Refresh user data
            $user['name'] = $name;
            $user['email'] = $email;
            $user['role'] = $role;
        } else {
            $errors[] = "Update failed. Try again.";
        }
        $upd->close();
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Edit User — Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { font-family: "Poppins", sans-serif; background: #f8f9fa; padding: 30px; }
.container { max-width: 600px; background: white; padding: 30px; border-radius: 15px; }
</style>
</head>
<body>

<div class="container">
    <h3 class="mb-4">Edit User</h3>

    <?php if ($success) echo '<div class="alert alert-success">'.$success.'</div>'; ?>
    <?php if (!empty($errors)) { echo '<div class="alert alert-danger">'; foreach ($errors as $e) echo $e.'<br>'; echo '</div>'; } ?>

    <form method="POST">
        <label>Name:</label>
        <input type="text" name="name" class="form-control mb-3" value="<?= htmlspecialchars($user['name']) ?>" required>

        <label>Email:</label>
        <input type="email" name="email" class="form-control mb-3" value="<?= htmlspecialchars($user['email']) ?>" required>

        <label>Role:</label>
        <select name="role" class="form-control mb-4">
            <option value="student" <?= $user['role']=='student'?'selected':'' ?>>Student</option>
            <option value="teacher" <?= $user['role']=='teacher'?'selected':'' ?>>Teacher</option>
            <option value="admin" <?= $user['role']=='admin'?'selected':'' ?>>Admin</option>
        </select>

        <button type="submit" class="btn btn-success w-100">Update User</button>
        <a href="dashboard_admin.php" class="btn btn-secondary w-100 mt-2">Cancel</a>
    </form>
</div>

</body>
</html>
