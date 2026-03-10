<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header("Location: ../auth/student_login.php");
    exit();
}

$first_name = $_SESSION['first_name'] ?? 'Student';

// 30-minute dropdown (08:00 AM - 06:00 PM)
$times = [];
$start = strtotime("08:00");
$end   = strtotime("18:00");
for ($t = $start; $t <= $end; $t += 30 * 60) {
    $times[] = [
        "value" => date("H:i", $t),
        "label" => date("g:i A", $t)
    ];
}

function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// ✅ Read session messages (from the new process file)
$error   = $_SESSION['form_error'] ?? '';
$success = $_SESSION['form_success'] ?? '';
$old     = $_SESSION['form_old'] ?? [];

// Clear flash messages (but keep old values until success)
unset($_SESSION['form_error'], $_SESSION['form_success']);

// Helper to repopulate
function old($key, $default = ''){
    global $old;
    return isset($old[$key]) ? (string)$old[$key] : (string)$default;
}

// Today for date min (UI only)
$today = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Exam Timetable</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<!-- ✅ Global theme -->
<link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand fw-bold" href="homepage.php">Academic Planner</a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navMenu">
      <ul class="navbar-nav ms-auto align-items-lg-center">
        <li class="nav-item"><a class="nav-link" href="homepage.php">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="exam_timetable_view.php">View</a></li>
        <li class="nav-item ms-lg-3">
          <a class="btn btn-sm btn-warning" href="logout.php">Logout</a>
        </li>
      </ul>
    </div>
  </div>
</nav>

<div class="container ap-page">

  <!-- Header -->
  <div class="card shadow-sm mb-4 ap-fade-in">
    <div class="card-body d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
      <div>
        <h4 class="ap-title mb-1">Hi 👋 <?php echo e($first_name); ?></h4>
        <div class="ap-subtitle">Add your examination schedule.</div>
      </div>
      <a class="btn btn-outline-dark" href="exam_timetable_view.php">View Exams</a>
    </div>
  </div>

  <?php if ($error): ?>
    <div class="alert alert-danger ap-fade-in"><?php echo e($error); ?></div>
  <?php endif; ?>

  <?php if ($success): ?>
    <div class="alert alert-success ap-fade-in"><?php echo e($success); ?></div>
    <?php unset($_SESSION['form_old']); // ✅ clear old values after success ?>
  <?php endif; ?>

  <div class="card shadow-sm ap-fade-in">
    <div class="card-body p-4">

      <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
        <div>
          <h5 class="ap-title mb-1">Add Exam</h5>
          <div class="ap-subtitle">Fill in the details below.</div>
        </div>
        <span class="badge text-bg-light">Auto day</span>
      </div>

      <form action="exam_timetable_add_process.php" method="POST" autocomplete="off">

        <div class="row g-3">

          <div class="col-md-4">
            <label class="form-label">Course Code</label>
            <input type="text" name="course_code" class="form-control" required
                   value="<?php echo e(old('course_code')); ?>"
                   placeholder="e.g. CSC 402">
          </div>

          <div class="col-md-8">
            <label class="form-label">Course Title</label>
            <input type="text" name="course_title" class="form-control" required
                   value="<?php echo e(old('course_title')); ?>"
                   placeholder="e.g. Software Engineering">
          </div>

          <div class="col-md-4">
            <label class="form-label">Exam Date</label>
            <input type="date" id="exam_date" name="exam_date" class="form-control" required
                   min="<?php echo e($today); ?>"
                   value="<?php echo e(old('exam_date')); ?>">
            <small class="text-muted">Past dates are blocked.</small>
          </div>

          <div class="col-md-4">
            <label class="form-label">Day (Auto)</label>
            <input type="text" id="exam_day_display" class="form-control" readonly placeholder="Auto-filled">
          </div>

          <div class="col-md-4">
            <label class="form-label">Venue (Optional)</label>
            <input type="text" name="venue" class="form-control"
                   value="<?php echo e(old('venue')); ?>"
                   placeholder="e.g. Hall B">
          </div>

          <div class="col-md-6">
            <label class="form-label">Start Time</label>
            <select name="start_time" class="form-select" required>
              <option value="">Select</option>
              <?php foreach ($times as $tm): ?>
                <?php $sel = (old('start_time') === $tm['value']) ? 'selected' : ''; ?>
                <option value="<?php echo e($tm['value']); ?>" <?php echo $sel; ?>>
                  <?php echo e($tm['label']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label">End Time</label>
            <select name="end_time" class="form-select" required>
              <option value="">Select</option>
              <?php foreach ($times as $tm): ?>
                <?php $sel = (old('end_time') === $tm['value']) ? 'selected' : ''; ?>
                <option value="<?php echo e($tm['value']); ?>" <?php echo $sel; ?>>
                  <?php echo e($tm['label']); ?>
                </option>
              <?php endforeach; ?>
            </select>
            <small class="text-muted">End time must be later than start time.</small>
          </div>

        </div>

        <button class="btn btn-primary w-100 mt-4 py-2">Save Exam</button>
      </form>

      <div class="text-muted small mt-3">
        Tip: You can edit from <b>Full View</b> (if you enabled it).
      </div>

    </div>
  </div>

  <!-- Footer -->
  <div class="text-center text-muted small mt-4">
    © <?php echo date("Y"); ?> Academic Planner — Student Portal
  </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
const examDate = document.getElementById("exam_date");
const examDayDisplay = document.getElementById("exam_day_display");

function setDayFromDate(value){
  if(!value){ examDayDisplay.value = ""; return; }
  const d = new Date(value + "T00:00:00");
  const days = ["Sunday","Monday","Tuesday","Wednesday","Thursday","Friday","Saturday"];
  examDayDisplay.value = days[d.getDay()];
}

// set day on load (important when old date repopulates)
setDayFromDate(examDate.value);

examDate.addEventListener("change", function(){
  setDayFromDate(this.value);
});
</script>

</body>
</html>