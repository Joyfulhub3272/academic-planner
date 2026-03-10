<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header("Location: ../auth/student_login.php");
    exit();
}

$first_name = $_SESSION['first_name'] ?? 'Student';

function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$days = ["Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday"];

// Time dropdown 08:00 to 18:00 every 30 mins (value=24h, label=AM/PM)
$times = [];
$start = strtotime("08:00");
$end   = strtotime("18:00");
for ($t = $start; $t <= $end; $t += 30 * 60) {
    $times[] = ["value" => date("H:i", $t), "label" => date("g:i A", $t)];
}

$success = $_GET['success'] ?? '';
$error   = $_GET['error'] ?? '';

/* ✅ Old values (so form won't wipe after redirect) */
$old_course_code  = trim($_GET['old_course_code'] ?? '');
$old_course_title = trim($_GET['old_course_title'] ?? '');
$old_day          = trim($_GET['old_day'] ?? '');
$old_start_time   = trim($_GET['old_start_time'] ?? '');
$old_end_time     = trim($_GET['old_end_time'] ?? '');
$old_venue        = trim($_GET['old_venue'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Add School Timetable</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- ✅ Global Theme -->
  <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<!-- ✅ Mobile-friendly navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand fw-bold" href="homepage.php">Academic Planner</a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navMenu">
      <div class="ms-auto d-flex gap-2 flex-wrap mt-3 mt-lg-0">
        <a class="btn btn-sm btn-outline-light" href="homepage.php">Home</a>
        <a class="btn btn-sm btn-outline-light" href="school_timetable_view.php">View</a>
        <a class="btn btn-sm btn-warning" href="logout.php">Logout</a>
      </div>
    </div>
  </div>
</nav>

<div class="container ap-page">

  <!-- Header -->
  <div class="card shadow-sm mb-4 ap-fade-in">
    <div class="card-body">
      <h4 class="ap-title mb-1">Hi 👋 <?php echo e($first_name); ?></h4>
      <div class="ap-subtitle">Add your lecture schedule (School Timetable).</div>
    </div>
  </div>

  <?php if ($error !== ''): ?>
    <div class="alert alert-danger ap-fade-in"><?php echo e($error); ?></div>
  <?php endif; ?>

  <?php if ($success !== ''): ?>
    <div class="alert alert-success ap-fade-in">School timetable record added successfully.</div>
  <?php endif; ?>

  <div class="card shadow-sm ap-fade-in">
    <div class="card-body p-4">

      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
        <div>
          <h5 class="ap-title mb-0">Add Timetable</h5>
          <div class="ap-subtitle">Fill in the lecture details and save.</div>
        </div>
        <a href="school_timetable_view.php" class="btn btn-outline-dark">View Timetable</a>
      </div>

      <form action="school_timetable_add_process.php" method="POST" autocomplete="off">

        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label">Course Code</label>
            <input type="text" name="course_code" class="form-control" placeholder="CPT 201"
                   value="<?php echo e($old_course_code); ?>" required>
          </div>

          <div class="col-md-8">
            <label class="form-label">Course Title</label>
            <input type="text" name="course_title" class="form-control" placeholder="Data Structures"
                   value="<?php echo e($old_course_title); ?>" required>
          </div>

          <div class="col-md-4">
            <label class="form-label">Day</label>
            <select name="day" class="form-select" required>
              <option value="">Select Day</option>
              <?php foreach ($days as $d): ?>
                <option value="<?php echo e($d); ?>" <?php echo ($old_day === $d) ? 'selected' : ''; ?>>
                  <?php echo e($d); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-md-4">
            <label class="form-label">Start Time</label>
            <select name="start_time" class="form-select" required>
              <option value="">Select Start</option>
              <?php foreach ($times as $tm): ?>
                <option value="<?php echo e($tm['value']); ?>" <?php echo ($old_start_time === $tm['value']) ? 'selected' : ''; ?>>
                  <?php echo e($tm['label']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-md-4">
            <label class="form-label">End Time</label>
            <select name="end_time" class="form-select" required>
              <option value="">Select End</option>
              <?php foreach ($times as $tm): ?>
                <option value="<?php echo e($tm['value']); ?>" <?php echo ($old_end_time === $tm['value']) ? 'selected' : ''; ?>>
                  <?php echo e($tm['label']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-12">
            <label class="form-label">Venue (Optional)</label>
            <input type="text" name="venue" class="form-control" placeholder="Room 12 / Lab 2"
                   value="<?php echo e($old_venue); ?>">
          </div>
        </div>

        <button class="btn btn-primary w-100 mt-4 py-2">Save Timetable</button>
      </form>

      <div class="text-muted small mt-3">
        Tip: If you select a wrong time, we’ll show an error and keep your inputs.
      </div>

    </div>
  </div>

  <div class="text-center text-muted small mt-5">
    © <?php echo date("Y"); ?> Academic Planner — Student Portal
  </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
