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
    header("Location: personal_timetable_full.php?error=" . urlencode("Invalid request."));
    exit();
}

/* ✅ Secure fetch (prepared statement) */
$stmt = mysqli_prepare($conn, "
    SELECT id, activity_title, day, start_time, end_time, notes
    FROM personal_timetable
    WHERE id=? AND student_id=? LIMIT 1
");
if (!$stmt) {
    header("Location: personal_timetable_full.php?error=" . urlencode("Database error."));
    exit();
}

mysqli_stmt_bind_param($stmt, "ii", $id, $student_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$row) {
    header("Location: personal_timetable_full.php?error=" . urlencode("Record not found."));
    exit();
}

/* ✅ Flash error + old values (prevents wipe after validation error) */
$flashError = $_SESSION['pt_edit_error'] ?? '';
$old = $_SESSION['pt_edit_old'] ?? [];
unset($_SESSION['pt_edit_error'], $_SESSION['pt_edit_old']);

/* Keep GET error as fallback (if you still use it anywhere) */
$getError = trim($_GET['error'] ?? '');
$error = ($flashError !== '') ? $flashError : $getError;

/* Override DB row with what user typed (so input doesn't reset) */
if (!empty($old)) {
    $row['activity_title'] = $old['activity_title'] ?? $row['activity_title'];
    $row['day']            = $old['day'] ?? $row['day'];
    $row['start_time']     = $old['start_time'] ?? $row['start_time'];
    $row['end_time']       = $old['end_time'] ?? $row['end_time'];
    $row['notes']          = $old['notes'] ?? $row['notes'];
}

$days = ["Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday"];

/* Time dropdown: 12:00 AM to 11:45 PM every 15 mins */
$times = [];
$start = strtotime("00:00");
$end   = strtotime("23:45");
for ($t = $start; $t <= $end; $t += 15 * 60) {
    $times[] = [
        "value" => date("H:i", $t),
        "label" => date("g:i A", $t)
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Edit Personal Timetable</title>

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
        <a class="btn btn-sm btn-outline-light" href="personal_timetable_full.php">Back</a>
        <a class="btn btn-sm btn-warning" href="logout.php">Logout</a>
      </div>
    </div>
  </div>
</nav>

<div class="container ap-page">

  <div class="card shadow-sm mb-4 ap-fade-in">
    <div class="card-body">
      <h4 class="ap-title mb-1">Edit Personal Timetable</h4>
      <div class="ap-subtitle">Update your schedule details and save changes.</div>
    </div>
  </div>

  <?php if ($error !== ''): ?>
    <div class="alert alert-danger ap-fade-in"><?php echo e($error); ?></div>
  <?php endif; ?>

  <div class="card shadow-sm ap-fade-in">
    <div class="card-body p-4">

      <form action="personal_timetable_edit_process.php" method="POST" autocomplete="off">
        <input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>">

        <div class="row g-3">

          <div class="col-md-6">
            <label class="form-label">Activity Title</label>
            <input type="text" name="activity_title" class="form-control"
                   value="<?php echo e($row['activity_title']); ?>" required>
          </div>

          <div class="col-md-6">
            <label class="form-label">Day</label>
            <select name="day" class="form-select" required>
              <option value="">Select Day</option>
              <?php foreach ($days as $d): ?>
                <option value="<?php echo e($d); ?>" <?php echo ($row['day'] === $d) ? 'selected' : ''; ?>>
                  <?php echo e($d); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label">Start Time</label>
            <select name="start_time" class="form-select" required>
              <option value="">Select Start</option>
              <?php foreach ($times as $tm): ?>
                <option value="<?php echo e($tm['value']); ?>"
                  <?php echo (substr((string)$row['start_time'],0,5) === $tm['value']) ? 'selected' : ''; ?>>
                  <?php echo e($tm['label']); ?>
                </option>
              <?php endforeach; ?>
            </select>
            <small class="text-muted">15-minute intervals supported (e.g. 8:15 AM).</small>
          </div>

          <div class="col-md-6">
            <label class="form-label">End Time</label>
            <select name="end_time" class="form-select" required>
              <option value="">Select End</option>
              <?php foreach ($times as $tm): ?>
                <option value="<?php echo e($tm['value']); ?>"
                  <?php echo (substr((string)$row['end_time'],0,5) === $tm['value']) ? 'selected' : ''; ?>>
                  <?php echo e($tm['label']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-12">
            <label class="form-label">Notes (Optional)</label>
            <input type="text" name="notes" class="form-control"
                   value="<?php echo e($row['notes'] ?? ''); ?>"
                   placeholder="Optional notes (e.g. topic to cover)">
          </div>

        </div>

        <div class="d-flex flex-column flex-sm-row gap-2 mt-4">
          <button class="btn btn-success">Update</button>
          <a href="personal_timetable_full.php" class="btn btn-outline-dark">Cancel</a>
        </div>

      </form>

      <div class="text-muted small mt-3">
        Tip: If you get “End time must be later…”, your inputs will not disappear — just correct the time.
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
