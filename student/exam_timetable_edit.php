<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header("Location: ../auth/student_login.php");
    exit();
}

include "../config/db.php";

function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$student_id = (int)$_SESSION['student_id'];
$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    header("Location: exam_timetable_full.php");
    exit();
}

/**
 * ✅ Read error + old values saved by edit_process (so form won't wipe)
 */
$error = $_SESSION['exam_edit_error'] ?? '';
$old   = $_SESSION['exam_edit_old'] ?? [];
unset($_SESSION['exam_edit_error'], $_SESSION['exam_edit_old']);

/**
 * ✅ Fetch record safely (prepared statement)
 */
$stmt = mysqli_prepare($conn, "SELECT id, course_code, course_title, exam_date, exam_day, start_time, end_time, venue 
                               FROM exam_timetable 
                               WHERE id=? AND student_id=? 
                               LIMIT 1");
if (!$stmt) {
    die("DB Error: " . mysqli_error($conn));
}
mysqli_stmt_bind_param($stmt, "ii", $id, $student_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$row) {
    // nicer than die()
    header("Location: exam_timetable_full.php?error=" . urlencode("Record not found."));
    exit();
}

/**
 * ✅ If old values exist (after validation error), use them.
 * Otherwise use DB values.
 */
$course_code  = $old['course_code']  ?? $row['course_code'];
$course_title = $old['course_title'] ?? $row['course_title'];
$exam_date    = $old['exam_date']    ?? $row['exam_date'];
$start_time   = $old['start_time']   ?? substr((string)$row['start_time'], 0, 5);
$end_time     = $old['end_time']     ?? substr((string)$row['end_time'], 0, 5);
$venue        = $old['venue']        ?? ($row['venue'] ?? '');
$exam_day     = $row['exam_day'] ?? ''; // day is auto-calculated anyway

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

// today for date min (helps prevent past dates)
$today = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Exam Timetable</title>

  <!-- Bootstrap -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- ✅ Global theme -->
  <link rel="stylesheet" href="../assets/css/style.css">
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
      <ul class="navbar-nav ms-auto align-items-lg-center gap-2 mt-3 mt-lg-0">
        <li class="nav-item"><a class="btn btn-sm btn-outline-light" href="homepage.php">Home</a></li>
        <li class="nav-item"><a class="btn btn-sm btn-outline-light" href="exam_timetable_full.php">Back</a></li>
        <li class="nav-item"><a class="btn btn-sm btn-warning" href="logout.php">Logout</a></li>
      </ul>
    </div>
  </div>
</nav>

<div class="container ap-page">

  <div class="card shadow-sm mb-3 ap-fade-in">
    <div class="card-body d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
      <div>
        <h4 class="ap-title mb-1">Edit Exam</h4>
        <div class="ap-subtitle">Update your exam date, time and venue.</div>
      </div>
      <a href="exam_timetable_full.php" class="btn btn-outline-dark">Full View</a>
    </div>
  </div>

  <?php if ($error !== ''): ?>
    <div class="alert alert-danger ap-fade-in"><?php echo e($error); ?></div>
  <?php endif; ?>

  <div class="card shadow-sm ap-fade-in">
    <div class="card-body p-4">

      <form action="exam_timetable_edit_process.php" method="POST" autocomplete="off">
        <input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>">

        <div class="row g-3">

          <div class="col-md-4">
            <label class="form-label">Course Code</label>
            <input type="text" name="course_code" class="form-control"
                   value="<?php echo e($course_code); ?>" required>
          </div>

          <div class="col-md-8">
            <label class="form-label">Course Title</label>
            <input type="text" name="course_title" class="form-control"
                   value="<?php echo e($course_title); ?>" required>
          </div>

          <div class="col-md-4">
            <label class="form-label">Exam Date</label>
            <input type="date" id="exam_date" name="exam_date" class="form-control"
                   value="<?php echo e($exam_date); ?>" min="<?php echo e($today); ?>" required>
            <small class="text-muted">Past dates are not allowed.</small>
          </div>

          <div class="col-md-4">
            <label class="form-label">Day (Auto)</label>
            <input type="text" id="exam_day_display" class="form-control"
                   value="<?php echo e($exam_day); ?>" readonly placeholder="Auto-filled">
          </div>

          <div class="col-md-4">
            <label class="form-label">Venue (Optional)</label>
            <input type="text" name="venue" class="form-control"
                   value="<?php echo e($venue); ?>">
          </div>

          <div class="col-md-6">
            <label class="form-label">Start Time</label>
            <select name="start_time" class="form-select" required>
              <option value="">Select</option>
              <?php foreach ($times as $tm): ?>
                <option value="<?php echo e($tm['value']); ?>"
                  <?php echo ($start_time === $tm['value']) ? 'selected' : ''; ?>>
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
                <option value="<?php echo e($tm['value']); ?>"
                  <?php echo ($end_time === $tm['value']) ? 'selected' : ''; ?>>
                  <?php echo e($tm['label']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

        </div>

        <div class="d-flex flex-wrap gap-2 mt-4">
          <button class="btn btn-success">Update</button>
          <a href="exam_timetable_full.php" class="btn btn-outline-dark">Cancel</a>
        </div>

      </form>

      <div class="text-muted small mt-3">
        Tip: If you get an error, your inputs will remain on this page (no wiping again).
      </div>

    </div>
  </div>

</div>

<script>
const examDate = document.getElementById("exam_date");
const examDayDisplay = document.getElementById("exam_day_display");

function setDayFromDate(value){
  if(!value){ examDayDisplay.value = ""; return; }
  const d = new Date(value + "T00:00:00");
  const days = ["Sunday","Monday","Tuesday","Wednesday","Thursday","Friday","Saturday"];
  examDayDisplay.value = days[d.getDay()];
}

// auto-set on load too (so it shows immediately)
setDayFromDate(examDate.value);

examDate.addEventListener("change", function(){
  setDayFromDate(this.value);
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
