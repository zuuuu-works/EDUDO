<?php
session_start();
require_once "config.php";

// Require login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['user_id'];

// Fetch student info from DB
$stmt = $mysqli->prepare("SELECT name, email, role FROM users WHERE id=? LIMIT 1");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$user_info = $stmt->get_result()->fetch_assoc();
$stmt->close();

$fullname = $user_info['name'];
$email    = $user_info['email'];
$role     = ucfirst($user_info['role']);

// ----------------------------------------
// LOAD ENROLLED COURSES
// ----------------------------------------
$search = trim($_GET['search'] ?? '');
$sql = "
    SELECT c.id, c.course_name, u.name AS teacher_name
    FROM enrollments e
    INNER JOIN courses c ON e.course_id = c.id
    LEFT JOIN users u ON c.teacher_id = u.id
    WHERE e.user_id = ?
";

if ($search !== '') {
    $sql .= " AND c.course_name LIKE ?";
    $stmt = $mysqli->prepare($sql);
    $like = "%$search%";
    $stmt->bind_param("is", $student_id, $like);
} else {
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("i", $student_id);
}

$stmt->execute();
$result = $stmt->get_result();
$courses = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Student Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
<style>
body { font-family: 'Montserrat', sans-serif; background-color: #f8f9fa; }
.navbar-custom { background-color: #00B24A; }
.navbar-custom .nav-link { color: #fff; font-weight: 600; }
.navbar-custom .nav-link:hover { opacity: 0.85; }
.profile-card { background-color: #fff; border-radius: 20px; box-shadow: 0 0 15px rgba(0,0,0,0.1); padding: 25px; margin-top: 20px; }
.profile-img { width: 130px; border-radius: 50%; border: 4px solid #00B24A; }
.label-title { font-weight: 600; color: #00B24A; }
.value-box { background: #f1f8f4; height: 45px; border-radius: 8px; display: flex; align-items: center; padding-left: 12px; font-size: 1rem; }
.course-card { border: 2px solid #00B24A; border-radius: 20px; padding: 20px; background: #e8f5e9; transition: 0.2s; cursor: pointer; }
.course-card:hover { background: #d0f0d2; transform: translateY(-3px); }
.search-bar { max-width: 400px; margin-bottom: 20px; }
</style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-custom py-3">
  <div class="container">
    <a class="navbar-brand text-white" href="#">EduDo</a>
    <div class="collapse navbar-collapse">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><a href="dashboard_student.php" class="nav-link">Profile</a></li>
        <li class="nav-item"><a href="dashboard_student.php?view=courses" class="nav-link">Courses</a></li>
        <li class="nav-item"><a href="logout.php" class="nav-link">Logout</a></li>
      </ul>
    </div>
  </div>
</nav>

<div class="container mt-4">

<?php if (!isset($_GET['view']) || $_GET['view'] === 'profile'): ?>
    <!-- PROFILE -->
    <div class="text-center mb-4">
        <h1 class="fw-bold text-success">👋 Hello, <?php echo strtoupper($fullname); ?>!</h1>
    </div>

    <div class="profile-card row align-items-center">
        <div class="col-md-4 text-center">
            <img src="https://cdn-icons-png.flaticon.com/512/3135/3135755.png" class="profile-img" alt="Student Icon">
        </div>
        <div class="col-md-8">
            <div class="mb-3"><span class="label-title">NAME:</span><div class="value-box"><?php echo $fullname; ?></div></div>
            <div class="mb-3"><span class="label-title">EMAIL:</span><div class="value-box"><?php echo $email; ?></div></div>
            <div class="mb-3"><span class="label-title">ROLE:</span><div class="value-box"><?php echo $role; ?></div></div>
        </div>
    </div>

<?php else: ?>
    <!-- COURSES -->
    <h2 class="text-success fw-bold mb-3">📚 My Courses</h2>

    <!-- SEARCH -->
    <form method="get" class="d-flex search-bar">
        <input type="hidden" name="view" value="courses">
        <input type="text" name="search" class="form-control me-2" placeholder="Search by course name..." value="<?php echo htmlspecialchars($search); ?>">
        <button class="btn btn-success">Search</button>
    </form>

    <?php if (count($courses) > 0): ?>
        <div class="row">
            <?php foreach ($courses as $course): ?>
                <div class="col-md-4 mb-4">
                    <div class="course-card" onclick="window.location='course_detail.php?course_id=<?php echo $course['id']; ?>'">
                        <h4 class="text-success fw-bold"><?php echo htmlspecialchars($course['course_name']); ?></h4>
                        <p class="text-secondary m-0">👨‍🏫 Teacher: <?php echo htmlspecialchars($course['teacher_name']); ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="text-muted">No courses enrolled.</p>
    <?php endif; ?>
<?php endif; ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
