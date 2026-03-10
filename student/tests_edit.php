<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header("Location: ../auth/student_login.php");
    exit();
}

include "../config/db.php";

function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$student_id = (int)($_SESSION['student_id'] ?? 0);
$id = (int)($_GET['id'] ?? 0);

if ($student_id <= 0 || $id <= 0) {
    header("Location: tests_full.php?error=" . urlencode("Invalid request."));
    exit();
}

/* ✅ Secure fetch (prepared statement) */
$stmt = mysqli_prepare($conn, "
    SELECT id, type, course_code, course_title, deadline_date, deadline_day, start_time, end_time, notes
    FROM tests_assignments
    WHERE id=? AND student_id=? LIMIT 1
");
if (!$stmt) {
    header("Location: tests_full.php?error=" . urlencode("Database error."));
    exit();
}
mysqli_stmt_bind_param($stmt, "ii", $id, $student_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$row) {
    header("Location: tests_full.php?error=" . urlencode("Record not found."));
    exit();
}

$types = ["Test", "Assignment", "Practical"];

/* 15-minute dropdown 00:00 -> 23:45 */
$times = [];
$start = strtotime("00:00");
$end   = strtotime("23:45");
for ($t = $start; $t <= $end; $t += 15 * 60) {
    $times[] = [
        "value" => date("H:i", $t),
        "label" => date("g:i A", $t)
    ];
}

$error = trim($_GET['error'] ?? '');

/* ✅ Fix: Keep values after validation error (prevents wipe) */
$oldType = trim($_GET['type'] ?? '');
$oldCC   = trim($_GET['cc'] ?? '');
$oldCT   = trim($_GET['ct'] ?? '');
$oldD    = trim($_GET['d'] ?? '');
$oldS    = trim($_GET['s'] ?? '');
$oldE    = trim($_GET['e'] ?? '');
$oldN    = trim($_GET['n'] ?? '');

/* Normalize stored times (supports HH:MM:SS) */
$row['start_time'] = substr((string)$row['start_time'], 0, 5);
$row['end_time']   = substr((string)$row['end_time'], 0, 5);

/* Override DB row with what user typed (so form doesn't reset) */
if ($oldType !== '') $row['type'] = $oldType;
if ($oldCC   !== '') $row['course_code'] = $oldCC;
if ($oldCT   !== '') $row['course_title'] = $oldCT;
if ($oldD    !== '') $row['deadline_date'] = $oldD;
if ($oldS    !== '') $row['start_time'] = substr($oldS, 0, 5);
if ($oldE    !== '') $row['end_time'] = substr($oldE, 0, 5);
if ($oldN    !== '') $row['notes'] = $oldN;

/* ✅ For min date */
$today = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Test / Assignment / Practical</title>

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
        <a class="btn btn-sm btn-outline-light" href="tests_full.php">Back</a>
        <a class="btn btn-sm btn-warning" href="logout.php">Logout</a>
      </div>
    </div>
  </div>
</nav>

<div class="container ap-page">

  <div class="card shadow-sm mb-4 ap-fade-in">
    <div class="card-body">
      <h4 class="ap-title mb-1">Edit Schedule</h4>
      <div class="ap-subtitle">Update your test / assignment / practical details and save.</div>
    </div>
  </div>

  <?php if ($error !== ''): ?>
    <div class="alert alert-danger ap-fade-in"><?php echo e($error); ?></div>
  <?php endif; ?>

  <div class="card shadow-sm ap-fade-in">
    <div class="card-body p-4">

      <form action="tests_edit_process.php" method="POST" autocomplete="off">
        <input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>">

        <div class="row g-3">

          <div class="col-md-4">
            <label class="form-label">Type</label>
            <select name="type" class="form-select" required>
              <option value="">Select Type</option>
              <?php foreach ($types as $tp): ?>
                <option value="<?php echo e($tp); ?>" <?php echo ($row['type'] === $tp) ? 'selected' : ''; ?>>
                  <?php echo e($tp); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-md-4">
            <label class="form-label">Course Code</label>
            <input type="text" name="course_code" class="form-control"
                   value="<?php echo e($row['course_code']); ?>" required>
          </div>

          <div class="col-md-4">
            <label class="form-label">Course Title</label>
            <input type="text" name="course_title" class="form-control"
                   value="<?php echo e($row['course_title']); ?>" required>
          </div>

          <div class="col-md-4">
            <label class="form-label">Deadline Date</label>
            <input type="date" id="deadline_date" name="deadline_date"
                   class="form-control" required
                   min="<?php echo e($today); ?>"
                   value="<?php echo e($row['deadline_date']); ?>">
            <div class="form-text">Past dates are blocked for new selections.</div>
          </div>

          <div class="col-md-4">
            <label class="form-label">Day (Auto)</label>
            <input type="text" id="deadline_day_display" class="form-control" readonly
                   value="<?php echo e($row['deadline_day']); ?>">
          </div>

          <div class="col-md-4">
            <label class="form-label">Notes (Optional)</label>
            <input type="text" name="notes" class="form-control"
                   value="<?php echo e($row['notes'] ?? ''); ?>"
                   placeholder="e.g. submit on portal">
          </div>

          <div class="col-md-6">
            <label class="form-label">Start Time</label>
            <select name="start_time" class="form-select" required>
              <option value="">Select Start</option>
              <?php foreach ($times as $tm): ?>
                <option value="<?php echo e($tm['value']); ?>"
                  <?php echo ($row['start_time'] === $tm['value']) ? 'selected' : ''; ?>>
                  <?php echo e($tm['label']); ?>
                </option>
              <?php endforeach; ?>
            </select>
            <div class="form-text">15-minute intervals supported.</div>
          </div>

          <div class="col-md-6">
            <label class="form-label">End Time</label>
            <select name="end_time" class="form-select" required>
              <option value="">Select End</option>
              <?php foreach ($times as $tm): ?>
                <option value="<?php echo e($tm['value']); ?>"
                  <?php echo ($row['end_time'] === $tm['value']) ? 'selected' : ''; ?>>
                  <?php echo e($tm['label']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

        </div>

        <div class="d-flex flex-column flex-sm-row gap-2 mt-4">
          <button class="btn btn-success">Update</button>
          <a href="tests_full.php" class="btn btn-outline-dark">Cancel</a>
        </div>

      </form>

      <div class="text-muted small mt-3">
        Note: Edit/Delete is only allowed from <b>Full View</b>.
      </div>

    </div>
  </div>

  <div class="text-center text-muted small mt-5">
    © <?php echo date("Y"); ?> Academic Planner — Student Portal
  </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
const dInput = document.getElementById("deadline_date");
const dDay = document.getElementById("deadline_day_display");

function setDayFromDate(value){
  if(!value){ dDay.value = ""; return; }
  const d = new Date(value + "T00:00:00");
  const days = ["Sunday","Monday","Tuesday","Wednesday","Thursday","Friday","Saturday"];
  dDay.value = days[d.getDay()];
}

dInput.addEventListener("change", function(){
  setDayFromDate(this.value);
});
</script>

</body>
</html>
