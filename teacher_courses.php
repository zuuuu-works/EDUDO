<?php
session_start();
require_once 'config.php';

// Only allow teacher access
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$teacher_name = $_SESSION['fullname'];

// Fetch courses taught by this teacher
$stmt = $mysqli->prepare("SELECT id, course_name FROM courses WHERE teacher_id = ?");
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$result = $stmt->get_result();
$courses = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Courses</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
<style>
    body { background: #f0f2f5; font-family: 'Inter', sans-serif; }
    .content { padding: 50px 30px; }

    /* Header */
    .navbar-custom {
        background: #2e7d32;
        color: #fff;
        border-radius: 12px;
        padding: 20px 30px;
        margin-bottom: 40px;
        box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .navbar-custom span { font-size: 1.3rem; font-weight: 600; }

    /* Search Bar */
    .search-bar { max-width: 500px; margin-bottom: 35px; }

    /* Grid */
    .dashboard-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 30px;
    }

    /* Course Card */
    .card-course {
        background: #ffffff;
        border-radius: 18px;
        padding: 25px 20px;
        text-align: center;
        transition: transform 0.3s, box-shadow 0.3s;
        box-shadow: 0 8px 25px rgba(0,0,0,0.07);
        border-left: 6px solid #2e7d32;
        cursor: pointer;
        position: relative;
        overflow: hidden;
    }
    .card-course:hover {
        transform: translateY(-8px);
        box-shadow: 0 15px 35px rgba(0,0,0,0.12);
    }
    .card-course h4 { color: #1b5e20; margin-bottom: 8px; font-weight: 700; font-size: 1.25rem; }
    .card-course p { color: #555; font-size: 0.95rem; margin-bottom: 15px; }
    .card-course .btn {
        border-radius: 25px;
        padding: 8px 22px;
        font-weight: 500;
        transition: all 0.2s;
    }
    .card-course .btn:hover { transform: scale(1.05); }

    /* Icons overlay */
    .card-icon {
        position: absolute;
        top: 15px;
        right: 15px;
        font-size: 1.5rem;
        color: rgba(46,125,50,0.2);
    }
</style>
</head>
<body>

<div class="content">
    <div class="navbar-custom">
        <span>Welcome, <?= htmlspecialchars($teacher_name); ?>! </span>
        <a href="logout.php" class="btn btn-light btn-sm">Logout</a>
    </div>

    <h2 class="mb-4 text-dark fw-bold">My Courses</h2>

    <input type="text" id="searchInput" class="form-control search-bar" placeholder="Search courses...">

    <div class="dashboard-grid" id="coursesGrid">
        <?php foreach ($courses as $course): ?>
        <div class="card-course" onclick="location.href='teacher_course_detail.php?course_id=<?= $course['id']; ?>'">
            <i class="bi bi-journal-bookmark card-icon"></i>
            <h4><?= htmlspecialchars($course['course_name']); ?></h4>
            <p>Instructor: <?= htmlspecialchars($teacher_name); ?></p>
            <button class="btn btn-success"><i class=></i> View Course</button>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Search filter
    const searchInput = document.getElementById('searchInput');
    const coursesGrid = document.getElementById('coursesGrid');
    const cards = coursesGrid.getElementsByClassName('card-course');

    searchInput.addEventListener('keyup', function() {
        const filter = searchInput.value.toLowerCase();
        for (let card of cards) {
            const courseName = card.querySelector('h4').innerText.toLowerCase();
            card.style.display = courseName.includes(filter) ? '' : 'none';
        }
    });
</script>

</body>
</html>
