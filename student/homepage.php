<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header("Location: ../auth/student_login.php");
    exit();
}

$first_name  = $_SESSION['first_name'] ?? 'Student';
$department  = $_SESSION['department'] ?? '';
$level       = $_SESSION['level'] ?? '';

function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Student Homepage</title>

  <!-- Bootstrap -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- Bootstrap Icons (for professional icons) -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

  <!-- ✅ Global theme -->
  <link rel="stylesheet" href="../assets/css/style.css">

  <style>
    /* Small pro touches only (won't break your global css) */
    .ap-card-icon{
      width:44px;
      height:44px;
      border-radius:14px;
      display:flex;
      align-items:center;
      justify-content:center;
      background: rgba(42,168,255,.12);
      color: #0b1220;
      font-size: 1.2rem;
      flex: 0 0 auto;
    }
    .ap-card-title{
      margin:0;
      font-weight:800;
      letter-spacing:.2px;
    }
    .ap-card-sub{
      margin:0;
      color: var(--ap-muted);
      font-size:.95rem;
    }
    .ap-footer{
      color: var(--ap-muted);
      font-size: .9rem;
      padding: 2rem 0 1rem;
    }
  </style>
</head>

<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand fw-bold" href="homepage.php">Academic Planner</a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navMenu">
      <!-- Like your screenshot: Home + Dashboard as links, Logout as button -->
      <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
        <li class="nav-item">
          <a class="nav-link" href="homepage.php">Home</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="dashboard.php">Dashboard</a>
        </li>
        <li class="nav-item ms-lg-3">
          <a class="btn btn-sm btn-warning" href="logout.php">Logout</a>
        </li>
      </ul>
    </div>
  </div>
</nav>

<div class="container ap-page">

  <!-- Welcome -->
  <div class="card shadow-sm mb-4 ap-fade-in">
    <div class="card-body">
      <h4 class="ap-title mb-1">Hi 👋 <?php echo e($first_name); ?></h4>

      <?php if ($department || $level): ?>
        <div class="ap-subtitle"><?php echo e($department); ?> • <?php echo e($level); ?></div>
      <?php else: ?>
        <div class="ap-subtitle">Manage your timetables, exams, and deadlines in one place.</div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Action Cards -->
  <div class="row g-4 ap-fade-in">

    <!-- School Timetable -->
    <div class="col-md-6">
      <div class="card shadow-sm h-100">
        <div class="card-body">
          <div class="d-flex gap-3 align-items-start">
            <div class="ap-card-icon"><i class="bi bi-calendar-week"></i></div>
            <div class="flex-grow-1">
              <h5 class="ap-card-title">School Timetable</h5>
              <p class="ap-card-sub">Add lectures and view your timetable by day.</p>

              <div class="d-flex gap-2 flex-wrap mt-3">
                <a href="school_timetable_add.php" class="btn btn-primary">
                  <i class="bi bi-plus-circle me-1"></i> Add
                </a>
                <a href="school_timetable_view.php" class="btn btn-outline-dark">
                  <i class="bi bi-eye me-1"></i> View
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Personal Timetable -->
    <div class="col-md-6">
      <div class="card shadow-sm h-100">
        <div class="card-body">
          <div class="d-flex gap-3 align-items-start">
            <div class="ap-card-icon"><i class="bi bi-journal-text"></i></div>
            <div class="flex-grow-1">
              <h5 class="ap-card-title">Personal Timetable</h5>
              <p class="ap-card-sub">Plan study time, reading sessions, and tasks.</p>

              <div class="d-flex gap-2 flex-wrap mt-3">
                <a href="personal_timetable_add.php" class="btn btn-primary">
                  <i class="bi bi-plus-circle me-1"></i> Add
                </a>
                <a href="personal_timetable_view.php" class="btn btn-outline-dark">
                  <i class="bi bi-eye me-1"></i> View
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Exam Timetable -->
    <div class="col-md-6">
      <div class="card shadow-sm h-100">
        <div class="card-body">
          <div class="d-flex gap-3 align-items-start">
            <div class="ap-card-icon"><i class="bi bi-mortarboard"></i></div>
            <div class="flex-grow-1">
              <h5 class="ap-card-title">Exam Timetable</h5>
              <p class="ap-card-sub">Add exams and view your exam schedule.</p>

              <div class="d-flex gap-2 flex-wrap mt-3">
                <a href="exam_timetable_add.php" class="btn btn-primary">
                  <i class="bi bi-plus-circle me-1"></i> Add
                </a>
                <a href="exam_timetable_view.php" class="btn btn-outline-dark">
                  <i class="bi bi-eye me-1"></i> View
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Deadlines -->
    <div class="col-md-6">
      <div class="card shadow-sm h-100">
        <div class="card-body">
          <div class="d-flex gap-3 align-items-start">
            <div class="ap-card-icon"><i class="bi bi-alarm"></i></div>
            <div class="flex-grow-1">
              <h5 class="ap-card-title">Deadlines</h5>
              <p class="ap-card-sub">Track tests, assignments, and practicals.</p>

              <div class="d-flex gap-2 flex-wrap mt-3">
                <a href="tests_add.php" class="btn btn-primary">
                  <i class="bi bi-plus-circle me-1"></i> Add
                </a>
                <a href="tests_view.php" class="btn btn-outline-dark">
                  <i class="bi bi-eye me-1"></i> View
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Dashboard CTA -->
    <div class="col-12">
      <div class="card shadow-sm">
        <div class="card-body d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
          <div>
            <h5 class="ap-title mb-1">Dashboard</h5>
            <div class="ap-subtitle">See reminders and lecturer announcements.</div>
          </div>
          <a href="dashboard.php" class="btn btn-success btn-lg">
            <i class="bi bi-speedometer2 me-1"></i> Open Dashboard
          </a>
        </div>
      </div>
    </div>

  </div>

  <!-- Footer -->
  <div class="text-center ap-footer">
    © <?php echo date("Y"); ?> Academic Planner — Student Portal
  </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
