<?php
session_start();
require_once 'config.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = trim($_POST['password'] ?? '');

    if (empty($email) || empty($password)) {
        $_SESSION['error'] = "Please enter both email and password.";
        header("Location: login.php");
        exit();
    }

    // Prepare SQL
    $stmt = $mysqli->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['fullname'] = $user['name'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];

        // Role-based redirect
        if ($user['role'] === "student") {
            header("Location: dashboard_student.php");
        } elseif ($user['role'] === "teacher") {
            header("Location: dashboard_teacher.php");
        } elseif ($user['role'] === "admin") {
            header("Location: dashboard_admin.php");
        } else {
            $_SESSION['error'] = "Unknown role. Contact admin.";
            header("Location: login.php");
        }
        exit();
    } else {
        $_SESSION['error'] = "Invalid email or password.";
        header("Location: login.php");
        exit();
    }

    $stmt->close();
    $mysqli->close();
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>EduDo — Login</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { font-family: "Poppins", sans-serif; background: #f3f3f3; overflow-x: hidden; }
.left-section { background: white; min-height: 100vh; display: flex; justify-content: center; align-items: center; }
.logo-img { width: 320px; }
.right-section { background: #ededed; min-height: 100vh; padding: 60px; }
.title { font-size: 34px; font-weight: 700; color: #00a651; text-align: center; text-transform: uppercase; letter-spacing: 1px; }
.form-label { font-weight: 600; color: #00a651; margin-top: 15px; text-transform: uppercase; }
.input-box { background: #00c25b; border: none; border-radius: 40px; padding: 16px 20px; font-size: 16px; color: white; }
.input-box::placeholder { color: #e8ffe9; }
.password-wrapper { position: relative; }
.toggle-eye { position: absolute; right: 20px; top: 50%; transform: translateY(-50%); cursor: pointer; }
.submit-btn { background: white; color: #00a651; padding: 14px; border-radius: 40px; border: none; font-size: 20px; font-weight: 600; width: 100%; margin-top: 25px; }
.submit-btn:hover { background: #f5f5f5; color: #009a47; }
.login-link { color: #00a651; font-weight: 600; }
.login-link:hover { text-decoration: underline; }
.alert-custom { border-radius: 20px; padding: 12px 20px; font-weight: 600; }
</style>
</head>
<body>

<div class="container-fluid">
  <div class="row">
    <div class="col-12 col-md-6 left-section text-center">
      <img src="assets/logo.png" class="logo-img" alt="EduDo Logo">
    </div>
    <div class="col-12 col-md-6 right-section">
      <h2 class="title mb-4">LOGIN TO YOUR ACCOUNT</h2>

      <!-- Display messages -->
      <?php
      if (isset($_SESSION['error'])) {
          echo '<div class="alert alert-danger alert-custom">' . htmlspecialchars($_SESSION['error']) . '</div>';
          unset($_SESSION['error']);
      }
      if (isset($_SESSION['success'])) {
          echo '<div class="alert alert-success alert-custom">' . htmlspecialchars($_SESSION['success']) . '</div>';
          unset($_SESSION['success']);
      }
      ?>

      <form method="POST" action="">
        <label class="form-label">Email:</label>
        <input type="email" name="email" class="form-control input-box" placeholder="Enter your email" required>

        <label class="form-label mt-3">Password:</label>
        <div class="password-wrapper">
          <input type="password" id="password" name="password" class="form-control input-box" placeholder="Enter your password" required>
          <img src="assets/eye.png" class="toggle-eye" width="30" onclick="togglePassword()">
        </div>

        <button type="submit" class="submit-btn mt-4">LOG IN</button>
      </form>

      <p class="mt-4 text-center">
        Don't have an account? <a href="index.php" class="login-link">Sign Up</a>
      </p>
    </div>
  </div>
</div>

<script>
function togglePassword() {
  const pass = document.getElementById("password");
  pass.type = pass.type === "password" ? "text" : "password";
}
</script>

</body>
</html>
