<?php
session_start();
// If user is already logged in, redirect based on role
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'student') {
        header("Location: dashboard_student.php");
        exit;
    } elseif ($_SESSION['role'] === 'teacher') {
        header("Location: dashboard_teacher.php");
        exit;
    } elseif ($_SESSION['role'] === 'admin') {
        header("Location: dashboard_admin.php");
        exit;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>EduDo — Select Role</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
html, body {
    height: 100%;
    margin: 0;
    background: #ffffff;
    font-family: "Poppins", sans-serif;
}
body {
    display: flex;
    justify-content: center;
    align-items: center;
}
.container {
    max-width: 1200px;
}
.select-title {
    font-size: 40px;
    font-weight: 700;
    color: #00a651;
    letter-spacing: 2px;
    line-height: 1.1;
    text-transform: uppercase;
    margin-bottom: 20px;
}
.logo {
    width: 120px;
    margin-bottom: 20px;
}
.circle-icon {
    width: 200px;
    height: 200px;
    border: 10px solid #00a651;
    border-radius: 50%;
    display: flex;
    justify-content: center;
    align-items: center;
    margin: 0 auto 20px auto;
    transition: 0.3s ease;
    background-color: #ffffff;
    overflow: hidden;
}
.circle-icon img {
    max-width: 200%;
    max-height: 200%;
    object-fit: contain;
    transition: 0.3s ease;
}
.circle-icon:hover {
    transform: scale(1.08);
    border-color: #008f44;
}
.role-btn {
    display: inline-block;
    background: #00a651;
    padding: 12px 50px;
    border-radius: 40px;
    color: white;
    font-size: 18px;
    font-weight: 600;
    letter-spacing: 1px;
    text-decoration: none;
    transition: 0.3s ease;
}
.role-btn:hover {
    background: #008f44;
    color: white;
}
.role-card {
    text-align: center;
    margin-bottom: 60px;
}
.row.justify-content-center {
    gap: 50px; /* moderate spacing */
}
@media (max-width: 991px) {
    .row.justify-content-center {
        gap: 30px;
    }
}
@media (max-width: 767px) {
    .circle-icon { width: 160px; height: 160px; }
    .circle-icon img { width: 100px; height: 100px; }
    .role-btn { padding: 10px 30px; font-size: 16px; }
}
</style>
</head>
<body>

<div class="container text-center">

  <!-- Logo -->
  <img src="assets/logo.png" alt="EduDo Logo" class="logo">

  <div class="select-title">SELECT<br>YOUR ROLE!</div>

  <div class="row justify-content-center">

    <!-- Teacher -->
    <div class="col-12 col-md-4 col-lg-2 role-card">
      <a href="signup.php?role=teacher" class="text-decoration-none">
        <div class="circle-icon shadow-sm">
          <img src="assets/teacher.png" alt="Teacher">
        </div>
        <div class="role-btn">TEACHER</div>
      </a>
    </div>

    <!-- Student -->
    <div class="col-12 col-md-4 col-lg-2 role-card">
      <a href="signup.php?role=student" class="text-decoration-none">
        <div class="circle-icon shadow-sm">
          <img src="assets/student.png" alt="Student">
        </div>
        <div class="role-btn">STUDENT</div>
      </a>
    </div>

    <!-- Admin -->
    <div class="col-12 col-md-4 col-lg-2 role-card">
      <a href="signup.php?role=admin" class="text-decoration-none">
        <div class="circle-icon shadow-sm">
          <img src="assets/admin.png" alt="Admin">
        </div>
        <div class="role-btn">ADMIN</div>
      </a>
    </div>

  </div>

  <p class="mt-0">
    Already registered? <a href="login.php" class="fw-bold" style="color:#00a651;">Log in</a>
  </p>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
