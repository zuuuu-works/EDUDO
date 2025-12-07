<?php
session_start();
require_once 'config.php';

$errors = [];
$role = $_GET['role'] ?? ''; 
$allowed_roles = ['student','teacher','admin'];
if (!in_array($role, $allowed_roles)) $role = 'student';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $role_post = $_POST['role'] ?? 'student';

    // Validation
    if (empty($name) || strlen($name) < 2) $errors[] = "Name must be at least 2 characters.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format.";
    if (strlen($password) < 6) $errors[] = "Password must be at least 6 characters.";

    if (empty($errors)) {
        // Check if email exists
        $stmt = $mysqli->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $errors[] = "Email already registered. Try logging in.";
        } else {
            $stmt->close();
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = $mysqli->prepare("INSERT INTO users (name,email,password,role) VALUES (?,?,?,?)");
            $ins->bind_param('ssss', $name, $email, $hash, $role_post);

            if ($ins->execute()) {
                $_SESSION['success'] = "Account created successfully! Please log in.";
                header("Location: login.php");
                exit;
            } else {
                $errors[] = "Registration failed. Please try again.";
            }
            $ins->close();
        }
        $stmt->close();
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>EduDo — Sign Up</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<style>
body { font-family: "Poppins", sans-serif; background: #ffffff; overflow: hidden; }
.left-panel { background: white; display: flex; justify-content: center; align-items: center; height: 100vh; }
.right-panel { background: #f1f1f1; padding: 60px; height: 100vh; }
.signup-title { font-size: 32px; font-weight: 700; color: #00a651; text-align: center; text-transform: uppercase; }
.form-label { font-weight: 600; color: #00a651; }
.input-box { border-radius: 40px; border: none; padding: 12px 20px; background: #00a651; color: white; }
.input-box::placeholder { color: rgba(255,255,255,0.7); }
.signup-btn { background: white; border-radius: 40px; padding: 12px; font-weight: 700; color: #00a651; border: none; transition: 0.2s; }
.signup-btn:hover { background: #e6e6e6; }
.input-wrapper { position: relative; }
.toggle-eye { position: absolute; right: 20px; top: 50%; transform: translateY(-50%); cursor: pointer; }
.bottom-link { margin-top: 15px; text-align: center; color: #00a651; font-weight: 500; }
.bottom-link a { color: #00a651; font-weight: 700; }
.alert-custom { border-radius: 20px; padding: 12px 20px; font-weight: 600; }
</style>
</head>
<body>

<div class="row g-0">
  <div class="col-md-6 left-panel">
    <img src="assets/logo.png" width="260" alt="EduDo Logo">
  </div>
  <div class="col-md-6 right-panel d-flex align-items-center">
    <div class="container">
      <h2 class="signup-title mb-4">SIGN UP</h2>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger alert-custom">
          <?php foreach ($errors as $err) echo htmlspecialchars($err) . "<br>"; ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="">
        <input type="hidden" name="role" value="<?= htmlspecialchars($role) ?>">
        <label class="form-label">NAME :</label>
        <input type="text" name="name" class="form-control input-box mb-3" required>
        <label class="form-label">EMAIL :</label>
        <input type="email" name="email" class="form-control input-box mb-3" required>
        <label class="form-label">PASSWORD :</label>
        <div class="input-wrapper mb-4">
          <input type="password" name="password" id="password" class="form-control input-box" required>
          <img src="assets/eye.png" class="toggle-eye" width="30" onclick="togglePassword()">
        </div>
        <button type="submit" class="signup-btn w-100">SIGN UP</button>
      </form>

      <p class="bottom-link mt-4">
        ALREADY HAVE AN ACCOUNT? <a href="login.php">LOG IN</a>
      </p>
    </div>
  </div>
</div>

<script>
function togglePassword() {
    let pass = document.getElementById("password");
    pass.type = pass.type === "password" ? "text" : "password";
}
</script>

</body>
</html>
