<?php
session_start();
require_once 'config.php';

// Only allow teacher access
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: login.php");
    exit();
}

$teacher_name = $_SESSION['fullname'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Teacher Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<style>
    body { 
        background: #f4f6f8; 
        font-family: 'Inter', sans-serif; 
    }
    .content { padding: 50px; }
    .navbar-custom {
        background: linear-gradient(90deg, #2e7d32, #66bb6a);
        color: #fff;
        border-radius: 12px;
        padding: 15px 30px;
        margin-bottom: 40px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }
    .navbar-custom span { font-size: 1.2rem; font-weight: 600; }
    .dashboard-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 30px;
    }
    .card-dashboard {
        background: #fff;
        border-radius: 15px;
        padding: 30px 20px;
        text-align: center;
        transition: transform 0.2s, box-shadow 0.2s;
        box-shadow: 0 6px 18px rgba(0,0,0,0.08);
        border-left: 6px solid #2e7d32;
    }
    .card-dashboard:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 24px rgba(0,0,0,0.12);
    }
    .card-dashboard i {
        font-size: 2.5rem;
        color: #2e7d32;
        margin-bottom: 15px;
    }
    .card-dashboard h3 {
        font-weight: 600;
        font-size: 1.4rem;
        margin-bottom: 10px;
        color: #1b5e20;
    }
    .card-dashboard p {
        color: #555;
        font-size: 0.95rem;
        margin-bottom: 20px;
    }
    .card-dashboard .btn {
        border-radius: 25px;
        padding: 8px 20px;
        font-weight: 500;
        transition: all 0.2s;
    }
    .card-dashboard .btn:hover {
        transform: scale(1.05);
    }
</style>
</head>
<body>

<div class="content">
    <div class="navbar-custom">
        <span>👋 Welcome, <?= htmlspecialchars($teacher_name); ?>!</span>
    </div>

    <h2 class="mb-4 text-dark fw-semibold">Teacher Home Dashboard</h2>

    <div class="dashboard-grid">
        <div class="card-dashboard">
            <i class="bi bi-journal-bookmark"></i>
            <h3>My Courses</h3>
            <p>View all your courses and manage class content efficiently.</p>
            <a href="teacher_courses.php" class="btn btn-success">Go to Courses</a>
        </div>

        <div class="card-dashboard">
            <i class="bi bi-person"></i>
            <h3>Profile</h3>
            <p>Update your personal information and account settings.</p>
            <a href="teacher_profile.php" class="btn btn-success">View Profile</a>
        </div>

        <div class="card-dashboard">
            <i class="bi bi-box-arrow-right"></i>
            <h3>Logout</h3>
            <p>Sign out of your account securely when finished.</p>
            <a href="logout.php" class="btn btn-success">Logout</a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
