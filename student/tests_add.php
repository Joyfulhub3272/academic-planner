<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header("Location: ../auth/student_login.php");
    exit();
}

$first_name = $_SESSION['first_name'] ?? 'Student';

function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$types = ["Test", "Assignment", "Practical"];

/* 15-minute dropdown: 12:00 AM -> 11:45 PM */
$times = [];
$start = strtotime("00:00");
$end   = strtotime("23:45");
for ($t = $start; $t <= $end; $t += 15 * 60) {
    $times[] = [
        "value" => date("H:i", $t),
        "label" => date("g:i A", $t)
    ];
}

/* messages */
$success = isset($_GET['success']) ? 'Saved successfully.' : '';
$error   = trim($_GET['error'] ?? '');

/* keep old values on error */
$old_type  = trim($_GET['tp'] ?? '');
$old_code  = trim($_GET['cc'] ?? '');
$old_title = trim($_GET['ct'] ?? '');
$old_date  = trim($_GET['dd'] ?? '');
$old_start = trim($_GET['st'] ?? '');
$old_end   = trim($_GET['et'] ?? '');
$old_notes = trim($_GET['nt'] ?? '');

/* min date (client-side) */
$today = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Add Test / Assignment / Practical</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<!-- ✅ Global Theme -->
<link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<!-- ✅ Mobile friendly navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand fw-bold" href="homepage.php">Academic Planner</a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navMenu">
      <div class="ms-auto d-flex gap-2 flex-wrap mt-3 mt-lg-0">
        <a class="btn btn-sm btn-outline-light" href="homepage.php">Home</a>
        <a class="btn btn-sm btn-outline-light" href="tests_view.php">View</a>
        <a class="btn btn-sm btn-outline-light" href="tests_full.php">Full View</a>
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
      <div class="ap-subtitle">Add Test / Assignment / Practical schedule.</div>
    </div>
  </div>

  <?php if ($success !== ''): ?>
    <div class="alert alert-success ap-fade-in"><?php echo e($success); ?></div>
  <?php endif; ?>

  <?php if ($error !== ''): ?>
    <div class="alert alert-danger ap-fade-in"><?php echo e($error); ?></div>
  <?php endif; ?>

  <div class="card shadow-sm ap-fade-in">
    <div class="card-body p-4">

      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
        <div>
          <h5 class="ap-title mb-0">Add Schedule</h5>
          <div class="ap-subtitle">Past dates are blocked, and end time must be later than start time.</div>
        </div>
        <a href="tests_full.php" class="btn btn-outline-dark">Manage (Full View)</a>
      </div>

      <form action="tests_add_process.php" method="POST" autocomplete="off">

        <div class="row g-3">

          <div class="col-md-4">
            <label class="form-label">Type</label>
            <select name="type" class="form-select" required>
              <option value="">Select Type</option>
              <?php foreach ($types as $tp): ?>
                <option value="<?php echo e($tp); ?>" <?php echo ($old_type === $tp) ? 'selected' : ''; ?>>
                  <?php echo e($tp); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-md-4">
            <label class="form-label">Course Code</label>
            <input type="text" name="course_code" class="form-control" required
                   placeholder="e.g. SWD 416" value="<?php echo e($old_code); ?>">
          </div>

          <div class="col-md-4">
            <label class="form-label">Course Title</label>
            <input type="text" name="course_title" class="form-control" required
                   placeholder="e.g. Web Engineering" value="<?php echo e($old_title); ?>">
          </div>

          <div class="col-md-4">
            <label class="form-label">Deadline Date</label>
            <input type="date" id="deadline_date" name="deadline_date"
                   class="form-control" required
                   min="<?php echo e($today); ?>"
                   value="<?php echo e($old_date); ?>">
          </div>

          <div class="col-md-4">
            <label class="form-label">Day (Auto)</label>
            <input type="text" id="deadline_day_display" class="form-control" readonly placeholder="Auto-filled">
          </div>

          <div class="col-md-4">
            <label class="form-label">Notes (Optional)</label>
            <input type="text" name="notes" class="form-control"
                   placeholder="e.g. submit on portal" value="<?php echo e($old_notes); ?>">
          </div>

          <div class="col-md-6">
            <label class="form-label">Start Time (15-min interval)</label>
            <select name="start_time" class="form-select" required>
              <option value="">Select Start</option>
              <?php foreach ($times as $tm): ?>
                <option value="<?php echo e($tm['value']); ?>" <?php echo ($old_start === $tm['value']) ? 'selected' : ''; ?>>
                  <?php echo e($tm['label']); ?>
                </option>
              <?php endforeach; ?>
            </select>
            <div class="form-text">Examples: 8:15 AM, 12:45 PM, etc.</div>
          </div>

          <div class="col-md-6">
            <label class="form-label">End Time (15-min interval)</label>
            <select name="end_time" class="form-select" required>
              <option value="">Select End</option>
              <?php foreach ($times as $tm): ?>
                <option value="<?php echo e($tm['value']); ?>" <?php echo ($old_end === $tm['value']) ? 'selected' : ''; ?>>
                  <?php echo e($tm['label']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

        </div>

        <button class="btn btn-primary w-100 mt-4 py-2">Save</button>
      </form>

      <div class="text-muted small mt-3">
        Note: Editing is only allowed in <b>Full View</b>.
      </div>

    </div>
  </div>

  <div class="text-center text-muted small mt-5">
    © <?php echo date("Y"); ?> Academic Planner — Student Portal
  </div>

</div>

<script>
const dInput = document.getElementById("deadline_date");
const dDay = document.getElementById("deadline_day_display");

function setDayFromDate(value){
  if(!value){ dDay.value = ""; return; }
  const d = new Date(value + "T00:00:00");
  const days = ["Sunday","Monday","Tuesday","Wednesday","Thursday","Friday","Saturday"];
  dDay.value = days[d.getDay()];
}

/* set on load (when old_date exists) */
setDayFromDate(dInput.value);

dInput.addEventListener("change", function(){
  setDayFromDate(this.value);
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
